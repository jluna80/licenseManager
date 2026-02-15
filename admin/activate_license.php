<?php
// admin/activate_license.php - Activar una licencia revocada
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

// Verificar que esté revocada
if (!$license['is_revoked']) {
    $_SESSION['error'] = 'La licencia ya está activa';
    header('Location: index.php');
    exit;
}

// Activar la licencia
$result = $manager->activateLicense($license_id);

if ($result['success']) {
    $_SESSION['message'] = $result['message'];
} else {
    $_SESSION['error'] = $result['error'];
}

header('Location: view_license.php?id=' . $license_id);
exit;
?>
