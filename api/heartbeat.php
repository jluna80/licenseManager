<?php
// api/heartbeat.php
header('Content-Type: application/json');
require_once '../includes/config.php';

// Capturar tiempo inicial para medir response time
$start_time = microtime(true);

// Rate limiting por IP
if (!checkRateLimit($_SERVER['REMOTE_ADDR'], 'heartbeat')) {
    http_response_code(429);
    echo json_encode(['error' => 'Demasiadas peticiones. Espere 1 hora.']);
    exit;
}

$raw_input = file_get_contents('php://input');
$input = json_decode($raw_input, true);

// Si no es un JSON válido, verificar si es un JWE (Token Encriptado)
if (json_last_error() !== JSON_ERROR_NONE || $input === null) {
    // JWE Compact Serialization tiene 5 partes separadas por puntos
    if (substr_count($raw_input, '.') === 4) {
        try {
            if (!defined('JWE_SECRET_KEY')) {
                throw new Exception("JWE_SECRET_KEY no está definida en config.php");
            }
            $input = decryptJWE($raw_input, JWE_SECRET_KEY);
            $esJWE = true;
        } catch (Exception $e) {
            error_log("Error procesando JWE en heartbeat: " . $e->getMessage());
            // No salimos aquí, dejamos que las validaciones siguientes fallen por falta de 'domain'
            $input = []; 
        }
    }
}

if (JWE_SECRET_KEY_ONLY && !$esJWE) {
    http_response_code(400);
    echo json_encode(['error' => 'Se requiere un JWE válido en el cuerpo de la solicitud']);
    exit;
}

// Solo dominio es obligatorio
if (!isset($input['domain'])) {
    http_response_code(400);
    echo json_encode(['error' => 'domain es requerido']);
    error_log("Error en heartbeat: 'domain' no proporcionado. Request: " . json_encode($input) . " raw: " . $raw_input);
    exit;
}

$db = getDB();
$domain = $input['domain'];
// $license_key = $input['license_key'] ?? null;

// Validar formato del dominio
if (!validateDomain($domain)) {
    echo json_encode([
        'valid' => false, 
        'reason' => 'Formato de dominio inválido',
        'request' => $input
    ]);
    exit;
}

