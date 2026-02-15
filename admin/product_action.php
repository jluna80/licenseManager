<?php
// admin/product_action.php - Manejo de acciones en productos
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
$manager = new Manager();

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);
$status = intval($_GET['status'] ?? 0);

if ($action === 'toggle' && $id > 0) {
    $result = $manager->toggleProduct($id, $status);
    if ($result['success']) {
        $_SESSION['message'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['error'];
    }
}

header('Location: products.php');
exit;
?>
