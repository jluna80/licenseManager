<?php
// includes/config.php
session_start();

// Error reporting para debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);  // No mostrar en pantalla (seguridad)
ini_set('log_errors', 1);       // Guardar en log
ini_set('error_log', dirname(__DIR__) . '/error_log.txt');  // Log en raíz del proyecto

// Configuración de Base de Datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'rootPassword');
define('DB_NAME', 'license_server');

// Seguridad
define('SECRET_KEY', 'cambia_esto_por_una_clave_secreta_muy_larga_y_segura_123!'); // Cambia esto por una clave secreta fuerte
define('JWE_SECRET_KEY', '12345678901234567890123456789012'); // Cambia esto por una clave secreta para JWE (debe ser de 256 bits = 32 bytes)
define('JWE_SECRET_KEY_ONLY', false); // Si quieres usar una clave diferente solo para JWE, ponla aquí y activa esta opción
define('HMAC_ALGO', 'sha256');
define('ENABLE_SSL_ONLY', true); // Forzar HTTPS
define('RATE_LIMIT', 100); // Máximas peticiones por hora por IP
define('SESSION_TIMEOUT', 3600); // 1 hora

// Tiempos de licencia
define('HEARTBEAT_GRACE_DAYS', 90); // 3 meses
define('OFFLINE_ALLOWED_DAYS', 90);

// URL base
define('BASE_URL', (ENABLE_SSL_ONLY ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));

// Forzar SSL si está activado
if (ENABLE_SSL_ONLY && empty($_SERVER['HTTPS'])) {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit;
}

// Configuración de zona horaria
date_default_timezone_set('America/Santiago');

// Conexión a BD con manejo de errores mejorado
function getDB() {
    static $db = null;
    if ($db === null) {
        try {
            $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($db->connect_error) {
                error_log("Error de conexión BD: " . $db->connect_error);
                throw new Exception("Error de conexión a la base de datos");
            }
            $db->set_charset("utf8mb4");
        } catch (Exception $e) {
            die("Error del sistema. Por favor, contacte al administrador.");
        }
    }
    return $db;
}

// Verificar SSL
function checkSSL() {
    if (ENABLE_SSL_ONLY && empty($_SERVER['HTTPS'])) {
        header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
        exit;
    }
}

// Generar token CSRF
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verificar token CSRF
function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        error_log("Intento de CSRF detectado desde IP: " . $_SERVER['REMOTE_ADDR']);
        return false;  // Retorna false en lugar de die()
    }
    return true;
}

// Rate limiting
function checkRateLimit($ip, $action = 'default') {
    $db = getDB();
    $hour_ago = date('Y-m-d H:i:s', strtotime('-1 hour'));
    
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM rate_limits 
                          WHERE ip_address = ? AND action = ? AND created_at > ?");
    $stmt->bind_param("sss", $ip, $action, $hour_ago);
    $stmt->execute();
    
    // store_result() trae los datos al cliente y libera el servidor
    $stmt->store_result();
    $stmt->bind_result($count);
    $row_count = 0;
    
    if ($stmt->fetch()) {
        $row_count = $count;
    }
    $stmt->close();
    
    if ($row_count > RATE_LIMIT) {
        error_log("Rate limit excedido para IP: $ip, acción: $action");
        return false;
    }
    
    // Registrar intento
    $stmt = $db->prepare("INSERT INTO rate_limits (ip_address, action) VALUES (?, ?)");
    $stmt->bind_param("ss", $ip, $action);
    $stmt->execute();
    $stmt->close();
    
    return true;
}

// Función de firma HMAC
function signData($data) {
    return hash_hmac(HMAC_ALGO, $data, SECRET_KEY);
}

// Verificar firma
function verifySignature($data, $signature) {
    $expected = signData($data);
    return hash_equals($expected, $signature);
}

// Generar license key único
function generateLicenseKey($domain) {
    $prefix = strtoupper(substr(md5($domain . SECRET_KEY), 0, 8));
    $middle = strtoupper(substr(md5(uniqid()), 0, 8));
    $suffix = strtoupper(substr(hash('sha256', $domain . time() . SECRET_KEY), 0, 8));
    
    return implode('-', [
        substr($prefix, 0, 4) . substr($prefix, 4, 4),
        substr($middle, 0, 4) . substr($middle, 4, 4),
        substr($suffix, 0, 4) . substr($suffix, 4, 4)
    ]);
}

