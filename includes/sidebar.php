<?php
/**
 * Sidebar navigation
 */
$currentPath = $_SERVER['PHP_SELF'] ?? '';
$base = roleBase();
$admin = isAdmin();

if (!function_exists('navActive')) {
    function navActive(string $needle): string
    {
        global $currentPath;
        return str_contains($currentPath, $needle) ? ' active' : '';
    }
}
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🌿</div>
        <div class="brand-text">
            <span class="brand-name">FLOWER STOCK</span>
            <span class="brand-tag">Freshness Tracking</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-label">Main</span>
            <a href="<?= e($base) ?>/dashboard.php" class="nav-link<?= navActive('/dashboard.php') ?>">
                <i class="fas fa-th-large"></i><span>Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Inventory</span>
            <?php if ($admin): ?>
            <a href="<?= e(APP_URL) ?>/admin/flowers/index.php" class="nav-link<?= navActive('/flowers/') ?>">
                <i class="fas fa-spa"></i><span>Flowers</span>
            </a>
            <?php else: ?>
            <a href="<?= e(APP_URL) ?>/staff/inventory/index.php" class="nav-link<?= navActive('/inventory/') ?>">
                <i class="fas fa-spa"></i><span>Flowers</span>
            </a>
            <?php endif; ?>
            <a href="<?= e($base) ?>/inventory/index.php" class="nav-link<?= navActive('/inventory/') ?>">
                <i class="fas fa-boxes-stacked"></i><span>Inventory</span>
            </a>
            <a href="<?= e($base) ?>/batches/index.php" class="nav-link<?= navActive('/batches/') ?>">
                <i class="fas fa-layer-group"></i><span>Batches</span>
            </a>
            <a href="<?= e($base) ?>/freshness/index.php" class="nav-link<?= navActive('/freshness/') ?>">
                <i class="fas fa-leaf"></i><span>Freshness</span>
            </a>
            <a href="<?= e($base) ?>/wastage/index.php" class="nav-link<?= navActive('/wastage/') ?>">
                <i class="fas fa-trash-alt"></i><span>Wastage</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Management</span>
            <?php if ($admin): ?>
            <a href="<?= e(APP_URL) ?>/admin/suppliers/index.php" class="nav-link<?= navActive('/suppliers/') ?>">
                <i class="fas fa-truck"></i><span>Suppliers</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/reorder/index.php" class="nav-link<?= navActive('/reorder/') ?>">
                <i class="fas fa-lightbulb"></i><span>Smart Reorder</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/purchase_orders/index.php" class="nav-link<?= navActive('/purchase_orders/') ?>">
                <i class="fas fa-file-invoice"></i><span>Purchase Orders</span>
            </a>
            <?php else: ?>
            <a href="<?= e(APP_URL) ?>/staff/suppliers/index.php" class="nav-link<?= navActive('/suppliers/') ?>">
                <i class="fas fa-truck"></i><span>Suppliers</span>
            </a>
            <?php endif; ?>
        </div>

        <?php if ($admin): ?>
        <div class="nav-section">
            <span class="nav-section-label">Analytics</span>
            <a href="<?= e(APP_URL) ?>/admin/analytics/index.php" class="nav-link<?= navActive('/analytics/') ?>">
                <i class="fas fa-chart-line"></i><span>Analytics</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/reports/index.php" class="nav-link<?= navActive('/reports/') ?>">
                <i class="fas fa-file-alt"></i><span>Reports</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">System</span>
            <a href="<?= e(APP_URL) ?>/admin/settings/index.php" class="nav-link<?= navActive('/settings/') ?>">
                <i class="fas fa-cog"></i><span>Settings</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/users/index.php" class="nav-link<?= navActive('/users/') ?>">
                <i class="fas fa-users"></i><span>Users</span>
            </a>
            <a href="<?= e(APP_URL) ?>/public/logout.php" class="nav-link nav-logout">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </a>
        </div>
        <?php else: ?>
        <div class="nav-section">
            <span class="nav-section-label">System</span>
            <a href="<?= e(APP_URL) ?>/public/logout.php" class="nav-link nav-logout">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Mobile bottom nav -->
<nav class="mobile-bottom-nav d-md-none">
    <a href="<?= e($base) ?>/dashboard.php" class="mob-nav-item<?= navActive('/dashboard.php') ?>">
        <i class="fas fa-home"></i><span>Home</span>
    </a>
    <a href="<?= e($base) ?>/inventory/index.php" class="mob-nav-item<?= navActive('/inventory/') ?>">
        <i class="fas fa-boxes-stacked"></i><span>Stock</span>
    </a>
    <a href="<?= e($base) ?>/freshness/index.php" class="mob-nav-item<?= navActive('/freshness/') ?>">
        <i class="fas fa-leaf"></i><span>Freshness</span>
    </a>
    <a href="#" class="mob-nav-item" id="mobileMoreBtn">
        <i class="fas fa-ellipsis-h"></i><span>More</span>
    </a>
</nav>
