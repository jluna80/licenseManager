<?php
// admin/generate_offline.php
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verificar CSRF
if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    die('Error de seguridad');
}

$domain = sanitize($_POST['domain'] ?? '');
$days = intval($_POST['days'] ?? 90);
$client_id = intval($_POST['client_id'] ?? 0);
$product_id = intval($_POST['product_id'] ?? 0);
$custom_url = filter_var($_POST['custom_url'] ?? '', FILTER_VALIDATE_URL);
$features_input = sanitize($_POST['features'] ?? '');

// Validaciones
if (!validateDomain($domain)) {
    die('Error: Formato de dominio inválido');
}

if ($days < 1 || $days > 3650) {
    die('Error: Días debe estar entre 1 y 3650');
}

if ($client_id <= 0 || $product_id <= 0) {
    die('Error: Cliente y producto son requeridos');
}

$db = getDB();

// Verificar que cliente existe y obtener sus datos
$stmt = $db->prepare("SELECT id, name, email, company FROM clients WHERE id = ? AND is_active = 1");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$client_data = getStmtAsArrays($stmt);
if (empty($client_data)) {
    die('Error: Cliente no encontrado o inactivo');
}
$client_info = $client_data[0];

// Verificar que producto existe y obtener sus datos
$stmt = $db->prepare("SELECT id, name, description, price FROM products WHERE id = ? AND is_active = 1");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_data = getStmtAsArrays($stmt);
if (empty($product_data)) {
    die('Error: Producto no encontrado o inactivo');
}
$product_info = $product_data[0];

// Verificar que el dominio no tenga ya una licencia activa
$stmt = $db->prepare("
    SELECT id FROM licenses 
    WHERE machine_id = ? AND is_active = 1 AND is_revoked = 0 
    AND expiration_date > CURDATE()
");
$stmt->bind_param("s", $domain);
$stmt->execute();
$license_data = getStmtAsArrays($stmt);
if (!empty($license_data)) {
    die('Error: Ya existe una licencia activa para este dominio');
}

// Generar license key
$license_key = generateLicenseKey($domain);

// Fechas
$issued = date('Y-m-d');
$expires = date('Y-m-d', strtotime("+$days days"));

// Procesar features como JSON válido
// Formato esperado: clave=valor, clave2=valor2
// Ejemplo: premium=true, api=true, max_users=10, modules=email;ftp
$features_data = [];
if ($features_input) {
    $pairs = explode(',', $features_input);
    foreach ($pairs as $pair) {
        $pair = trim($pair);
        if (strpos($pair, '=') !== false) {
            list($key, $value) = explode('=', $pair, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Intentar convertir valor a tipo apropiado
            if ($value === 'true') {
                $features_data[$key] = true;
            } elseif ($value === 'false') {
                $features_data[$key] = false;
            } elseif ($value === 'null') {
                $features_data[$key] = null;
            } elseif (is_numeric($value)) {
                $features_data[$key] = floatval($value);
            } else {
                $features_data[$key] = $value;
            }
        }
    }
}

// Si no hay features, usar un objeto vacío
if (empty($features_data)) {
    $features_data = new \stdClass();
}

// Metadatos (incluye features para almacenar en BD)
$metadata = [
    'features' => $features_data,
    'generated_by' => $_SESSION['admin_username'],
    'generated_at' => date('Y-m-d H:i:s')
];

if (!empty($custom_url)) {
    $metadata['license_server'] = $custom_url;
}

$metadata_json = json_encode($metadata);

// Guardar en BD con consulta preparada
$stmt = $db->prepare("
    INSERT INTO licenses 
    (license_key, client_id, product_id, machine_id, machine_id_type, 
     issued_date, expiration_date, license_metadata) 
    VALUES (?, ?, ?, ?, 'domain', ?, ?, ?)
");

$stmt->bind_param(
    "siissss", 
    $license_key, 
    $client_id, 
    $product_id, 
    $domain, 
    $issued, 
    $expires, 
    $metadata_json
);

if (!$stmt->execute()) {
    error_log("Error al crear licencia: " . $db->error);
    $stmt->close();
    die('Error al crear la licencia');
}

$license_id = $db->insert_id;
$stmt->close();

// Registrar en auditoría
$audit_stmt = $db->prepare("
    INSERT INTO audit_logs (admin_id, action, details, ip_address) 
    VALUES (?, 'generate_license', ?, ?)
");
$details = json_encode([
    'license_id' => $license_id,
    'license_key' => $license_key,
    'domain' => $domain,
    'client_id' => $client_id,
    'product_id' => $product_id
]);
$ip = $_SERVER['REMOTE_ADDR'];
$audit_stmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
$audit_stmt->execute();
$audit_stmt->close();

// Generar archivo de licencia
// Incluir features en la firma para mayor seguridad
// Asegurar que features sea un objeto incluso si está vacío
if (empty($features_data)) {
    $features_data = (object)[];
}

$features_for_signature = json_encode($features_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$signature_data = $license_key . $domain . $expires . $features_for_signature . SECRET_KEY;

$license_data = [
    'version' => '1.0',
    'license_key' => $license_key,
    'domain' => $domain,
    'issued' => $issued,
    'expires' => $expires,
    'client' => [
        'id' => intval($client_info['id']),
        'name' => $client_info['name'],
        'email' => $client_info['email'],
        'company' => $client_info['company'] ?? null
    ],
    'product' => [
        'id' => intval($product_info['id']),
        'name' => $product_info['name'],
        'description' => $product_info['description']
    ],
    'features' => $features_data,
    'server_url' => $custom_url ?: BASE_URL . '/api',
    'signature' => signData($signature_data)
];

// Devolver archivo para descargar
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="license_' . $domain . '_' . date('Ymd') . '.lic"');
$json_output = json_encode($license_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// Limpiar cualquier output previo antes de enviar
ob_clean();
header('Content-Length: ' . strlen($json_output));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo $json_output;
exit;