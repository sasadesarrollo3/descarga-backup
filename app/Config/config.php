<?php

return [
    "sugarcrm_prod" => $_ENV['SUGARCRM_URL_AUTH'] ?? '',
    "username"      => $_ENV['SUGARCRM_USERNAME'] ?? '',
    "password"      => $_ENV['SUGARCRM_PASSWORD'] ?? '',
    "grant_type"    => "password",
    "client_id"     => "sugar",
    "client_secret" => "",
    "platform"      => "mobile",

    'backup_endpoint' => $_ENV['SUGARCRM_URL_BACKUP'] ?? '',
    'instance'        => $_ENV['SUGARCRM_INSTANCE'] ?? '',
    'backup_path'     => __DIR__ . '/../../backups/',
    'log_path'        => __DIR__ . '/../Logs',

    // configuraciones para enviar correos electrónicos
    'mailer' => [
        'host'     => $_ENV['MAIL_HOST'] ?? 'smtp.office365.com',
        'port'     => $_ENV['MAIL_PORT'] ?? 587,
        'SMTPAuth' => $_ENV['MAIL_SMTP_AUTH'] ?? true,
        'username' => $_ENV['MAIL_USERNAME'] ?? '',
        'password' => $_ENV['MAIL_PASSWORD'] ?? '',
        
        'encryption'  => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
        
        'charset'     => $_ENV['MAIL_CHARSET'] ?? 'UTF-8',
        'encoding'    => $_ENV['MAIL_ENCODING'] ?? 'base64',
        
        'AuthType' => $_ENV['MAIL_AUTH_TYPE'] ?? '',
        
        'from_email'  => $_ENV['MAIL_USERNAME'] ?? '',
        'from_name'   => $_ENV['MAIL_FROM_NAME'] ?? 'Notificador de Backups SugarCRM',
        'to_email'    => [
            '',
            // 'henry.barrera@empresasadoc.com',
            // 'oscar.meza@empresasadoc.com',
        ]
    ]
];