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
- ✅ Heartbeat con renovación automática configurable (+3 meses por defecto)
- ✅ Control per-licencia: activar/desactivar auto-renovación
- ✅ Licencias offline con archivos firmados criptográficamente (HMAC-SHA256)
- ✅ Validación de firmas en cliente con Web Crypto API
- ✅ URL del servidor personalizable por licencia
- ✅ Características (features) configurables por licencia como JSON
- ✅ Validación online en tiempo real
- ✅ Modo offline con verificación local
- ✅ Listado completo de licencias con filtros avanzados
- ✅ Búsqueda, filtrado por estado, cliente, producto, auto-renew
- ✅ Paginación configurable (10, 20, 50, 100 licencias por página)
- ✅ Logs de heartbeat con timestamps y tiempos de respuesta

### 👨‍💼 Panel de Administración
- ✅ Dashboard con estadísticas en tiempo real
- ✅ Gestión de clientes y productos
- ✅ Generación de licencias con interfaz amigable
- ✅ Listado de licencias con filtros
- ✅ Visualización de heartbeats y estado
- ✅ Cambio de contraseña seguro
- ✅ Interfaz responsive y moderna

## 🛠️ Requisitos Técnicos

- **PHP:** 7.4 o superior (probado en 8.0+)
- **MySQL:** 5.7 o superior (MariaDB compatible)
- **Extensiones PHP requeridas:** 
  - `mysqli` - Conexión a base de datos
  - `json` - Encoding/decoding JSON
  - `openssl` - Funciones criptográficas HMAC
  - `filter` - Validación de email/URLs
- **Servidor Web:** Apache 2.4+ con `mod_rewrite` o Nginx
- **HTTPS:** Recomendado en producción (configurable)
- **Navegadores:** Chrome 37+, Firefox 34+, Safari 11+, Edge (soporte Web Crypto API)

## 📁 Estructura del Proyecto

```
licenseManager/
├── .htaccess                          # Configuración Apache y seguridad
├── README.md                          # Este archivo
├── client_example.js                  # Cliente JavaScript para validar licencias
├── api/
│   └── heartbeat.php                  # Endpoint para validar y renovar licencias
├── admin/
│   ├── index.php                      # Dashboard principal
│   ├── login.php                      # Login con CSRF
│   ├── logout.php                     # Cerrar sesión
│   ├── change_password.php            # Cambiar contraseña
│   ├── navbar.php                     # Navegación reutilizable
│   ├── clients.php                    # Gestión de clientes (lista)
│   ├── client_form.php                # Formulario crear/editar cliente
│   ├── client_action.php              # Procesar acciones de cliente
│   ├── products.php                   # Gestión de productos (lista)
│   ├── product_form.php               # Formulario crear/editar producto
│   ├── product_action.php             # Procesar acciones de producto
│   ├── licenses.php                   # Lista completa de licencias con filtros
│   ├── license_form.php               # Editar licencia (expira, features, auto-renew)
│   ├── view_license.php               # Visualizar detalles de licencia
│   ├── license_action.php             # Procesar acciones rápidas (auto-renew toggle)
│   ├── generate_offline.php           # Crear licencia y descargar .lic
│   ├── download_license.php           # Descargar licencia existente
│   ├── revoke_license.php             # Revocar licencia
│   ├── activate_license.php           # Activar licencia revocada
│   └── js_example/
│       ├── client_example.js          # Librería cliente de licencias (producción)
│       └── test.html                  # Interfaz de test con consola
├── includes/
│   ├── config.php                     # Configuración, funciones de seguridad
│   ├── Auth.php                       # Clase de autenticación
│   ├── Manager.php                    # Clase para gestionar BD (CRUD)
│   ├── database.sql                   # Estructura de base de datos
│   └── migrate_auto_renew.sql         # Script migración para auto_renew
├── assets/
│   └── style.css                      # Estilos CSS responsive
└── error_log.txt                      # Log de errores (se crea automáticamente)
```

