<?php
namespace App\Models;

use DateTime;
use App\Helpers\Logger;

class BackupModel
{
    private $config;
    private $token;

    public function __construct($config, $token)
    {
        $this->config = $config;
        $this->token = $token;
    }

    /**
     * Descarga el backup más reciente de SugarCRM correspondiente al día actual.
     * 
     * Realiza una solicitud a la API de SugarCRM para obtener la lista de backups disponibles.
     * Busca el backup creado en la fecha actual y lo descarga si no existe previamente en el
     * sistema de archivos local. Valida la integridad del archivo descargado mediante un checksum MD5.
     * 
     * @return array Resultado del proceso de descarga, que incluye:
     *         - 'success': booleano que indica si la descarga fue exitosa.
     *         - 'message': Mensaje adicional en caso de error.
     */
    public function downloadBackup()
    {
        $logger = new Logger($this->config['log_path']);

        $url = $this->config['backup_endpoint'];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'OAuth-Token: ' . $this->token,
            'X-Sugar-FQDN: ' . $this->config['instance'],
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $logger->write('Consultando listado de backups en SugarCRM...');

        if ($http_code !== 200) {
            return ['success' => false, 'message' => "Error al obtener el listado de backups de SugarCRM. Código HTTP: " . $http_code . " URL: \"" . $url . "\""];
        }

        $data = json_decode($response, true);

        if (!isset($data['backups']) || empty($data['backups'])) {
            return ['success' => false, 'message' => 'No se encontraron backups en la respuesta de la API de SugarCRM'];
        }
        
        // Obtener la fecha de ayer en formato 'Y-m-d'
        $yesterday = new DateTime('now', new \DateTimeZone('UTC'));
        $yesterday->modify('-1 day');
        $yesterday = $yesterday->format('Y-m-d');

        // Buscar el backup creado hoy
        foreach ($data['backups'] as $backup) {
            
            $backupDate = new DateTime($backup['created_at'], new \DateTimeZone('UTC'));
            $backupDate = $backupDate->format('Y-m-d');
            
            if ($backupDate === $yesterday) {

                $logger->write('Backup encontrado, validando si ya existe localmente...');

                // Extraer el nombre real del archivo desde la URL
                $filename = basename(parse_url($backup['download_url'], PHP_URL_PATH));
                $filepath = $this->config['backup_path'] . $filename;

                if (file_exists($filepath)) {
                    $message = "El archivo $filename ya existe. No se descargará nuevamente";
                    return ['success' => false, 'message' => $message];
                }

                $logger->write('Iniciando descarga del backup...');

                return $this->downloadFile($backup['download_url'], $filepath, $backup['md5_checksum']);
            }
        }

        return ['success' => false, 'message' => 'No se encontró un backup correspondiente al día de ayer'];
    }

    /**
     * Descarga un archivo desde una URL y lo guarda en el sistema de archivos.
     *
     * @param string $url URL del archivo a descargar.
     * @param string $filepath Ruta completa donde se guardará el archivo descargado.
     * @param string $checksum Checksum MD5 esperado para validar la integridad del archivo.
     * @return array Resultado del proceso de descarga, indicando éxito o fracaso y un mensaje
     *         adicional en caso de error.
     *         - 'success': booleano que indica si la descarga fue exitosa.
     *         - 'message': Mensaje en caso de error.
     *         - 'filepath': Ruta del archivo descargado en caso de éxito.
     */
    private function downloadFile($url, $filepath, $checksum)
    {
        try {
            // Convertir errores en excepciones
            set_error_handler(function ($errno, $errstr, $errfile, $errline) {
                throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
            });

            // Abrir archivo local en modo escritura binaria (esto crea el archivo si no existe)
            $fp = fopen($filepath, 'w');
            if (!$fp) {
                throw new \Exception("No se pudo abrir el archivo local para escritura en: $filepath");
            }

            // Inicializar cURL para descargar el archivo y escribir directamente en el archivo local 
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_FILE, $fp); 
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 0); // Sin límite de tiempo
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'OAuth-Token: ' . $this->token,
                'X-Sugar-FQDN: ' . $this->config['instance'],
            ]);

            // Ejecutar la descarga
            curl_exec($ch);

            if (curl_errno($ch)) {
                fclose($fp);
                unlink($filepath); // Borra archivo incompleto
                throw new \Exception('Error durante la descarga: ' . curl_error($ch));
            }

            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fp);

            if ($http_code !== 200) {
                unlink($filepath);
                throw new \Exception("Descarga fallida. Código HTTP: $http_code");
            }

            // Validar checksum md5
            $fileChecksum = md5_file($filepath);
            if ($fileChecksum !== $checksum) {
                unlink($filepath); // eliminar si checksum no coincide
                throw new \Exception("La verificación de integridad (checksum MD5) del archivo descargado desde la URL: $url ha fallado. 
                    --> Ruta del archivo local: $filepath 
                    --> Checksum esperado: $checksum 
                    --> Checksum calculado: $fileChecksum 
                    --> Posible causa: interrupción de la conexión durante la descarga (datos incompletos).
                    --> Acción tomada: el archivo ha sido eliminado para garantizar la integridad.");
            }

            // Restaurar el manejador de errores original
            restore_error_handler();

            return ['success' => true, 'filepath' => $filepath];

        } catch (\Throwable $e) {
            // Restaurar el handler anterior en caso de error también
            restore_error_handler();

            return ['success' => false, 'message' => $e->getMessage()];
        }
        
    }
}
