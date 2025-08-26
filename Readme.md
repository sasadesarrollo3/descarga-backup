# Sistema Automatizado de Descarga de Backups desde SugarCRM

Este proyecto consiste en el desarrollo de un sistema automatizado en **PHP**, basado en arquitectura **MVC**, diseñado para integrarse con una instancia de **SugarCRM**, autenticarse y descargar diariamente el backup generado por el CRM.

---

## 📦 Instalación del proyecto

### Clona el repositorio

`$ git clone https://github.com/sasadesarrollo3/descarga-backup.git`

`$ cd descarga-backup`

### Instala las dependencias con Composer

Asegúrate de tener Composer instalado. Luego, ejecuta:

`$ composer install`

Esto descargará todos los paquetes definidos en composer.json.

### Configura las variables

Copia el archivo de ejemplo .env.example a un nuevo archivo .env:

`$ cp .env.example .env`

Edita el archivo .env con los parámetros de conexión tanto a SugarCRM como al Gestor de Correo

### Establece permisos adecuados

Asegurar de que las carpetas de logs y backups sean accesibles:

`$ chmod -R 755 app/Logs backups`

### Prueba el sistema

Puedes ejecutar el script principal manualmente:

`$ php public/index.php`

Revisa los logs generados en app/Logs para confirmar que todo funciona correctamente.

---

## 🧩 Funcionalidades principales

### 🔐 Autenticación contra SugarCRM
Establece una conexión segura utilizando **OAuth2**, obteniendo un token de acceso para interactuar con la API de SugarCRM.

### 📦 Consulta y descarga de backups
- Accede al endpoint correspondiente para listar los backups disponibles.
- Filtra la lista para encontrar el backup correspondiente a la **fecha actual**.
- Descarga el archivo manteniendo su nombre original.
- Verifica su **integridad** mediante checksum **MD5**.

### 🧠 Control de duplicados
- Si el archivo ya existe en la carpeta de destino, **no se vuelve a descargar**.
- Registra el evento en logs.
- Envía una **notificación por email** si ya existe el archivo.

### 📋 Registro de eventos
- Se generan archivos de log con fecha y hora.
- Se documentan todos los eventos, errores y acciones relevantes.
- Aporta **trazabilidad y auditoría** del proceso automatizado.

### 📧 Notificaciones por email
En caso de error, el sistema envía un correo electrónico al responsable técnico con detalles del incidente:

- Fallo de autenticación
- Backup no encontrado
- Error en la descarga
- Checksum MD5 no válido

Se utiliza **PHPMailer** con una cuenta de **Gmail y clave de aplicación** para el envío seguro.

---

## ⚙️ Arquitectura y ejecución

- Desarrollado en **PHP** bajo patrón **Modelo-Vista-Controlador (MVC)**.
- Diseñado para entornos **Linux**, ejecutado automáticamente mediante una tarea programada con **cron**.
- Permite operación desatendida, garantizando la **descarga diaria y segura** de los respaldos.

---

## 📝 Licencia
Desarrollado por **SASA Consultoría** - [sasaconsultoria.com](https://www.sasaconsultoria.com)