## 🔧 Instalación Paso a Paso

### 1️⃣ Verificar Requisitos

```bash
# Verificar versión PHP
php -v

# Verificar MySQL
mysql --version

# Verificar extensiones necesarias
php -m | grep -E "mysqli|json|openssl"
```

### 2️⃣ Copiar Archivos al Servidor

```bash
# Opción A: Usando git
git clone https://github.com/tuusuario/license-manager.git
cd license-manager

# Opción B: Subir archivos manualmente vía FTP
# Sube todos los archivos a /public_html/licenseManager/
```

### 3️⃣ Configurar Permisos

```bash
# Linux/Mac
find /path/to/licenseManager -type f -exec chmod 644 {} \;
find /path/to/licenseManager -type d -exec chmod 755 {} \;
chmod 777 /path/to/licenseManager  # Permitir escritura de logs

# Windows no requiere cambios
```

### 4️⃣ Crear Base de Datos

Ejecuta el script SQL completo desde [includes/database.sql](includes/database.sql):

```sql
-- En phpMyAdmin o línea de comandos
mysql -u usuario -p < includes/database.sql
```

O manualmente:

```sql
CREATE DATABASE license_server CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE license_server;

-- Luego ejecuta el contenido de includes/database.sql
```

**Usuario por defecto:**
- Usuario: `admin`
- Contraseña: `Admin123!`
- **¡Cámbiala inmediatamente!**

### 5️⃣ Configurar Sistema

Edita [includes/config.php](includes/config.php):

```php
// Credenciales Base de Datos
define('DB_HOST', 'localhost');
define('DB_USER', 'licenseManager');
define('DB_PASS', 'tu_contraseña_segura');
define('DB_NAME', 'license_server');

// IMPORTANTE: Cambiar en producción
define('SECRET_KEY', 'tu_clave_secreta_muy_larga_y_aleatoria_aqui');

// Seguridad
define('ENABLE_SSL_ONLY', true);      // true en producción
define('RATE_LIMIT', 100);             // requests/hora por IP
define('SESSION_TIMEOUT', 3600);       // 1 hora

// Tiempos de licencia
define('HEARTBEAT_GRACE_DAYS', 90);   // Renovación automática
define('OFFLINE_ALLOWED_DAYS', 90);   // Días permitidos offline
```

### 6️⃣ Verificar Instalación

Accede al panel:
```
https://tu-dominio.com/licenseManager/admin/
```

Ingresa con:
- Usuario: `admin`
- Contraseña: `Admin123!`

## 🚀 Guía de Uso

### 👨‍💼 Panel de Administración

#### Dashboard (📊)
- Estadísticas en tiempo real: total, activas, por expirar, heartbeats, clientes
- Formulario rápido para generar nuevas licencias
- Últimas 20 licencias con opción de ver todas

#### Licencias (📜) - **NUEVO**
Página completa con:
- 🔍 **Búsqueda** por clave o dominio
- 📊 **Filtros**: Estado (Activas/Expiradas/Revocadas), Auto-Renovación (Sí/No)
- 👥 **Filtro por Cliente**
- 📦 **Filtro por Producto**
- 📄 **Paginación**: 10, 20, 50 o 100 licencias por página
- Ver todas las licencias sin límite

#### Clientes (👥)
- CRUD completo (Crear, Leer, Actualizar, Deactivar)
- Validación de email único
- Estado activo/inactivo

#### Productos (📦)
- CRUD completo
- Descripción y precio configurables
- Toggle de disponibilidad

#### Editar Licencia
- ⏱️ Extender plazo de vencimiento
- 🌐 URL del servidor personalizada
- 🎯 Features configurables (formato: `clave=valor, clave2=valor2`)
- 🔄 **Auto-Renovación**: Activar/Desactivar renovación automática por heartbeat
- 📝 Botón rápido para cambiar auto-renew en vista de detalles

