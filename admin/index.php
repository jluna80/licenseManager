<?php
// admin/index.php
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/config.php';

$db = getDB();

// Generar token CSRF para formularios
$csrf_token = generateCSRFToken();

// Obtener estadísticas con consultas preparadas
$stats = [];

// Total licencias
$stmt = $db->prepare("SELECT COUNT(*) as total FROM licenses");
$stmt->execute();
$row = getStmtAsRowArray($stmt);
$stats['total'] = $row['total'] ?? 0;

// Licencias activas
$stmt = $db->prepare("SELECT COUNT(*) as total FROM licenses WHERE is_active = 1 AND is_revoked = 0");
$stmt->execute();
$row = getStmtAsRowArray($stmt);
$stats['active'] = $row['total'] ?? 0;

// Licencias por expirar (próximos 30 días)
$stmt = $db->prepare("SELECT COUNT(*) as total FROM licenses 
                      WHERE expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                      AND is_active = 1 AND is_revoked = 0");
$stmt->execute();
$row = getStmtAsRowArray($stmt);
$stats['expiring_soon'] = $row['total'] ?? 0;

// Heartbeats últimas 24h
$stmt = $db->prepare("SELECT COUNT(*) as total FROM heartbeat_logs 
                      WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$stmt->execute();
$row = getStmtAsRowArray($stmt);
$stats['heartbeats_24h'] = $row['total'] ?? 0;

// Clientes activos
$stmt = $db->prepare("SELECT COUNT(*) as total FROM clients WHERE is_active = 1");
$stmt->execute();
$row = getStmtAsRowArray($stmt);
$stats['clients'] = $row['total'] ?? 0;

// Obtener clientes y productos para selects
$clients = [];
$result = $db->query("SELECT id, name, company FROM clients WHERE is_active = 1 ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $clients[] = $row;
}

$products = [];
$result = $db->query("SELECT id, name FROM products WHERE is_active = 1 ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Obtener licencias recientes
$recent_licenses = [];
$stmt = $db->prepare("
    SELECT l.id, l.license_key, l.client_id, l.product_id, l.machine_id, l.expiration_date, 
           l.last_heartbeat, l.is_active, l.is_revoked, l.auto_renew, 
           c.name as client_name, p.name as product_name 
    FROM licenses l
    JOIN clients c ON l.client_id = c.id
    JOIN products p ON l.product_id = p.id
    ORDER BY l.id DESC 
    LIMIT 20
");
$stmt->execute();
$recent_licenses = getStmtAsArrays($stmt);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Licencias</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Panel de Control de Licencias</h1>
            <div class="user-info">
                <span>Bienvenido, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
                <a href="change_password.php" class="btn btn-small">Cambiar Contraseña</a>
                <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Navegación Principal -->
        <?php include 'navbar.php'; ?>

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
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <h3>Total Licencias</h3>
                    <p class="stat-number"><?= $stats['total'] ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-content">
                    <h3>Activas</h3>
                    <p class="stat-number"><?= $stats['active'] ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚠️</div>
                <div class="stat-content">
                    <h3>Por Expirar</h3>
                    <p class="stat-number"><?= $stats['expiring_soon'] ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">❤️</div>
                <div class="stat-content">
                    <h3>Heartbeats 24h</h3>
                    <p class="stat-number"><?= $stats['heartbeats_24h'] ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <h3>Clientes</h3>
                    <p class="stat-number"><?= $stats['clients'] ?></p>
                </div>
            </div>
        </div>
        
        <div class="actions-panel">
            <h2>Generar Nueva Licencia</h2>
            <form action="generate_offline.php" method="POST" class="license-form">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="domain">Dominio:</label>
                        <input type="text" id="domain" name="domain" required 
                               placeholder="ej: cliente.com" pattern="^([a-z0-9-]+\.)+[a-z]{2,}$"
                               title="Formato de dominio válido">
                    </div>
                    
                    <div class="form-group">
                        <label for="days">Días de validez:</label>
                        <input type="number" id="days" name="days" value="90" min="1" max="3650" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="client_id">Cliente:</label>
                        <select id="client_id" name="client_id" required>
                            <option value="">Seleccionar cliente...</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?= $client['id'] ?>">
                                    <?= htmlspecialchars($client['name'] . ' - ' . $client['company']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="product_id">Producto:</label>
                        <select id="product_id" name="product_id" required>
                            <option value="">Seleccionar producto...</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= $product['id'] ?>">
                                    <?= htmlspecialchars($product['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="custom_url">URL del servidor (opcional):</label>
                    <input type="url" id="custom_url" name="custom_url" 
                           placeholder="https://tuservidor.com/api">
                </div>
                
                <div class="form-group">
                    <label for="features">Características (formato: clave=valor, separadas por coma):</label>
                    <textarea id="features" name="features" rows="3"
                           placeholder="Ejemplo: premium=true, api=true, max_users=10, modules=email;ftp"></textarea>
                    <small>Ejemplo: <code>premium=true, api=false, max_users=50, plan=pro</code></small>
                </div>
                
                <button type="submit" class="btn btn-primary">Generar y Descargar Licencia</button>
            </form>
        </div>
        
        <div class="licenses-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2>Licencias Recientes</h2>
                <a href="licenses.php" class="btn btn-primary" style="margin: 0;">Ver todas las licencias →</a>
            </div>
            <div class="table-responsive">
                <table class="licenses-table">
                    <thead>
                        <tr>
                            <th>Licencia</th>
                            <th>Cliente</th>
                            <th>Producto</th>
                            <th>Dominio</th>
                            <th>Expira</th>
                            <th>Auto-Renew</th>
                            <th>Último Heartbeat</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_licenses as $license): ?>
                            <?php
                            $status_class = 'status-active';
                            $status_text = 'Activa';
                            
                            if ($license['is_revoked']) {
                                $status_class = 'status-revoked';
                                $status_text = 'Revocada';
                            } elseif (!$license['is_active']) {
                                $status_class = 'status-inactive';
                                $status_text = 'Inactiva';
                            } elseif ($license['expiration_date'] < date('Y-m-d')) {
                                $status_class = 'status-expired';
                                $status_text = 'Expirada';
                            }
                            
                            $heartbeat_class = $license['last_heartbeat'] ? 
                                (strtotime($license['last_heartbeat']) > strtotime('-7 days') ? 'heartbeat-ok' : 'heartbeat-warning') 
                                : 'heartbeat-never';
                            ?>
                            <tr>
                                <td><code><?= htmlspecialchars(substr($license['license_key'], 0, 16)) ?>...</code></td>
                                <td><?= htmlspecialchars($license['client_name']) ?></td>
                                <td><?= htmlspecialchars($license['product_name']) ?></td>
                                <td><?= htmlspecialchars($license['machine_id']) ?></td>
                                <td><?= date('d/m/Y', strtotime($license['expiration_date'])) ?></td>
                                <td style="text-align: center;">
                                    <span style="background: <?= $license['auto_renew'] ? '#d4edda' : '#f8d7da' ?>; padding: 4px 8px; border-radius: 3px; font-size: 12px; color: <?= $license['auto_renew'] ? '#155724' : '#721c24' ?>; font-weight: 600;">
                                        <?= $license['auto_renew'] ? '✓ Sí' : '✗ No' ?>
                                    </span>
                                </td>
                                <td class="<?= $heartbeat_class ?>">
                                    <?= $license['last_heartbeat'] ? date('d/m/Y H:i', strtotime($license['last_heartbeat'])) : 'Nunca' ?>
                                </td>
                                <td><span class="status-badge <?= $status_class ?>"><?= $status_text ?></span></td>
                                <td>
                                    <a href="view_license.php?id=<?= $license['id'] ?>" class="btn-small">👁️ Ver</a>
                                    <!-- <a href="license_form.php?id=<?= $license['id'] ?>" class="btn-small btn-info">✏️ Editar</a> -->
                                    <?php if (defined('JWE_SECRET_KEY_ONLY') && JWE_SECRET_KEY_ONLY === true): ?>
                                        <a href="download_license.php?id=<?= $license['id'] ?>&format=jwe" class="btn-small" download>⬇️ JWE</a>
                                    <?php else: ?>
                                        <a href="download_license.php?id=<?= $license['id'] ?>&format=json" class="btn-small" download>⬇️ JSON</a>
                                        <a href="download_license.php?id=<?= $license['id'] ?>&format=jwe" class="btn-small" download>🔒 JWE</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>