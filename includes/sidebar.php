<?php
/**
 * Sidebar navigation — Art Nouveau botanical visual, same links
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
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-brand">
        <div class="brand-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M24 40c0-10 6-16 14-20-4 10-4 16-4 20H24z" fill="#2d5016" opacity="0.85"/>
                <path d="M24 40c0-10-6-16-14-20 4 10 4 16 4 20h10z" fill="#2d5016" opacity="0.7"/>
                <path d="M24 38c2-12 10-18 16-20-8 2-14 8-16 20z" fill="#c9a227" opacity="0.75"/>
                <path d="M24 38c-2-12-10-18-16-20 8 2 14 8 16 20z" fill="#c9a227" opacity="0.55"/>
                <circle cx="24" cy="22" r="4.5" fill="#8b6db5" opacity="0.55"/>
                <circle cx="24" cy="22" r="2.2" fill="#f5f0e1"/>
                <path d="M24 26v14" stroke="#2d5016" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M24 34c-4 1-7 0-9-2 3 0 6-1 9 2z" fill="#2d5016" opacity="0.45"/>
                <path d="M24 32c4 1 7 0 9-2-3 0-6-1-9 2z" fill="#2d5016" opacity="0.35"/>
            </svg>
        </div>
        <div class="brand-text">
            <span class="brand-name">Flower Stock</span>
            <span class="brand-tag">Freshness Tracking</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-label">Main</span>
            <a href="<?= e($base) ?>/dashboard.php" class="nav-link<?= navActive('/dashboard.php') ?>">
                <i class="fas fa-th-large" aria-hidden="true"></i><span>Dashboard</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Inventory</span>
            <?php if ($admin): ?>
            <a href="<?= e(APP_URL) ?>/admin/flowers/index.php" class="nav-link<?= navActive('/flowers/') ?>">
                <i class="fas fa-spa" aria-hidden="true"></i><span>Flowers</span>
            </a>
            <?php else: ?>
            <a href="<?= e(APP_URL) ?>/staff/inventory/index.php" class="nav-link<?= navActive('/inventory/') ?>">
                <i class="fas fa-spa" aria-hidden="true"></i><span>Flowers</span>
            </a>
            <?php endif; ?>
            <a href="<?= e($base) ?>/inventory/index.php" class="nav-link<?= navActive('/inventory/') ?>">
                <i class="fas fa-boxes-stacked" aria-hidden="true"></i><span>Inventory</span>
            </a>
            <a href="<?= e($base) ?>/batches/index.php" class="nav-link<?= navActive('/batches/') ?>">
                <i class="fas fa-layer-group" aria-hidden="true"></i><span>Batches</span>
            </a>
            <a href="<?= e($base) ?>/freshness/index.php" class="nav-link<?= navActive('/freshness/') ?>">
                <i class="fas fa-leaf" aria-hidden="true"></i><span>Freshness</span>
            </a>
            <a href="<?= e($base) ?>/wastage/index.php" class="nav-link<?= navActive('/wastage/') ?>">
                <i class="fas fa-trash-alt" aria-hidden="true"></i><span>Wastage</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">Management</span>
            <?php if ($admin): ?>
            <a href="<?= e(APP_URL) ?>/admin/suppliers/index.php" class="nav-link<?= navActive('/suppliers/') ?>">
                <i class="fas fa-truck" aria-hidden="true"></i><span>Suppliers</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/reorder/index.php" class="nav-link<?= navActive('/reorder/') ?>">
                <i class="fas fa-lightbulb" aria-hidden="true"></i><span>Smart Reorder</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/purchase_orders/index.php" class="nav-link<?= navActive('/purchase_orders/') ?>">
                <i class="fas fa-file-invoice" aria-hidden="true"></i><span>Purchase Orders</span>
            </a>
            <?php else: ?>
            <a href="<?= e(APP_URL) ?>/staff/suppliers/index.php" class="nav-link<?= navActive('/suppliers/') ?>">
                <i class="fas fa-truck" aria-hidden="true"></i><span>Suppliers</span>
            </a>
            <?php endif; ?>
        </div>

        <?php if ($admin): ?>
        <div class="nav-section">
            <span class="nav-section-label">Analytics</span>
            <a href="<?= e(APP_URL) ?>/admin/analytics/index.php" class="nav-link<?= navActive('/analytics/') ?>">
                <i class="fas fa-chart-line" aria-hidden="true"></i><span>Analytics</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/reports/index.php" class="nav-link<?= navActive('/reports/') ?>">
                <i class="fas fa-file-alt" aria-hidden="true"></i><span>Reports</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label">System</span>
            <a href="<?= e(APP_URL) ?>/admin/settings/index.php" class="nav-link<?= navActive('/settings/') ?>">
                <i class="fas fa-cog" aria-hidden="true"></i><span>Settings</span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/users/index.php" class="nav-link<?= navActive('/users/') ?>">
                <i class="fas fa-users" aria-hidden="true"></i><span>Users</span>
            </a>
            <a href="<?= e(APP_URL) ?>/public/logout.php" class="nav-link nav-logout">
                <i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>Logout</span>
            </a>
        </div>
        <?php else: ?>
        <div class="nav-section">
            <span class="nav-section-label">System</span>
            <a href="<?= e(APP_URL) ?>/public/logout.php" class="nav-link nav-logout">
                <i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>Logout</span>
            </a>
        </div>
        <?php endif; ?>
    </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<nav class="mobile-bottom-nav d-md-none" aria-label="Mobile navigation">
    <a href="<?= e($base) ?>/dashboard.php" class="mob-nav-item<?= navActive('/dashboard.php') ?>">
        <i class="fas fa-home" aria-hidden="true"></i><span>Home</span>
    </a>
    <a href="<?= e($base) ?>/inventory/index.php" class="mob-nav-item<?= navActive('/inventory/') ?>">
        <i class="fas fa-boxes-stacked" aria-hidden="true"></i><span>Stock</span>
    </a>
    <a href="<?= e($base) ?>/freshness/index.php" class="mob-nav-item<?= navActive('/freshness/') ?>">
        <i class="fas fa-leaf" aria-hidden="true"></i><span>Freshness</span>
    </a>
    <a href="#" class="mob-nav-item" id="mobileMoreBtn">
        <i class="fas fa-ellipsis-h" aria-hidden="true"></i><span>More</span>
    </a>
</nav>