### 🔐 Flujo de Licencias

#### Para Software Online (con internet)
1. Admin crea licencia en dashboard
2. Descarga archivo `.lic` (JSON firmado)
3. Cliente carga en su app
4. App valida firma localmente
5. App envía heartbeat periódico a `/api/heartbeat.php`
6. Si `auto_renew = true`: Se extiende automáticamente cada heartbeat
7. Si `auto_renew = false`: Solo se valida sin renovar

#### Para Software Offline
1. Admin crea licencia con `auto_renew = false`
2. Descarga `.lic` y lo entrega al cliente
3. Cliente lo carga una sola vez
4. App valida firma y expira en la fecha indicada
5. No hay renovación automática

#### Migración de Licencias
```sql
-- Ver licencias que NO están renovando
SELECT id, license_key, machine_id, expiration_date, auto_renew 
FROM licenses 
WHERE auto_renew = 0;

-- Activar auto-renew para todas las licencias activas
UPDATE licenses SET auto_renew = 1 WHERE is_active = 1;

-- Desactivar para producto específico
UPDATE licenses SET auto_renew = 0 
WHERE product_id = 2;
```
# � Integración JavaScript

### Usando el Cliente Oficial

Incluye [js_example/client_example.js](js_example/client_example.js) en tu aplicación:

```html
<script src="https://tudominio.com/licenseManager/js_example/client_example.js"></script>

<script>
    // Crear instancia
    const licenseClient = new LicenseClient('https://tudominio.com/licenseManager/api/heartbeat.php');
    
    // Cargar licencia desde archivo .lic
    const licenseFile = document.getElementById('licenseInput').files[0];
    const content = await licenseFile.text();
    const result = await licenseClient.loadLicenseFile(content);
    
    if (result.success) {
        console.log('✅ Licencia válida:', result.license);
        // Los heartbeats se enviarán automáticamente
    } else {
        console.error('❌ Error:', result.error);
    }
</script>
```

### Características de la Librería Cliente
- ✅ Verifica firma HMAC-SHA256 con Web Crypto API
- ✅ Heartbeat automático cada 1 min (expirada) o 24 hrs (válida)
- ✅ Almacena licencia en localStorage
- ✅ Modo offline con validación local
- ✅ Auto-detección de expiración

### Testing

Usa el archivo [js_example/test.html](js_example/test.html):
1. Abre `https://tudominio.com/licenseManager/js_example/test.html`
2. Carga un archivo `.lic`
3. Observa los logs en tiempo real
4. Prueba botón "Test Heartbeat" manualmente

# 📊 API Reference

### POST /api/heartbeat.php

**Descripción:** Valida una licencia y registra heartbeat. Opcionalmente renueva si `auto_renew = true`.

**Request:**
```json
{
    "domain": "cliente.com",
    "license_key": "ABCD1234-EFGH5678-IJKL9012"
}
```

**Response Exitosa (200):**
```json
{
    "valid": true,
    "license_key": "ABCD1234-EFGH5678-IJKL9012",
    "domain": "cliente.com",
    "expiration_date": "2026-05-15",
    "days_remaining": 90,
    "client": {
        "name": "Acme Corp",
        "email": "contacto@acme.com"
    },
    "product": {
        "name": "Software Pro",
        "description": "Versión profesional con soporte"
    },
    "server_url": "https://tudominio.com/licenseManager/api",
    "features": {
        "premium": true,
        "api": true,
        "export": false,
        "max_users": 50
    },
    "signature": "a1b2c3d4e5f6...",
    "last_heartbeat": "2026-02-16",
    "request": {
        "domain": "cliente.com",
        "license_key": "ABCD-1234-EFGH-5678"
    }
}
```

**Response Error (variantes):**

```json
{
    "valid": false,
    "reason": "Licencia no encontrada o inactiva"
}
```

