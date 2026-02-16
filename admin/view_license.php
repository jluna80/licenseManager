<?php
// admin/view_license.php - Ver detalles de una licencia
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

$license = $manager->getLicenseById($license_id);
if (!$license) {
    die('Licencia no encontrada');
}

$heartbeats = $manager->getLicenseHeartbeats($license_id, 20);
$metadata = json_decode($license['license_metadata'] ?? '{}', true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Licencia - Sistema de Licencias</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Detalles de Licencia</h1>
            <div class="user-info">
                <a href="change_password.php" class="btn btn-small">Cambiar Contraseña</a>
                <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Navegación Principal -->
        <?php include 'navbar.php'; ?>

        <div class="content">
            <div class="license-details">
                <!-- Mensajes -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($_SESSION['message']) ?>
                        <?php unset($_SESSION['message']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <?= htmlspecialchars($_SESSION['error']) ?>
                        <?php unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Información General -->
                <div class="detail-section">
                    <h2>Información General</h2>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Clave de Licencia:</label>
                            <code class="license-key"><?= htmlspecialchars($license['license_key']) ?></code>
                        </div>
                        <div class="detail-item">
                            <label>ID:</label>
                            <span><?= $license['id'] ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Estado:</label>
                            <span class="badge badge-<?= $license['is_revoked'] ? 'danger' : ($license['is_active'] ? 'success' : 'warning') ?>">
                                <?= $license['is_revoked'] ? 'Revocada' : ($license['is_active'] ? 'Activa' : 'Inactiva') ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <label>Creada:</label>
                            <span><?= date('d/m/Y H:i:s', strtotime($license['created_at'])) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Cliente -->
                <div class="detail-section">
                    <h2>Cliente</h2>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Nombre:</label>
                            <span><?= htmlspecialchars($license['client_name']) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Email:</label>
                            <span><?= htmlspecialchars($license['client_email']) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Empresa:</label>
                            <span><?= htmlspecialchars($license['client_company'] ?? 'N/A') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Producto -->
                <div class="detail-section">
                    <h2>Producto</h2>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Nombre:</label>
                            <span><?= htmlspecialchars($license['product_name']) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Descripción:</label>
                            <span><?= htmlspecialchars($license['product_description'] ?? 'N/A') ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Precio:</label>
                            <span>$<?= number_format($license['product_price'], 2) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Detalles de Licencia -->
                <div class="detail-section">
                    <h2>Detalles de Licencia</h2>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Dominio/Máquina:</label>
                            <span><?= htmlspecialchars($license['machine_id']) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Tipo Identificador:</label>
                            <span><?= htmlspecialchars($license['machine_id_type']) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Fecha Emisión:</label>
                            <span><?= date('d/m/Y', strtotime($license['issued_date'])) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Fecha Expiración:</label>
                            <span><?= date('d/m/Y', strtotime($license['expiration_date'])) ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Días Offline Permitidos:</label>
                            <span><?= $license['max_offline_days'] ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Auto-Renovación:</label>
                            <span class="badge badge-<?= $license['auto_renew'] ? 'success' : 'warning' ?>">
                                <?= $license['auto_renew'] ? '✓ Activada' : '✗ Desactivada' ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <label>Último Heartbeat:</label>
                            <span>
                                <?= $license['last_heartbeat'] 
                                    ? date('d/m/Y H:i:s', strtotime($license['last_heartbeat'])) 
                                    : 'Nunca' 
                                ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Metadatos -->
                <?php if (!empty($metadata)): ?>
                    <div class="detail-section">
                        <h2>Metadatos</h2>
                        <div class="metadata-box">
                            <pre><?= json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?></pre>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Heartbeats Recientes -->
                <div class="detail-section">
                    <h2>Heartbeats Recientes</h2>
                    <?php if (empty($heartbeats)): ?>
                        <p class="text-center">Sin registros de heartbeat</p>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Fecha/Hora</th>
                                    <th>IP Address</th>
                                    <th>Tiempo de Respuesta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($heartbeats as $hb): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i:s', strtotime($hb['created_at'])) ?></td>
                                        <td><?= htmlspecialchars($hb['ip_address'] ?? 'N/A') ?></td>
                                        <td><?= $hb['response_time'] ? $hb['response_time'] . 'ms' : 'N/A' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Acciones -->
                <div class="detail-section action-buttons">
                    <a href="index.php" class="btn btn-secondary">Volver</a>
                    <a href="license_form.php?id=<?= $license['id'] ?>" class="btn btn-info">✏️ Editar</a>
                    
                    <?php if (defined('JWE_SECRET_KEY_ONLY') && JWE_SECRET_KEY_ONLY === true): ?>
                        <a href="download_license.php?id=<?= $license['id'] ?>&format=jwe" class="btn btn-primary" download>⬇️ Descargar JWE</a>
                    <?php else: ?>
                        <a href="download_license.php?id=<?= $license['id'] ?>&format=json" class="btn btn-primary" download>⬇️ Descargar JSON</a>
                        <a href="download_license.php?id=<?= $license['id'] ?>&format=jwe" class="btn btn-info" download>🔒 Descargar JWE</a>
                    <?php endif; ?>
                    
                    <form method="POST" action="license_action.php" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <input type="hidden" name="action" value="toggle_auto_renew">
                        <input type="hidden" name="license_id" value="<?= $license['id'] ?>">
                        <input type="hidden" name="auto_renew" value="<?= $license['auto_renew'] ? '0' : '1' ?>">
                        <input type="hidden" name="redirect" value="view_license.php?id=<?= $license['id'] ?>">
                        <button type="submit" class="btn btn-<?= $license['auto_renew'] ? 'warning' : 'success' ?>">
                            <?= $license['auto_renew'] ? '🔄 Desactivar Auto-Renovación' : '🔄 Activar Auto-Renovación' ?>
                        </button>
                    </form>
                    
                    <?php if ($license['is_revoked']): ?>
                        <a href="activate_license.php?id=<?= $license['id'] ?>" 
                           class="btn btn-warning"
                           onclick="return confirm('¿Está seguro de activar esta licencia?')">
                            ✅ Activar Licencia
                        </a>
                    <?php else: ?>
                        <a href="revoke_license.php?id=<?= $license['id'] ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('¿Está seguro de revocar esta licencia?')">
                            🚫 Revocar Licencia
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <style>
        .license-details {
            background: white;
            border-radius: 8px;
            overflow: hidden;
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

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .detail-section {
            padding: 25px;
            border-bottom: 1px solid #eee;
        }

        .detail-section:last-child {
            border-bottom: none;
        }

        .detail-section h2 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #2c3e50;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-item label {
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-item span, .detail-item code {
            color: #333;
            padding: 8px;
            background: #f9f9f9;
            border-radius: 4px;
            word-break: break-all;
            font-size: 14px;
        }

        .license-key {
            font-family: 'Courier New', monospace;
            background: #f0f0f0;
            padding: 10px;
            border-radius: 4px;
            color: #d63031;
            font-weight: 600;
            font-size: 13px;
        }

        .metadata-box {
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            overflow-x: auto;
        }

        .metadata-box pre {
            margin: 0;
            font-size: 12px;
            color: #333;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-start;
            padding-top: 30px;
            padding-bottom: 30px;
            flex-wrap: wrap;
        }

        .action-buttons .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .text-muted {
            color: #999;
            font-style: italic;
        }

        .text-center {
            text-align: center;
            color: #999;
            padding: 20px;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            width: fit-content;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: #f5f5f5;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #ddd;
            font-size: 13px;
        }

        .data-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        .data-table tr:hover {
            background: #f9f9f9;
        }
    </style>
</body>
</html>
