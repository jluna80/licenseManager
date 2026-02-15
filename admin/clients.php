<?php
// admin/clients.php - Listado de clientes
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
$manager = new Manager();
$csrf_token = generateCSRFToken();

// Obtener todos los clientes
$clients = $manager->getAllClients(false);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes - Sistema de Licencias</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Gestión de Clientes</h1>
            <div class="user-info">
                <span>Bienvenido, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
                <a href="change_password.php" class="btn btn-small">Cambiar Contraseña</a>
                <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Navegación Principal -->
        <?php include 'navbar.php'; ?>

        <div class="content">
            <div class="action-bar">
                <a href="client_form.php" class="btn btn-primary">+ Nuevo Cliente</a>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Empresa</th>
                        <th>Teléfono</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clients)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No hay clientes registrados</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clients as $client): ?>
                            <tr>
                                <td><?= htmlspecialchars($client['id']) ?></td>
                                <td><?= htmlspecialchars($client['name']) ?></td>
                                <td><?= htmlspecialchars($client['email'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($client['company'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($client['phone'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="badge <?= $client['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                                        <?= $client['is_active'] ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="client_form.php?id=<?= $client['id'] ?>" class="btn btn-small btn-info">Editar</a>
                                    <a href="client_action.php?action=toggle&id=<?= $client['id'] ?>&status=<?= $client['is_active'] ? 0 : 1 ?>" class="btn btn-small btn-warning">
                                        <?= $client['is_active'] ? 'Desactivar' : 'Activar' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <style>
        .action-bar {
            margin: 20px 0;
            display: flex;
            gap: 10px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .data-table th {
            background: #f5f5f5;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #ddd;
        }
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        .data-table tr:hover {
            background: #f9f9f9;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        .text-center {
            text-align: center;
        }
    </style>
</body>
</html>
