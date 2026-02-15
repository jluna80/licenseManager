<?php
// admin/login.php
require_once '../includes/Auth.php';

$auth = new Auth();

// Si ya está logueado, redirigir
if ($auth->checkSession()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        error_log("Login POST recibido");
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $csrf_token = $_POST['csrf_token'] ?? '';
        
        error_log("Preparado: username=$username, csrf_token length=" . strlen($csrf_token));
        
        $result = $auth->login($username, $password, $csrf_token);
        
        if ($result['success']) {
            error_log("Login exitoso para usuario: $username");
            header('Location: index.php');
            exit;
        } else {
            error_log("Login fallido: " . $result['error']);
            $error = $result['error'];
        }
    } catch (Exception $e) {
        error_log("ERROR en login.php: " . $e->getMessage() . " - " . $e->getTraceAsString());
        $error = "Error del sistema: " . $e->getMessage();
    }
}

// Generar token CSRF
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Licencias</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1>Sistema de Licencias</h1>
            <p>Panel de Administración</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="form-group">
                    <label for="username">Usuario:</label>
                    <input type="text" id="username" name="username" required 
                           autocomplete="username" autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required 
                           autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Iniciar Sesión</button>
            </form>
            
            <div class="login-footer">
                <p>Usuario por defecto: admin / Admin123!</p>
                <p class="small">Cambie la contraseña después del primer acceso</p>
            </div>
        </div>
    </div>
</body>
</html>