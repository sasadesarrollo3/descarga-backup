<?php
namespace App\Helpers;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use App\Helpers\Logger;

class Notifier
{
    private $config;
    private $path;

    public function __construct($config)
    {
        $this->config = $config['mailer'];
        $this->path = $config['log_path'];
    }

    public function send($subject, $body)
    {
        $mail   = new PHPMailer(true);
        $logger = new Logger($this->path);

        try {
            // logs para depuración de errores
            // $mail->SMTPDebug = 2; 
            // $mail->Debugoutput = function($str, $level) {
            //     file_put_contents(__DIR__ . '/../Logs/backup.log', "[SMTP Debug] $str" . PHP_EOL, FILE_APPEND);
            // };

            $mail->isSMTP();
            $mail->Host       = $this->config['host'];
            $mail->Port       = $this->config['port'];
            $mail->SMTPAuth   = $this->config['SMTPAuth'];
            $mail->Username   = $this->config['username'];
            $mail->Password   = $this->config['password'];

            $mail->SMTPSecure = $this->config['encryption'];

            $mail->CharSet    = $this->config['charset'];
            $mail->Encoding   = $this->config['encoding'];

            $mail->setFrom($this->config['from_email'], $this->config['from_name']);
            foreach ($this->config['to_email'] as $to_email) {
                $mail->addAddress($to_email);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            $mail->send();
            $logger->write("Correo enviado: $subject");
            
        } catch (Exception $e) {
            // loguear errores si el correo falla
            $logger->write("No se pudo enviar el correo: {$mail->ErrorInfo}", 'ERROR');
        }
    }
}
