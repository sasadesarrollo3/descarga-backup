<?php
namespace App\Controllers;

use App\Models\AuthModel;
use App\Models\BackupModel;
use App\Helpers\Notifier;
use App\Helpers\Logger;
use DateTime;
use DateTimeZone;

class BackupController
{
    private $config;
    private $notifier;

    /**
     * Constructor.
     *
     * @param array $config Configuración para la clase.
     *      Debe contener los siguientes elementos:
     *      - mailer: Configuración para el envío de correos.
     *      - log_path: Ruta del archivo donde se escribirá los logs.
     *      - sugarcrm_url: URL de la API de SugarCRM.
     *      - grant_type: Tipo de autenticación.
     *      - client_id: Identificador del cliente.
     *      - client_secret: Secreto del cliente.
     *      - username: Usuario para la autenticación.
     *      - password: Contraseña para la autenticación.
     *      - platform: Plataforma para la autenticación.
     */
    public function __construct($config)
    {
        $this->config = $config;
        $this->notifier = new Notifier($config);
    }

    /**
     * Ejecuta el proceso de descarga del backup.
     *
     * El proceso consta de:
     *  1. Autenticación en SugarCRM.
     *  2. Descarga del backup más reciente.
     *  3. Notificación por correo electrónico del resultado.
     */
    public function execute()
    {
        $logger = new Logger($this->config['log_path']);

        $this->logInicio($logger);

        $auth = new AuthModel($this->config);
        $getToken = $auth->authenticate();

        if ($getToken['error'] || !$getToken['access_token']) 
        {
            $this->notificarErrorInicioSesion($getToken['error_message'], $logger);
            return;
        }

        $logger->write('Autenticación exitosa.');

        $backupModel = new BackupModel($this->config, $getToken['access_token']);
        $resultado = $backupModel->downloadBackup();

        if ($resultado['success']) {
            $logger->write('Backup descargado correctamente en: ' . $resultado['filepath']);
        } else {
            $logger->write($resultado['message'], 'ERROR');
            $this->notificarNovedadEnDescarga($resultado['message']);
        }

        $this->logFin($logger);
    }

    
    /**
     * Notifica por correo electrónico el resultado del proceso.
     *
     * @param string $subject Asunto del correo electrónico.
     * @param string $message Contenido del correo electrónico.
     */
    private function notify($subject, $message)
    {
        $this->notifier->send($subject, $message);
    }

    /**
     * Renderiza un template con variables.
     *
     * El template debe tener variables definidas con doble llaves, por ejemplo:
     * {{titulo}}. La función reemplaza esas variables con los valores
     * pasados en el segundo argumento.
     *
     * @param string $filePath Ruta del archivo del template.
     * @param array $vars Variables a reemplazar en el template.
     * @return string El contenido del template renderizado.
     */
    private function renderTemplate($filePath, $vars = [])
    {
        $template = file_get_contents($filePath);
        foreach ($vars as $key => $value) {
            $template = str_replace('{{' . $key . '}}', htmlspecialchars($value, ENT_QUOTES, 'UTF-8'), $template);
        }
        return $template;
    }

    /**
     * Escribe un mensaje en el log indicando el inicio del proceso.
     *
     * Este mensaje se escribe al principio del log para indicar que
     * el proceso ha iniciado.
     * 
     * @param Logger $logger Objeto para escribir en el log.
     */
    private function logInicio($logger)
    {
        $logger->write('****************************************************');
        $logger->write('Proceso iniciado.');
    }

    /**
     * Escribe un mensaje en el log indicando el fin del proceso.
     *
     * Este mensaje se escribe al final del log para indicar que
     * el proceso ha concluido.
     * 
     * @param Logger $logger Objeto para escribir en el log.
     */
    private function logFin($logger)
    {
        $logger->write('Proceso finalizado.');
        $logger->write('****************************************************');
    }

    /**
     * Notifica por correo electrónico un error en la autenticación con SugarCRM.
     *
     * @param array $message Respuesta de la autenticación con SugarCRM.
     * @param Logger $logger Objeto para escribir en el log.
     */
    private function notificarErrorInicioSesion($message, $logger)
    {
        $date = new DateTime('now', new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone('America/El_Salvador')); // UTC-6
        $logger->write('Falló la autenticación con SugarCRM.', 'ERROR');
        $logger->write('Mensaje: ' . $message, 'ERROR');
        $this->logFin($logger);

        $this->notify('Novedad en Descarga de Backup SugarCRM', $this->renderTemplate(
            __DIR__ . '/../Templates/email.html',
            [
                'titulo' => 'Detalles sobre la novedad detectada en la descarga',
                'resultado' => 'Autenticación con SugarCRM fallida. No se logro descargar backup',
                'proceso' => $message,
                'fecha' => $date->format('Y-m-d h:i:s a') . ' (fecha y hora El Salvador)',
            ]
        ));
    }

    /**
     * Notifica por correo electrónico una novedad en el proceso de descarga de backup.
     *
     * @param string $message Mensaje de error que se ha producido durante el proceso de descarga.
     */
    private function notificarNovedadEnDescarga($message)
    {
        $date = new DateTime('now', new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone('America/El_Salvador')); // UTC-6
        $this->notify('Novedad en Descarga de Backup SugarCRM', $this->renderTemplate(
            __DIR__ . '/../Templates/email.html',
            [
                'titulo' => 'Detalles sobre la novedad detectada en la descarga',
                'resultado' => 'No se logro descargar backup',
                'proceso' => $message,
                'fecha' => $date->format('Y-m-d h:i:s a') . ' (fecha y hora El Salvador)',
            ]
        ));
    }
}
