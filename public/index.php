<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

// Cargar variables de entorno
$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

use App\Controllers\BackupController;

// Cargar configuración
$config = require_once __DIR__ . '/../app/Config/config.php';

// Crear instancia y ejecutar
$controller = new BackupController($config);
$controller->execute();

echo "Proceso de backup terminado. Revisa los logs para más detalles.\n";