// Sanitizar entrada
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// Función helper para preparar resultados (compatible con servidores sin get_result)
function getStmtAsArrays($stmt) {
    // store_result() trae todos los resultados al cliente inmediatamente
    // Esto libera el servidor para nuevas consultas
    if (!$stmt->store_result()) {
        return [];
    }
    
    $meta = $stmt->result_metadata();
    if (!$meta) {
        return [];
    }
    
    $fields = [];
    $refs = [];
    while ($field = $meta->fetch_field()) {
        $fields[] = $field->name;
        $refs[] = &$data[$field->name];
    }
    
    call_user_func_array([$stmt, 'bind_result'], $refs);
    
    $rows = [];
    while ($stmt->fetch()) {
        $row = [];
        foreach ($fields as $field) {
            $row[$field] = $data[$field];
        }
        $rows[] = $row;
    }
    
    return $rows;
}

// Función helper para obtener una sola fila
function getStmtAsRowArray($stmt) {
    $results = getStmtAsArrays($stmt);
    return !empty($results) ? $results[0] : null;
}

// Validar dominio
function validateDomain($domain) {
    return preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/i', $domain);
}

// ==================== FUNCIONES HELPER JWE ====================

function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Encripta datos en un JWE usando Direct Encryption con AES-256-GCM
 */
function encryptJWE($payload, $secret) {
    $header = ['alg' => 'dir', 'enc' => 'A256GCM'];
    $encodedHeader = base64url_encode(json_encode($header));
    
    // Preparar clave (debe coincidir con la lógica de desencriptación)
    if (strlen($secret) === 32) {
        $key = $secret;
    } else {
        $key = hash('sha256', $secret, true);
    }
    
    // IV de 12 bytes (96 bits) recomendado para GCM
    $iv = openssl_random_pseudo_bytes(12);
    $tag = ""; // Se pasará por referencia
    
    // Encriptar y generar Tag de autenticación
    // IMPORTANTE: Pasar $encodedHeader como AAD para proteger la integridad del header
    $ciphertext = openssl_encrypt($payload, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $encodedHeader, 16);
    
    if ($ciphertext === false) {
        throw new Exception("Fallo al encriptar JWE: " . openssl_error_string());
    }
    
    // JWE Compact Serialization: Header..IV.Ciphertext.Tag
    return $encodedHeader . '..' . base64url_encode($iv) . '.' . base64url_encode($ciphertext) . '.' . base64url_encode($tag);
}

function base64url_decode($data) {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

/**
 * Desencripta un JWE usando Direct Encryption con AES-256-GCM
 * Estructura esperada: Header.Key(empty).IV.Ciphertext.Tag
 */
function decryptJWE($jwe, $secret) {
    $parts = explode('.', trim($jwe));
    if (count($parts) !== 5) {
        throw new Exception("Formato JWE inválido");
    }

    list($encodedHeader, $encodedKey, $encodedIv, $encodedCiphertext, $encodedTag) = $parts;

    $header = json_decode(base64url_decode($encodedHeader), true);
    if (!$header) {
        throw new Exception("Header JWE corrupto");
    }

    // Validar algoritmos (Asumiendo Direct Encryption con AES-GCM)
    // Si tu cliente usa otros algoritmos, ajusta estas validaciones
    if (($header['alg'] ?? '') !== 'dir') throw new Exception("Algoritmo JWE no soportado (se espera 'dir')");
    if (($header['enc'] ?? '') !== 'A256GCM') throw new Exception("Encriptación JWE no soportada (se espera 'A256GCM')");

    $iv = base64url_decode($encodedIv);
    $ciphertext = base64url_decode($encodedCiphertext);
    $tag = base64url_decode($encodedTag);
    
    // En alg='dir', la clave compartida se usa directamente como CEK.
    // AES-256 requiere exactamente 32 bytes.
    if (strlen($secret) === 32) {
        $key = $secret;
    } else {
        $key = hash('sha256', $secret, true);
    }

    // IMPORTANTE: Pasar el header codificado como AAD (Additional Authenticated Data) para validar la integridad
    $decrypted = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $encodedHeader);

    if ($decrypted === false) {
        throw new Exception("Fallo en desencriptación (firma o clave inválida) - OpenSSL: " . openssl_error_string());
    }

    $data = json_decode($decrypted, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JWE Desencriptado exitosamente pero NO es JSON válido. Contenido: " . $decrypted);
        throw new Exception("El contenido desencriptado no es un JSON válido");
    }

    return $data;
}
?>