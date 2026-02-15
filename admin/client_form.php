<?php
// admin/client_form.php - Formulario para crear/editar cliente
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
$manager = new Manager();
$csrf_token = generateCSRFToken();

$client = null;
$is_edit = false;
$title = 'Nuevo Cliente';

if (isset($_GET['id'])) {
    $client_id = intval($_GET['id']);
    $client = $manager->getClientById($client_id);
    if (!$client) {
        die('Cliente no encontrado');
    }
    $is_edit = true;
    $title = 'Editar Cliente';
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $company = sanitize($_POST['company'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $csrf = $_POST['csrf_token'] ?? '';
        
        if (!verifyCSRFToken($csrf)) {
            throw new Exception('Token de seguridad inválido');
        }
        
        if ($is_edit) {
            $result = $manager->updateClient(
                $client['id'],
                $name,
                $email,
                $company,
                $phone,
                $address
            );
        } else {
            $result = $manager->createClient(
                $name,
                $email,
                $company,
                $phone,
                $address
            );
        }
        
        if ($result['success']) {
            header('Location: clients.php');
            exit;
        } else {
            $error = $result['error'];
        }
    } catch (Exception $e) {
        error_log("Error en client_form.php: " . $e->getMessage());
        $error = "Error del sistema";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - Sistema de Licencias</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?= $title ?></h1>
            <div class="user-info">
                <a href="change_password.php" class="btn btn-small">Cambiar Contraseña</a>
                <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Navegación Principal -->
        <?php include 'navbar.php'; ?>

        <div class="content">
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="form-container">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="form-group">
                    <label for="name">Nombre del Cliente *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?= $is_edit ? htmlspecialchars($client['name']) : '' ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               value="<?= $is_edit ? htmlspecialchars($client['email']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Teléfono</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?= $is_edit ? htmlspecialchars($client['phone']) : '' ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="company">Empresa</label>
                    <input type="text" id="company" name="company" 
                           value="<?= $is_edit ? htmlspecialchars($client['company']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="address">Dirección</label>
                    <textarea id="address" name="address" rows="3"><?= $is_edit ? htmlspecialchars($client['address']) : '' ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?= $is_edit ? 'Actualizar' : 'Crear' ?> Cliente
                    </button>
                    <a href="clients.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <style>
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            max-width: 600px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-actions {
            margin-top: 30px;
            display: flex;
            gap: 10px;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</body>
</html>
