<?php
// admin/product_form.php - Formulario para crear/editar producto
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
$manager = new Manager();
$csrf_token = generateCSRFToken();

$product = null;
$is_edit = false;
$title = 'Nuevo Producto';

if (isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $product = $manager->getProductById($product_id);
    if (!$product) {
        die('Producto no encontrado');
    }
    $is_edit = true;
    $title = 'Editar Producto';
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $csrf = $_POST['csrf_token'] ?? '';
        
        if (!verifyCSRFToken($csrf)) {
            throw new Exception('Token de seguridad inválido');
        }
        
        if ($is_edit) {
            $result = $manager->updateProduct(
                $product['id'],
                $name,
                $description,
                $price
            );
        } else {
            $result = $manager->createProduct(
                $name,
                $description,
                $price
            );
        }
        
        if ($result['success']) {
            header('Location: products.php');
            exit;
        } else {
            $error = $result['error'];
        }
    } catch (Exception $e) {
        error_log("Error en product_form.php: " . $e->getMessage());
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
                    <label for="name">Nombre del Producto *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?= $is_edit ? htmlspecialchars($product['name']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="description">Descripción</label>
                    <textarea id="description" name="description" rows="4"><?= $is_edit ? htmlspecialchars($product['description']) : '' ?></textarea>
                </div>

                <div class="form-group">
                    <label for="price">Precio ($)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" 
                           value="<?= $is_edit ? htmlspecialchars($product['price']) : '0.00' ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?= $is_edit ? 'Actualizar' : 'Crear' ?> Producto
                    </button>
                    <a href="products.php" class="btn btn-secondary">Cancelar</a>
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