// Buscar licencia - si viene license_key, usarla; si no, buscar solo por dominio
// if ($license_key) {
//     $stmt = $db->prepare("
//         SELECT l.*, c.name as client_name, c.email as client_email, 
//                p.name as product_name, p.description as product_description
//         FROM licenses l
//         JOIN clients c ON l.client_id = c.id
//         JOIN products p ON l.product_id = p.id
//         WHERE l.license_key = ? AND l.machine_id = ? AND l.is_active = 1
//         LIMIT 1
//     ");
//     $stmt->bind_param("ss", $license_key, $domain);
// } else {
    $stmt = $db->prepare("
        SELECT l.id, l.license_key, l.machine_id, l.machine_id_type, l.issued_date, l.expiration_date,
               l.last_heartbeat, l.max_offline_days, l.auto_renew, l.is_active, l.is_revoked, 
               l.license_metadata, c.name as client_name, c.email as client_email, 
               p.name as product_name, p.description as product_description
        FROM licenses l
        JOIN clients c ON l.client_id = c.id
        JOIN products p ON l.product_id = p.id
        WHERE l.machine_id = ? AND l.is_active = 1
        LIMIT 1
    ");
    $stmt->bind_param("s", $domain);
// }

$stmt->execute();
$license_data = getStmtAsArrays($stmt);

if (empty($license_data)) {
    echo json_encode([
        'valid' => false, 
        'reason' => 'Licencia no encontrada o inactiva',
        'request' => $input
    ]);
    exit;
}

$license = $license_data[0];

// Verificar si está revocada
if ($license['is_revoked']) {
    echo json_encode([
        'valid' => false, 
        'reason' => 'Licencia revocada',
        'request' => $input
    ]);
    exit;
}

// Verificar expiración
$today = date('Y-m-d');
if ($today > $license['expiration_date']) {
    echo json_encode([
        'valid' => false, 
        'reason' => 'Licencia expirada',
        'expiration_date' => $license['expiration_date'],
        'request' => $input
    ]);
    exit;
}

// ¡HEARTBEAT! Registrar y renovar si auto_renew está activado
$new_expiration = $license['expiration_date']; // Por defecto, mantener la misma fecha

if ($license['auto_renew']) {
    // Si auto_renew es true, renovar por el período de gracia
    $new_expiration = date('Y-m-d', strtotime("+" . HEARTBEAT_GRACE_DAYS . " days"));
    
    $update_stmt = $db->prepare("
        UPDATE licenses 
        SET last_heartbeat = NOW(), expiration_date = ? 
        WHERE id = ?
    ");
    $update_stmt->bind_param("si", $new_expiration, $license['id']);
} else {
    // Si auto_renew es false, solo registrar el heartbeat sin renovar
    $update_stmt = $db->prepare("
        UPDATE licenses 
        SET last_heartbeat = NOW()
        WHERE id = ?
    ");
    $update_stmt->bind_param("i", $license['id']);
}
$update_stmt->execute();
$update_stmt->close();

// Calcular response time en milisegundos
$end_time = microtime(true);
$response_time = intval(($end_time - $start_time) * 1000);

// Registrar heartbeat con consulta preparada
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$request_json = json_encode($input, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$log_stmt = $db->prepare("
    INSERT INTO heartbeat_logs (license_id, machine_id, ip_address, user_agent, response_time, request_data) 
    VALUES (?, ?, ?, ?, ?, ?)
");
$log_stmt->bind_param("isssss", $license['id'], $domain, $ip, $ua, $response_time, $request_json);
$log_stmt->execute();
$log_stmt->close();

// Obtener metadatos
$metadata = json_decode($license['license_metadata'] ?? '{}', true);

// Generar firma para validación del cliente
// Incluye: license_key + domain + expiration + features + SECRET_KEY
$features_for_signature = json_encode($metadata['features'] ?? (object)[], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$signature_data = $license['license_key'] . $domain . $new_expiration . $features_for_signature . SECRET_KEY;
$signature = signData($signature_data);

// Calcular días restantes
$expiration_timestamp = strtotime($new_expiration);
$days_remaining = ceil(($expiration_timestamp - time()) / 86400);

// Enviar respuesta
if ($esJWE) {
    // Si el request original era un JWE, responder también con un JWE para mayor seguridad
    $response_payload = json_encode([
        'valid' => true,
        'license_key' => $license['license_key'],
        'domain' => $domain,
        'expiration_date' => $new_expiration,
        'days_remaining' => $days_remaining,
        'client' => [
            'name' => $license['client_name'],
            'email' => $license['client_email']
        ],
        'product' => [
            'name' => $license['product_name'],
            'description' => $license['product_description']
        ],
        'server_url' => $metadata['license_server'] ?? BASE_URL . '/api',
        'features' => (isset($metadata['features']) && !empty($metadata['features'])) ? $metadata['features'] : (object)[],
        'signature' => $signature,
        'last_heartbeat' => date('Y-m-d H:i:s'),
        'request' => $input
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // Encriptar la respuesta completa como JWE para proteger la confidencialidad e integridad de los datos sensibles
    echo encryptJWE($response_payload, JWE_SECRET_KEY);
} else { 
echo json_encode([
    'valid' => true,
    'license_key' => $license['license_key'],
    'domain' => $domain,
    'expiration_date' => $new_expiration,
    'days_remaining' => $days_remaining,
    'client' => [
        'name' => $license['client_name'],
        'email' => $license['client_email']
    ],
    'product' => [
        'name' => $license['product_name'],
        'description' => $license['product_description']
    ],
    'server_url' => $metadata['license_server'] ?? BASE_URL . '/api',
    'features' => (isset($metadata['features']) && !empty($metadata['features'])) ? $metadata['features'] : (object)[],
    'signature' => $signature,
    'last_heartbeat' => date('Y-m-d H:i:s'),
    'request' => $input
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

?>