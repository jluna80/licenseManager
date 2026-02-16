<?php
// admin/license_action.php - Acciones rápidas en licencias
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
$manager = new Manager();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Método no permitido');
}

$csrf = $_POST['csrf_token'] ?? '';
if (!verifyCSRFToken($csrf)) {
    $_SESSION['error'] = 'Token de seguridad inválido';
    header('Location: ' . ($_POST['redirect'] ?? 'index.php'));
    exit;
}

$action = $_POST['action'] ?? '';
$license_id = intval($_POST['license_id'] ?? 0);
$redirect = $_POST['redirect'] ?? 'index.php';

if ($license_id <= 0) {
    $_SESSION['error'] = 'ID de licencia inválido';
    header("Location: $redirect");
    exit;
}

switch ($action) {
    case 'toggle_auto_renew':
        $auto_renew = intval($_POST['auto_renew'] ?? 0);
        $result = $manager->setAutoRenew($license_id, $auto_renew);
        
        if ($result['success']) {
            $_SESSION['message'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['error'];
        }
        break;
    
    default:
        $_SESSION['error'] = 'Acción no definida';
}

header("Location: $redirect");
exit;
?>
