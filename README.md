# 🚀 Sistema de Gestión de Licencias PHP/MySQL

Sistema completo para gestionar licencias de software con soporte para validación online, heartbeat, licencias offline y panel de administración seguro.

## 📋 Características

### 🔐 Seguridad
- ✅ Contraseñas hasheadas con `password_hash()` y `password_verify()`
- ✅ Tokens CSRF en todos los formularios
- ✅ Consultas preparadas (prepared statements) en toda la aplicación
- ✅ Rate limiting por IP para prevenir ataques de fuerza bruta
- ✅ Forzar HTTPS configurable
- ✅ Sanitización de todas las entradas de usuario
- ✅ Logs de auditoría de acciones administrativas
- ✅ Headers de seguridad HTTP

### 📦 Gestión de Licencias
- ✅ Licencias por dominio (personalizable a hardware)
- ✅ Heartbeat con renovación automática (+3 meses)
- ✅ Licencias offline con archivos firmados criptográficamente
- ✅ URL del servidor personalizable por licencia
- ✅ Características (features) configurables por licencia
- ✅ Validación online en tiempo real
- ✅ Modo offline con verificación local

### 👨‍💼 Panel de Administración
- ✅ Dashboard con estadísticas en tiempo real
- ✅ Gestión de clientes y productos
- ✅ Generación de licencias con interfaz amigable
- ✅ Listado de licencias con filtros
- ✅ Visualización de heartbeats y estado
- ✅ Cambio de contraseña seguro
- ✅ Interfaz responsive y moderna

## 🛠️ Requisitos Técnicos

- **PHP:** 7.4 o superior
- **MySQL:** 5.7 o superior
- **Extensiones PHP:** 
  - `mysqli` - Conexión a base de datos
  - `json` - Manejo de datos JSON
  - `openssl` - Funciones criptográficas
- **Servidor Web:** Apache/Nginx con mod_rewrite
- **HTTPS:** Recomendado (configurable)

## 📁 Estructura del Proyecto

```
licenseserver/
├── .htaccess # Configuración Apache y seguridad
├── index.php # Landing page / API docs
├── api/
│ ├── heartbeat.php # Endpoint para heartbeats
│ ├── validate.php # Validación online
│ └── offline/
│ ├── request.php # Genera solicitud de licencia
│ └── generate.php # Genera archivo .lic
├── admin/
│ ├── index.php # Dashboard principal
│ ├── login.php # Login con CSRF
│ ├── logout.php # Cerrar sesión
│ ├── change_password.php # Cambiar contraseña
│ ├── clients.php # Gestión de clientes
│ └── products.php # Gestión de productos
├── includes/
│ ├── config.php # Configuración global
│ ├── database.sql # Estructura de base de datos
│ ├── functions.php # Funciones auxiliares
│ └── Auth.php # Clase de autenticación
├── assets/
│ └── style.css # Estilos CSS
└── vendor/ # (vacío) Para dependencias futuras
```

## 🔧 Instalación Paso a Paso

### 1️⃣ Preparar el Servidor

```bash
# Verificar requisitos
php -v
mysql --version

# Extensiones necesarias
php -m | grep -E "mysqli|json|openssl"
```

### 2️⃣ Preparar el Servidor

```bash
# Opción A: Usando git
git clone https://github.com/tuusuario/license-server.git
cd license-server

# Opción B: Subir archivos manualmente vía FTP
# Sube todos los archivos a /public_html/licenseserver/
```
### 3️⃣ Preparar el Servidor
```bash
# Asegurar permisos correctos
find /path/to/licenseserver -type f -exec chmod 644 {} \;
find /path/to/licenseserver -type d -exec chmod 755 {} \;
```

### 4️⃣ Crear Base de Datos
```sql
-- Accede a phpMyAdmin o línea de comandos
CREATE DATABASE license_server CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE license_server;

-- Crear tabla admins
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Insertar admin por defecto (usuario: admin, contraseña: Admin123!)
INSERT INTO admins (username, password_hash, email) VALUES 
('admin', '$2y$10$tbPj3wDsFTgGerhtewxGl.bjLbQ19kCdCjcjAkOdGTj8bGPHE7sY6', 'admin@localhost');
```
5️⃣ Configurar el Sistema

Edita includes/config.php:

