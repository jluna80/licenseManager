<?php
// admin/license_form.php - Editar detalles de licencia
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/Manager.php';
$manager = new Manager();
$csrf_token = generateCSRFToken();

$license_id = intval($_GET['id'] ?? 0);
if ($license_id <= 0) {
    die('ID de licencia inválido');
}

$license = $manager->getLicenseById($license_id);
if (!$license) {
    die('Licencia no encontrada');
}

$metadata = json_decode($license['license_metadata'] ?? '{}', true);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $days = intval($_POST['expiration_days'] ?? 30);
        $custom_url = filter_var($_POST['custom_url'] ?? '', FILTER_VALIDATE_URL) ?: '';
        $features_input = sanitize($_POST['features'] ?? '');
        $auto_renew = isset($_POST['auto_renew']) ? true : false;
        $csrf = $_POST['csrf_token'] ?? '';
        
        if (!verifyCSRFToken($csrf)) {
            throw new Exception('Token de seguridad inválido');
        }
        
        if ($days < 1 || $days > 3650) {
            throw new Exception('Dias debe estar entre 1 y 3650');
        }
        
        // Procesar features como JSON válido
        // Formato esperado: clave=valor, clave2=valor2
        // Ejemplo: premium=true, api=true, max_users=10
        $features_data = [];
        if ($features_input) {
            $pairs = explode(',', $features_input);
            foreach ($pairs as $pair) {
                $pair = trim($pair);
                if (strpos($pair, '=') !== false) {
                    list($key, $value) = explode('=', $pair, 2);
                    $key = trim($key);
                    $value = trim($value);
                    
                    // Intentar convertir valor a tipo apropiado
                    if ($value === 'true') {
                        $features_data[$key] = true;
                    } elseif ($value === 'false') {
                        $features_data[$key] = false;
                    } elseif ($value === 'null') {
                        $features_data[$key] = null;
                    } elseif (is_numeric($value)) {
                        $features_data[$key] = floatval($value);
                    } else {
                        $features_data[$key] = $value;
                    }
                }
            }
        }
        
        // Si no hay features, usar un objeto vacío
        if (empty($features_data)) {
            $features_data = new \stdClass();
        }
        
        $result = $manager->updateLicense(
            $license_id,
            $days,
            $custom_url,
            $features_data,
            $auto_renew
        );
        
        if ($result['success']) {
            $success = $result['message'];
            // Recargar datos
            $license = $manager->getLicenseById($license_id);
            $metadata = json_decode($license['license_metadata'] ?? '{}', true);
        } else {
            $error = $result['error'];
        }
    } catch (Exception $e) {
        error_log("Error en license_form.php: " . $e->getMessage());
        $error = $e->getMessage();
    }
}

