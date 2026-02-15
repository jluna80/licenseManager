<?php
// admin/revoke_license.php - Revocar una licencia
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
$manager = new Manager();

$license_id = intval($_GET['id'] ?? 0);
if ($license_id <= 0) {
    die('ID de licencia inválido');
}

// Verificar que la licencia existe
$license = $manager->getLicenseById($license_id);
if (!$license) {
    die('Licencia no encontrada');
}

// Verificar que no esté ya revocada
if ($license['is_revoked']) {
    header('Location: index.php');
    exit;
}

// Revocar la licencia
$result = $manager->revokeLicense($license_id);

if ($result['success']) {
    $_SESSION['message'] = $result['message'];
} else {
    $_SESSION['error'] = $result['error'];
}

header('Location: index.php');
exit;
?>