```json
{
    "valid": false,
    "reason": "Licencia revocada"
}
```

```json
{
    "valid": false,
    "reason": "Licencia expirada"
}
```

**Rate Limit (429):**
```json
{
    "error": "Demasiadas peticiones. Espere 1 hora."
}
```

**Comportamiento de Auto-Renovación:**
- Si `auto_renew = 1`: La fecha de expiración se extiende `HEARTBEAT_GRACE_DAYS` (90 días)
- Si `auto_renew = 0`: Solo se valida sin cambiar la fecha de expiración
```
# 🔒 Seguridad en Producción

### Configuración Recomendada

```php
// En includes/config.php - PRODUCCIÓN
define('ENABLE_SSL_ONLY', true);                    // Forzar HTTPS siempre
define('SECRET_KEY', 'una_clave_aleatoria_de_64_caracteres_minimo_aqui_123456789');
define('RATE_LIMIT', 50);                           // Límite conservador
define('SESSION_TIMEOUT', 1800);                    // 30 minutos
define('HEARTBEAT_GRACE_DAYS', 90);                 // Período de renovación
```

### Medidas de Seguridad Implementadas

✅ **Autenticación:**
- Contraseñas con bcrypt (password_default)
- Tokens CSRF en todos los formularios
- Session timeout configurable
- Cambio de contraseña forzado al primer login

✅ **Base de Datos:**
- Prepared statements (mysqli) - previene SQL injection
- Caracterset UTF-8MB4 en todas las tablas
- Índices en campos frecuentemente consultados
- Foreign keys para integridad referencial

✅ **API:**
- Rate limiting por IP (configurable)
- Validación de dominio con regex
- Firma HMAC-SHA256 en todas las licencias
- Validación de firma en cliente con Web Crypto API

✅ **Transporte:**
- HTTPS obligatorio en producción (ENABLE_SSL_ONLY = true)
- Headers de seguridad HTTP
- CORS configurable

✅ **Logs:**
- Error logging a `error_log.txt`
- Heartbeat logs con IP, user-agent, response time
- Rate limit logs para auditoría

### Backup Automático

```bash
#!/bin/bash
# /etc/cron.daily/backup-license-server
# Ejecuta diariamente a las 2 AM

BACKUP_DIR="/backups/license_server"
DB_NAME="license_server"
DB_USER="backup_user"

mkdir -p $BACKUP_DIR

# Backup base de datos
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/db_$(date +%Y%m%d).sql.gz

# Backup archivos (licencias, config)
tar czf $BACKUP_DIR/files_$(date +%Y%m%d).tar.gz /var/www/licenseManager

# Limpiar backups antiguos (30 días)
find $BACKUP_DIR -name "*.gz" -mtime +30 -delete
```

### Verificación de Seguridad Antes de Producción

```bash
# ✅ Verificar permisos
ls -la /var/www/licenseManager
# Las carpetas deben ser 755, archivos 644

# ✅ Verificar no hay .git en producción
ls -la /var/www/licenseManager/.git  # Debe NO existir

# ✅ Test de conexión BD
php -r "require 'includes/config.php'; $db=getDB(); echo 'BD: OK';"

# ✅ Test de HTTPS
curl -I https://tudominio.com/licenseManager/admin/

# ✅ Revisar error_log.txt
tail -100 /var/www/licenseManager/error_log.txt
```
# 🔧 Solución de Problemas

### Error 500 en Login
```
Causa: get_result() no soportado en el servidor
Solución: Ya implementado con bind_result() + store_result()
Revisar: includes/config.php - getStmtAsArrays()
```

### "Commands out of sync"
```
Causa: Statements no cerradas correctamente
Solución: $stmt->close() después de cada query
Revisar todos los .php en admin/
```

### Licencias JSON con barras escapadas
```json
// ❌ Mal: "url": "https:\/\/tudominio.com"
// ✅ Bien: "url": "https://tudominio.com"
Solución: json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
```

### Heartbeat no renueva licencia
```
Causa: auto_renew = 0
Solución: En admin > Ver Licencia > Activar Auto-Renovación
```

### Firma de licencia inválida en cliente
```
Causa: Licencia modificada o SECRET_KEY diferente
Solución: 
1. Verificar SECRET_KEY en config.php
2. Verificar SECRET_KEY en client_example.js
3. Regenerar licencia desde admin
```

### Rate Limit "Demasiadas peticiones"
```sql
-- Ver intentos bloqueados
SELECT COUNT(*), action FROM rate_limits 
WHERE ip_address = '1.2.3.4'
GROUP BY action;

