<?php
// admin/licenses.php - Lista completa de licencias con filtros
require_once '../includes/Auth.php';

$auth = new Auth();
if (!$auth->checkSession()) {
    header('Location: login.php');
    exit;
}

require_once '../includes/config.php';

$db = getDB();
$csrf_token = generateCSRFToken();

// Parámetros de paginación y filtros
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = intval($_GET['per_page'] ?? 20);
$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$auto_renew = isset($_GET['auto_renew']) ? intval($_GET['auto_renew']) : -1;
$client_filter = intval($_GET['client'] ?? 0);
$product_filter = intval($_GET['product'] ?? 0);

// Construir query base
$where_parts = [];
$params = [];
$param_types = '';

// Búsqueda
if (!empty($search)) {
    $where_parts[] = "(l.license_key LIKE CONCAT('%', ?, '%') OR l.machine_id LIKE CONCAT('%', ?, '%'))";
    $params[] = $search;
    $params[] = $search;
    $param_types .= 'ss';
}

// Estado
if ($status === 'active') {
    $where_parts[] = "l.is_active = 1 AND l.is_revoked = 0";
} elseif ($status === 'revoked') {
    $where_parts[] = "l.is_revoked = 1";
} elseif ($status === 'inactive') {
    $where_parts[] = "l.is_active = 0";
} elseif ($status === 'expired') {
    $where_parts[] = "l.expiration_date < CURDATE()";
}

// Auto-renew
if ($auto_renew !== -1) {
    $where_parts[] = "l.auto_renew = ?";
    $params[] = $auto_renew;
    $param_types .= 'i';
}

// Cliente
if ($client_filter > 0) {
    $where_parts[] = "l.client_id = ?";
    $params[] = $client_filter;
    $param_types .= 'i';
}

// Producto
if ($product_filter > 0) {
    $where_parts[] = "l.product_id = ?";
    $params[] = $product_filter;
    $param_types .= 'i';
}

$where_clause = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// Contar total
$count_query = "SELECT COUNT(*) as total FROM licenses l $where_clause";
$count_stmt = $db->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$count_result = getStmtAsRowArray($count_stmt);
$total_records = $count_result['total'] ?? 0;
$total_pages = ceil($total_records / $per_page);
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

// Obtener licencias
$query = "
    SELECT l.id, l.license_key, l.machine_id, l.expiration_date, l.last_heartbeat, 
           l.is_active, l.is_revoked, l.auto_renew, l.created_at,
           c.name as client_name, p.name as product_name
    FROM licenses l
    JOIN clients c ON l.client_id = c.id
    JOIN products p ON l.product_id = p.id
    $where_clause
    ORDER BY l.id DESC
    LIMIT ? OFFSET ?
";

$licenses_stmt = $db->prepare($query);
$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

if (!empty($params)) {
    $licenses_stmt->bind_param($param_types, ...$params);
}
$licenses_stmt->execute();
$licenses = getStmtAsArrays($licenses_stmt);

// Obtener clientes para filtro
$clients = [];
$result = $db->query("SELECT id, name FROM clients WHERE is_active = 1 ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $clients[] = $row;
}

