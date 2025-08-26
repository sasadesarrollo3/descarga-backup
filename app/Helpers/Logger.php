<?php
namespace App\Helpers;

class Logger
{
    private $logDir;
    private $prefix;

    /**
     * Constructor.
     *
     * @param string $logDir Directorio donde se crearan los archivos de log.
     * @param string $prefix Prefijo para el nombre de los archivos de log. Por defecto es 'LOG_BACKUP'.
     */
    public function __construct($logDir, $prefix = 'LOG_BACKUP')
    {
        $this->logDir = rtrim($logDir, '/') . '/';
        $this->prefix = $prefix;
    }

    /**
     * Escribe un mensaje en el log.
     *
     * El mensaje se escribe con la siguiente estructura:
     * [fecha y hora] [nivel de log] mensaje
     *
     * @param string $message Mensaje a escribir en el log.
     * @param string $level Nivel de log. Valores posibles:
     *         - 'INFO'
     *         - 'ERROR'
     *         - 'DEBUG'
     *         - 'WARNING'
     */
    public function write($message, $level = 'INFO')
    {
        $dateTime = date('Y-m-d H:i:s');
        $today = date('Y_m_d');
        $logFilename = "{$this->prefix}_{$today}.log";
        $logPath = $this->logDir . $logFilename;

        $fullMessage = "[$dateTime][$level] $message" . PHP_EOL;
        file_put_contents($logPath, $fullMessage, FILE_APPEND);
    }
}