```php
<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'license_server');
define('SECRET_KEY', 'cambia_esto_por_una_clave_secreta_muy_larga_y_segura_123!');
define('HMAC_ALGO', 'sha256');
define('ENABLE_SSL_ONLY', false); // Cambiar a true en producción
define('RATE_LIMIT', 100);
define('SESSION_TIMEOUT', 3600);
define('HEARTBEAT_GRACE_DAYS', 90);
define('BASE_URL', (ENABLE_SSL_ONLY ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));

function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($db->connect_error) {
            die("Error de conexión a la base de datos");
        }
        $db->set_charset("utf8mb4");
    }
    return $db;
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        die("Error de seguridad");
    }
    return true;
}

function signData($data) {
    return hash_hmac(HMAC_ALGO, $data, SECRET_KEY);
}

function generateLicenseKey($domain) {
    return strtoupper(substr(md5($domain . uniqid() . SECRET_KEY), 0, 8) . '-' .
                      substr(md5(uniqid()), 0, 4) . '-' .
                      substr(md5(rand()), 0, 4) . '-' .
                      substr(md5(SECRET_KEY), 0, 12));
}
?>
```
6️⃣ Verificar Instalación
Accede al panel: https://tudominio.com/licenseserver/admin/

Usuario: admin <br>
Contraseña: Admin123! (¡cámbiala ahora mismo!)

🚀 Uso del Sistema

📱 Integración con tu Software

Para licencias online (recomendado):

```javascript
// Ejemplo de heartbeat en tu aplicación
async function validarLicencia() {
    const response = await fetch('https://tudominio.com/licenseserver/api/heartbeat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            license_key: 'tu-license-key-aqui',
            domain: window.location.hostname
        })
    });
    
    const result = await response.json();
    
    if (result.valid) {
        console.log(`✅ Licencia válida hasta: ${result.expiration_date}`);
        return true;
    } else {
        console.error(`❌ Licencia inválida: ${result.reason}`);
        return false;
    }
}
```

Para licencias offline:

```javascript
// Cargar archivo .lic
async function cargarLicenciaOffline(archivo) {
    const contenido = await archivo.text();
    const licencia = JSON.parse(contenido);
    
    // Verificar firma (debes implementar HMAC en el cliente)
    if (verificarFirma(licencia)) {
        localStorage.setItem('license', JSON.stringify(licencia));
        return true;
    }
    return false;
}
```
# 📊 API Reference

### Heartbeat Endpoint
```text
POST /api/heartbeat.php
Content-Type: application/json

{
    "license_key": "ABCD-1234-EFGH-5678",
    "domain": "cliente.com"
}

Respuesta Exitosa:
{
    "valid": true,
    "license_key": "ABCD-1234-EFGH-5678",
    "domain": "cliente.com",
    "expiration_date": "2026-05-15",
    "days_remaining": 90,
    "client": {
        "name": "Cliente Demo",
        "email": "cliente@demo.com"
    },
    "product": {
        "name": "Software Pro",
        "description": "Versión profesional"
    },
    "features": {
        "premium": true,
        "api": true,
        "export": false,
        "max_users": 50,
        "modules": "email;ftp"
    }
}

Respuesta Error:
{
    "valid": false,
    "reason": "Licencia no encontrada o inactiva"
}
```
# 🔒 Seguridad en Producción
### Configuración Mínima Requerida
```php
// En config.php - PRODUCCIÓN
define('ENABLE_SSL_ONLY', true);           // Forzar HTTPS
define('SECRET_KEY', 'una_clave_muy_larga_y_aleatoria_de_32+_caracteres');
define('RATE_LIMIT', 50);                   // Límite conservador
define('SESSION_TIMEOUT', 1800);            // 30 minutos
```
# Backups Automáticos
```bash
#!/bin/bash
# Script de backup diario
mysqldump -u usuario -pcontraseña license_server > /backups/license_server_$(date +%Y%m%d).sql
gzip /backups/license_server_*.sql
find /backups -name "*.sql.gz" -mtime +30 -delete
```
# 🔧 Solución de Problemas
### Error de Conexión a BD
```bash
# Verificar credenciales en config.php
# Verificar que MySQL está corriendo
sudo systemctl status mysql
# Verificar permisos de usuario MySQL
mysql -u tu_usuario -p -e "SHOW DATABASES;"
```
### HTTPS No Funciona
```php
// Temporalmente desactivar SSL forzado
define('ENABLE_SSL_ONLY', false); // SOLO PARA PRUEBAS
```
### Rate Limit Excedido
```sql
-- Limpiar rate limits manualmente
DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR);
```
# 📝 Licencia
Este proyecto está licenciado bajo MIT License.

# ⚠️ Disclaimer
Este sistema es proporcionado "tal cual", sin garantías de ningún tipo. El uso es bajo tu propio riesgo.