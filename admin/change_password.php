<?php
// admin/change_password.php
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/config.php';

$error = '';
$success = '';
$csrf_token = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';
    
    if ($new_password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } else {
        $result = $auth->changePassword($_SESSION['admin_id'], $current_password, $new_password, $token);
        
        if ($result['success']) {
            $success = 'Contraseña actualizada correctamente';
        } else {
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cambiar Contraseña</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Cambiar Contraseña</h1>
            <div class="user-info">
                <span>Bienvenido, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
                <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Navegación Principal -->
        <?php include 'navbar.php'; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <div class="password-form-container">
            <form method="POST" class="password-form">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="form-group">
                    <label for="current_password">Contraseña Actual:</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">Nueva Contraseña:</label>
                    <input type="password" id="new_password" name="new_password" required>
                    <small class="hint">Mínimo 8 caracteres, debe incluir mayúsculas, minúsculas y números</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmar Nueva Contraseña:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Actualizar Contraseña</button>
            </form>
        </div>
    </div>
</body>
</html>