<?php
// admin/download_license.php - Descargar archivo de licencia
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
require_once '../includes/config.php';

$license_id = intval($_GET['id'] ?? 0);
$format = $_GET['format'] ?? 'json';

// Si JWE_SECRET_KEY_ONLY está activo, forzar formato JWE
if (defined('JWE_SECRET_KEY_ONLY') && JWE_SECRET_KEY_ONLY === true) {
    $format = 'jwe';
}

if ($license_id <= 0) {
    die('ID de licencia inválido');
}

$manager = new Manager();
$license = $manager->getLicenseById($license_id);

if (!$license) {
    die('Licencia no encontrada');
}

// Preparar datos de licencia para descarga
$metadata = json_decode($license['license_metadata'] ?? '{}', true);
$features_data = $metadata['features'] ?? (object)[];

// Asegurar que features sea un objeto incluso si está vacío
if (empty($features_data)) {
    $features_data = (object)[];
}

$license_data = [
    'version' => '1.0',
    'license_key' => $license['license_key'],
    'domain' => $license['machine_id'],
    'issued' => $license['issued_date'],
    'expires' => $license['expiration_date'],
    'client' => [
        'id' => intval($license['client_id']),
        'name' => $license['client_name'],
        'email' => $license['client_email'],
        'company' => $license['client_company'] ?? null
    ],
    'product' => [
        'id' => intval($license['product_id']),
        'name' => $license['product_name'],
        'description' => $license['product_description']
    ],
    'features' => $features_data,
    'server_url' => $metadata['license_server'] ?? BASE_URL . '/api',
    'signature' => signData($license['license_key'] . $license['machine_id'] . $license['expiration_date'] . json_encode($features_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . SECRET_KEY)
];

$content = json_encode($license_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$extension = 'lic';

// Si se solicita JWE, encriptar el contenido
if ($format === 'jwe') {
    if (!defined('JWE_SECRET_KEY')) {
        die('Error: JWE_SECRET_KEY no definida en configuración');
    }
    try {
        $content = encryptJWE($content, JWE_SECRET_KEY);
        $extension = 'jwe';
    } catch (Exception $e) {
        die('Error generando JWE: ' . $e->getMessage());
    }
}

// Limpiar cualquier output previo y enviar headers para descarga
ob_clean();
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="license_' . htmlspecialchars($license['machine_id']) . '_' . date('Ymd') . '.' . $extension . '"');
header('Content-Length: ' . strlen($content));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo $content;
exit;
?>