// Calcular días restantes
$expiration_date = strtotime($license['expiration_date']);
$today = time();
$days_remaining = ceil(($expiration_date - $today) / 86400);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Licencia - Sistema de Licencias</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Editar Licencia</h1>
            <div class="user-info">
                <a href="change_password.php" class="btn btn-small">Cambiar Contraseña</a>
                <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Navegación Principal -->
        <?php include 'navbar.php'; ?>

        <div class="content">
            <div class="form-container">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <!-- Info de la Licencia -->
                <div class="info-box">
                    <h3>Información de la Licencia</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Clave:</label>
                            <code><?= htmlspecialchars($license['license_key']) ?></code>
                        </div>
                        <div class="info-item">
                            <label>Cliente:</label>
                            <span><?= htmlspecialchars($license['client_name']) ?></span>
                        </div>
                        <div class="info-item">
                            <label>Producto:</label>
                            <span><?= htmlspecialchars($license['product_name']) ?></span>
                        </div>
                        <div class="info-item">
                            <label>Dominio:</label>
                            <span><?= htmlspecialchars($license['machine_id']) ?></span>
                        </div>
                        <div class="info-item">
                            <label>Expira:</label>
                            <span><?= date('d/m/Y', strtotime($license['expiration_date'])) ?></span>
                        </div>
                        <div class="info-item">
                            <label>Días Restantes:</label>
                            <span class="days-count <?= $days_remaining < 0 ? 'expired' : ($days_remaining < 30 ? 'warning' : 'ok') ?>">
                                <?= $days_remaining < 0 ? 'Expirada' : $days_remaining . ' días' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <form method="POST" class="edit-form">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="form-section">
                        <h3>Extender Expiración</h3>
                        
                        <div class="form-group">
                            <label for="expiration_days">Extender por (días) *</label>
                            <input type="number" id="expiration_days" name="expiration_days" 
                                   min="1" max="3650" value="30" required>
                            <small>La nueva fecha de expiración será: <strong id="new-date">
                                <?php 
                                    $new_date = strtotime("+30 days");
                                    echo date('d/m/Y', $new_date);
                                ?>
                            </strong></small>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Configuración Adicional</h3>

                        <div class="form-group">
                            <label for="custom_url">URL del servidor personalizada (opcional):</label>
                            <input type="url" id="custom_url" name="custom_url" 
                                   value="<?= htmlspecialchars($metadata['license_server'] ?? '') ?>"
                                   placeholder="https://tuservidor.com/api">
                        </div>

                        <div class="form-group">
                            <label for="auto_renew">
                                <input type="checkbox" id="auto_renew" name="auto_renew" 
                                       value="1" <?= $license['auto_renew'] ? 'checked' : '' ?>>
                                Las renovaciones de heartbeat extienden el plazo de vencimiento
                            </label>
                            <small>Si está desactivado, los heartbeats solo validarán sin renovar la licencia</small>
                        </div>

                        <div class="form-group">
                            <label for="features">Características (formato: clave=valor, separadas por coma):</label>
                            <textarea id="features" name="features" rows="3" 
                                   placeholder="Ejemplo: premium=true, api=true, max_users=10, modules=email;ftp"><?php 
                                   if (isset($metadata['features']) && is_array($metadata['features'])) {
                                       $pairs = [];
                                       foreach ($metadata['features'] as $key => $value) {
                                           if (is_bool($value)) {
                                               $value = $value ? 'true' : 'false';
                                           } elseif (is_null($value)) {
                                               $value = 'null';
                                           }
                                           $pairs[] = $key . '=' . $value;
                                       }
                                       echo htmlspecialchars(implode(', ', $pairs));
                                   }
                            ?></textarea>
                            <small>Ejemplo: <code>premium=true, api=false, max_users=50, plan=pro</code></small>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Actualizar Licencia</button>
                        <a href="view_license.php?id=<?= $license_id ?>" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('expiration_days').addEventListener('change', function() {
            const days = parseInt(this.value) || 0;
            const date = new Date();
            date.setDate(date.getDate() + days);
            
            const options = { year: 'numeric', month: '2-digit', day: '2-digit' };
            const formatted = date.toLocaleDateString('es-ES', options);
            document.getElementById('new-date').textContent = formatted;
        });
    </script>

    <style>
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            max-width: 700px;
        }

        .info-box {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #007bff;
        }

        .info-box h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: 16px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-item label {
            font-weight: 600;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .info-item span,
        .info-item code {
            color: #333;
            font-size: 14px;
        }

        .info-item code {
            font-family: monospace;
            background: #f0f0f0;
            padding: 4px 8px;
            border-radius: 3px;
        }

        .days-count {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
        }

        .days-count.ok {
            background: #d4edda;
            color: #155724;
        }

        .days-count.warning {
            background: #fff3cd;
            color: #856404;
        }

        .days-count.expired {
            background: #f8d7da;
            color: #721c24;
        }

        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .form-section:last-of-type {
            margin-bottom: 20px;
            border-bottom: none;
        }

        .form-section h3 {
            font-size: 15px;
            color: #2c3e50;
            margin-bottom: 15px;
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

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }

        .form-group small {
            display: block;
            margin-top: 6px;
            color: #666;
            font-size: 12px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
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
    </style>
</body>
</html>