-- Limpiar rate limits antiguos
DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR);
```

### Error "Token CSRF inválido"
```
Causa: Sesión expirada o cookie bloqueadas
Solución: 
1. Verificar que cookies están habilitadas
2. Revisar SESSION_TIMEOUT en config.php
3. Limpiar cookies del navegador: Inspeccionar > Storage > Cookies
```

### No aparecen licencias en página
```
Causa: Posible paginación vacía o filtro restrictivo
Solución:
1. Ir a Licencias > Limpiar Filtros
2. Verificar que existen licencias: SELECT COUNT(*) FROM licenses;
```

### Descarga de .lic vacío
```
Causa: Salida previa al archivo
Revisión: ob_clean() en generate_offline.php y download_license.php
Nota: NO debe haber espacios después de ?>
```

# 📚 Documentación Adicional

**Para Desarrolladores:**
- [Estructura de Base de Datos](includes/database.sql)
- [Clase Manager](includes/Manager.php) - CRUD operations
- [Clase Auth](includes/Auth.php) - Autenticación y sesiones
- [Cliente JavaScript](js_example/client_example.js) - Integración

**Archivos de Configuración:**
- [config.php](includes/config.php) - Variables globales y funciones helper
- [.htaccess](.htaccess) - Seguridad y reescritura de URLs

**Scripts de Utilidad:**
- [migrate_auto_renew.sql](includes/migrate_auto_renew.sql) - Para BD existentes

# 📌 Changelog - Últimas Actualizaciones

## v2.0 - Auto-Renovación Configurable y Filtros de Licencias

### ✨ Nuevas Características
- **Auto-Renovación (auto_renew):** Control granular por licencia si el heartbeat renueva o no
- **Página de Licencias (licenses.php):** Visualizar TODAS las licencias con filtros avanzados
- **Filtros Avanzados:** Por estado, auto-renew, cliente, producto, búsqueda
- **Paginación Inteligente:** 10, 20, 50 o 100 licencias por página
- **Validación Real de Firmas:** Web Crypto API HMAC-SHA256 en cliente
- **Interfaz de Test:** test.html con consola en tiempo real

### 🔧 Cambios Técnicos
- `licenses` tabla: Agregada columna `auto_renew` (BOOLEAN, DEFAULT TRUE)
- `api/heartbeat.php`: Respeta auto_renew al decidir renovar
- `Manager.php`: Nuevos métodos `setAutoRenew()` y parámetro en `updateLicense()`
- `license_form.php`: Checkbox para editar auto_renew
- `view_license.php`: Muestra estado auto_renew y botón rápido para cambiar
- `admin/navbar.php`: Nuevo link "📜 Licencias"
- `js_example/`: Validación HMAC real con Web Crypto API
- `includes/migrate_auto_renew.sql`: Script para BD existentes

### 📊 URLs Nuevas
- `/admin/licenses.php` - Página completa de licencias
- `/admin/license_action.php` - Acciones rápidas (toggle auto-renew)
- `/js_example/test.html` - Interfaz de test

# 📝 Licencia
Este proyecto está licenciado bajo MIT License.

# ⚠️ Disclaimer
Este sistema es proporcionado "tal cual", sin garantías de ningún tipo. El uso es bajo tu propio riesgo.