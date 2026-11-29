<?php
/**
 * Sidebar navigation — consolidated workflow groups
 */
$currentPath = $_SERVER['PHP_SELF'] ?? '';
$base = roleBase();
$admin = isAdmin();
$queryTab = $_GET['tab'] ?? '';

if (!function_exists('navActive')) {
    function navActive(string $needle): string
    {
        global $currentPath;
        return str_contains($currentPath, $needle) ? ' active' : '';
    }
}

if (!function_exists('navActiveAny')) {
    function navActiveAny(array $needles): string
    {
        global $currentPath;
        foreach ($needles as $needle) {
            if (str_contains($currentPath, $needle)) {
                return ' active';
            }
        }
        return '';
    }
}

$stockActive = navActiveAny(['/stock/', '/inventory/', '/batches/']);
$procurementActive = navActiveAny(['/procurement/', '/reorder/', '/purchase_orders/', '/suppliers/']);
$insightsActive = navActiveAny(['/insights/', '/analytics/', '/reports/']);
$catalogActive = navActiveAny(['/flowers/', '/categories/']);
$ordersActive = navActiveAny(['/orders/']);
$settingsActive = navActiveAny(['/settings/', '/users/']);
?>
<aside class="sidebar" id="sidebar" aria-label="<?= e(t('Main navigation', 'Main navigation')) ?>">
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
            <span class="brand-tag"><?= e(t('Freshness Tracking')) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-label"><?= e(t('Main')) ?></span>
            <a href="<?= e($base) ?>/dashboard.php" class="nav-link<?= navActive('/dashboard.php') ?>">
                <i class="fas fa-th-large" aria-hidden="true"></i><span><?= e(t('Dashboard')) ?></span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label"><?= e(t('Catalog & Inventory')) ?></span>
            <?php if ($admin): ?>
            <a href="<?= e(APP_URL) ?>/admin/flowers/index.php" class="nav-link<?= $catalogActive ?>">
                <i class="fas fa-spa" aria-hidden="true"></i><span><?= e(t('Flowers & Categories')) ?></span>
            </a>
            <?php endif; ?>
            <a href="<?= e($base) ?>/stock/index.php" class="nav-link<?= $stockActive ?>">
                <i class="fas fa-boxes-stacked" aria-hidden="true"></i><span><?= e(t('Stock & Batches')) ?></span>
            </a>
            <a href="<?= e($base) ?>/wastage/index.php" class="nav-link<?= navActive('/wastage/') ?>">
                <i class="fas fa-trash-alt" aria-hidden="true"></i><span><?= e(t('Wastage')) ?></span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-label"><?= e(t('Orders & Delivery')) ?></span>
            <a href="<?= e($base) ?>/orders/index.php" class="nav-link<?= $ordersActive ?>">
                <i class="fas fa-truck" aria-hidden="true"></i><span><?= e(t('Orders & Delivery')) ?></span>
            </a>
        </div>

        <?php if ($admin): ?>
        <div class="nav-section">
            <span class="nav-section-label"><?= e(t('Procurement & Insights')) ?></span>
            <a href="<?= e(APP_URL) ?>/admin/procurement/index.php" class="nav-link<?= $procurementActive ?>">
                <i class="fas fa-file-invoice" aria-hidden="true"></i><span><?= e(t('Procurement')) ?></span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/insights/index.php" class="nav-link<?= $insightsActive ?>">
                <i class="fas fa-chart-line" aria-hidden="true"></i><span><?= e(t('Analytics & Reports')) ?></span>
            </a>
            <a href="<?= e(APP_URL) ?>/admin/settings/index.php" class="nav-link<?= $settingsActive ?>">
                <i class="fas fa-cog" aria-hidden="true"></i><span><?= e(t('Settings & Users')) ?></span>
            </a>
        </div>
        <?php else: ?>
        <div class="nav-section">
            <span class="nav-section-label"><?= e(t('Procurement & Insights')) ?></span>
            <a href="<?= e(APP_URL) ?>/staff/suppliers/index.php" class="nav-link<?= navActive('/suppliers/') ?>">
                <i class="fas fa-truck" aria-hidden="true"></i><span><?= e(t('Suppliers')) ?></span>
            </a>
        </div>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= e(APP_URL) ?>/public/arch.php" class="btn btn-ghost sidebar-storefront-btn" target="_blank" rel="noopener">
            <i class="fas fa-store me-1" aria-hidden="true"></i><?= e(t('View Storefront')) ?>
        </a>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<nav class="mobile-bottom-nav d-md-none" aria-label="Mobile navigation">
    <a href="<?= e($base) ?>/dashboard.php" class="mob-nav-item<?= navActive('/dashboard.php') ?>">
        <i class="fas fa-home" aria-hidden="true"></i><span><?= e(t('Home')) ?></span>
    </a>
    <a href="<?= e($base) ?>/stock/index.php" class="mob-nav-item<?= $stockActive ?>">
        <i class="fas fa-boxes-stacked" aria-hidden="true"></i><span><?= e(t('Stock')) ?></span>
    </a>
    <a href="<?= e($base) ?>/orders/index.php" class="mob-nav-item<?= $ordersActive ?>">
        <i class="fas fa-truck" aria-hidden="true"></i><span><?= e(t('Orders')) ?></span>
    </a>
    <a href="#" class="mob-nav-item" id="mobileMoreBtn">
        <i class="fas fa-ellipsis-h" aria-hidden="true"></i><span><?= e(t('More')) ?></span>
    </a>
</nav>
