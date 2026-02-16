<?php
// admin/navbar.php - Barra de navegación reutilizable
// Determinar la página actual para marcar como activa
$current_page = basename($_SERVER['PHP_SELF']);
$is_active_dashboard = in_array($current_page, ['index.php', 'view_license.php', 'license_form.php', 'download_license.php']);
$is_active_licenses = in_array($current_page, ['licenses.php']);
$is_active_clients = in_array($current_page, ['clients.php', 'client_form.php']);
$is_active_products = in_array($current_page, ['products.php', 'product_form.php']);
?>

<!-- Navegación Principal -->
<div class="navbar">
    <nav class="nav-menu">
        <a href="index.php" class="nav-link <?= $is_active_dashboard ? 'active' : '' ?>">📊 Dashboard</a>
        <a href="licenses.php" class="nav-link <?= $is_active_licenses ? 'active' : '' ?>">📜 Licencias</a>
        <a href="clients.php" class="nav-link <?= $is_active_clients ? 'active' : '' ?>">👥 Clientes</a>
        <a href="products.php" class="nav-link <?= $is_active_products ? 'active' : '' ?>">📦 Productos</a>
    </nav>
</div>