// Obtener productos para filtro
$products = [];
$result = $db->query("SELECT id, name FROM products WHERE is_active = 1 ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Licencias - Sistema de Licencias</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .filters-panel {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .filter-group input,
        .filter-group select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
        }

        .pagination a:hover {
            background: #f0f0f0;
        }

        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .pagination .disabled {
            color: #ccc;
            cursor: not-allowed;
        }

        .record-count {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .status-active { color: #28a745; font-weight: 600; }
        .status-revoked { color: #dc3545; font-weight: 600; }
        .status-inactive { color: #ffc107; font-weight: 600; }
        .status-expired { color: #6c757d; font-weight: 600; }

        .auto-renew-true { background: #d4edda; padding: 4px 8px; border-radius: 3px; color: #155724; font-size: 12px; }
        .auto-renew-false { background: #f8d7da; padding: 4px 8px; border-radius: 3px; color: #721c24; font-size: 12px; }

        .heartbeat-ok { color: #28a745; }
        .heartbeat-warning { color: #ffc107; }
        .heartbeat-never { color: #6c757d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Licencias</h1>
            <div class="user-info">
                <a href="change_password.php" class="btn btn-small">Cambiar Contraseña</a>
                <a href="logout.php" class="btn btn-small btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <!-- Navegación Principal -->
        <?php include 'navbar.php'; ?>

        <div class="content">
            <!-- Filtros -->
            <div class="filters-panel">
                <h3>Filtros</h3>
                <form method="GET" class="filters-form">
                    <div class="filters-row">
                        <div class="filter-group">
                            <label for="search">Buscar (Licencia/Dominio):</label>
                            <input type="text" id="search" name="search" 
                                   value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Buscar...">
                        </div>

                        <div class="filter-group">
                            <label for="status">Estado:</label>
                            <select id="status" name="status">
                                <option value="">Todos</option>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Activas</option>
                                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expiradas</option>
                                <option value="revoked" <?= $status === 'revoked' ? 'selected' : '' ?>>Revocadas</option>
                                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactivas</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="auto_renew">Auto-Renovación:</label>
                            <select id="auto_renew" name="auto_renew">
                                <option value="-1">Todas</option>
                                <option value="1" <?= $auto_renew === 1 ? 'selected' : '' ?>>Activada</option>
                                <option value="0" <?= $auto_renew === 0 ? 'selected' : '' ?>>Desactivada</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="client">Cliente:</label>
                            <select id="client" name="client">
                                <option value="0">Todos</option>
                                <?php foreach ($clients as $client): ?>
                                    <option value="<?= $client['id'] ?>" <?= $client_filter === $client['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($client['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="product">Producto:</label>
                            <select id="product" name="product">
                                <option value="0">Todos</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= $product['id'] ?>" <?= $product_filter === $product['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($product['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="per_page">Por página:</label>
                            <select id="per_page" name="per_page">
                                <option value="10" <?= $per_page === 10 ? 'selected' : '' ?>>10</option>
                                <option value="20" <?= $per_page === 20 ? 'selected' : '' ?>>20</option>
                                <option value="50" <?= $per_page === 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= $per_page === 100 ? 'selected' : '' ?>>100</option>
                            </select>
                        </div>
                    </div>

                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
                        <a href="licenses.php" class="btn btn-secondary">🔄 Limpiar Filtros</a>
                    </div>
                </form>
            </div>

            <!-- Resultados -->
            <div class="record-count">
                Mostrando <strong><?= count($licenses) > 0 ? ($offset + 1) : 0 ?></strong> a 
                <strong><?= min($offset + $per_page, $total_records) ?></strong> de 
                <strong><?= $total_records ?></strong> licencias
            </div>

            <!-- Tabla de Licencias -->
            <div class="table-responsive" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <?php if (empty($licenses)): ?>
                    <p class="text-center">No se encontraron licencias con los filtros aplicados</p>
                <?php else: ?>
                    <table class="licenses-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f9f9f9; border-bottom: 2px solid #ddd;">
                                <th style="padding: 10px; text-align: left;">Licencia</th>
                                <th style="padding: 10px; text-align: left;">Cliente</th>
                                <th style="padding: 10px; text-align: left;">Producto</th>
                                <th style="padding: 10px; text-align: left;">Dominio</th>
                                <th style="padding: 10px; text-align: left;">Expira</th>
                                <th style="padding: 10px; text-align: center;">Auto-Renew</th>
                                <th style="padding: 10px; text-align: left;">Último HB</th>
                                <th style="padding: 10px; text-align: center;">Estado</th>
                                <th style="padding: 10px; text-align: center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($licenses as $license): ?>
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
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 10px;"><code style="background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-size: 12px;"><?= htmlspecialchars(substr($license['license_key'], 0, 16)) ?>...</code></td>
                                    <td style="padding: 10px;"><?= htmlspecialchars($license['client_name']) ?></td>
                                    <td style="padding: 10px;"><?= htmlspecialchars($license['product_name']) ?></td>
                                    <td style="padding: 10px;"><?= htmlspecialchars($license['machine_id']) ?></td>
                                    <td style="padding: 10px;"><?= date('d/m/Y', strtotime($license['expiration_date'])) ?></td>
                                    <td style="padding: 10px; text-align: center;">
                                        <span class="<?= $license['auto_renew'] ? 'auto-renew-true' : 'auto-renew-false' ?>">
                                            <?= $license['auto_renew'] ? '✓ Sí' : '✗ No' ?>
                                        </span>
                                    </td>
                                    <td style="padding: 10px;" class="<?= $heartbeat_class ?>">
                                        <?= $license['last_heartbeat'] ? date('d/m/Y', strtotime($license['last_heartbeat'])) : 'Nunca' ?>
                                    </td>
                                    <td style="padding: 10px; text-align: center;">
                                        <span class="<?= $status_class ?>">
                                            <?= $status_text ?>
                                        </span>
                                    </td>
                                    <td style="padding: 10px; text-align: center;">
                                        <a href="view_license.php?id=<?= $license['id'] ?>" class="btn-small" title="Ver">👁️</a>
                                        <!-- <a href="license_form.php?id=<?= $license['id'] ?>" class="btn-small" title="Editar">✏️</a> -->
                                        <?php if (defined('JWE_SECRET_KEY_ONLY') && JWE_SECRET_KEY_ONLY === true): ?>
                                            <a href="download_license.php?id=<?= $license['id'] ?>&format=jwe" class="btn-small" title="Descargar JWE" download>⬇️</a>
                                        <?php else: ?>
                                            <a href="download_license.php?id=<?= $license['id'] ?>&format=json" class="btn-small" title="Descargar JSON" download>⬇️</a>
                                            <a href="download_license.php?id=<?= $license['id'] ?>&format=jwe" class="btn-small" title="Descargar JWE" download>🔒</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Paginación -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=1&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&auto_renew=<?= $auto_renew ?>&client=<?= $client_filter ?>&product=<?= $product_filter ?>&per_page=<?= $per_page ?>">« Primera</a>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&auto_renew=<?= $auto_renew ?>&client=<?= $client_filter ?>&product=<?= $product_filter ?>&per_page=<?= $per_page ?>">‹ Anterior</a>
                    <?php else: ?>
                        <span class="disabled">« Primera</span>
                        <span class="disabled">‹ Anterior</span>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    if ($start > 1) {
                        echo '<span>...</span>';
                    }
                    
                    for ($p = $start; $p <= $end; $p++):
                        if ($p === $page):
                            echo '<span class="active">' . $p . '</span>';
                        else:
                            echo '<a href="?page=' . $p . '&search=' . urlencode($search) . '&status=' . urlencode($status) . '&auto_renew=' . $auto_renew . '&client=' . $client_filter . '&product=' . $product_filter . '&per_page=' . $per_page . '">' . $p . '</a>';
                        endif;
                    endfor;
                    
                    if ($end < $total_pages) {
                        echo '<span>...</span>';
                    }
                    ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&auto_renew=<?= $auto_renew ?>&client=<?= $client_filter ?>&product=<?= $product_filter ?>&per_page=<?= $per_page ?>">Siguiente ›</a>
                        <a href="?page=<?= $total_pages ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&auto_renew=<?= $auto_renew ?>&client=<?= $client_filter ?>&product=<?= $product_filter ?>&per_page=<?= $per_page ?>">Última »</a>
                    <?php else: ?>
                        <span class="disabled">Siguiente ›</span>
                        <span class="disabled">Última »</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
