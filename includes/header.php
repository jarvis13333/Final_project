<?php
/**
 * Global header / top bar
 * Expects: $pageTitle, $pageSubtitle (optional)
 */
$user = currentUser();
$notifications = getNotificationSummary();
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/public/assets/css/app.css" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body<?= !empty($bodyClass) ? ' class="' . e($bodyClass) . '"' : '' ?>>
<div class="app-wrapper">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="main-area">
        <header class="top-header">
            <div class="header-left">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="header-title-block">
                    <h1 class="page-heading"><?= e($pageTitle) ?></h1>
                    <?php if ($pageSubtitle): ?>
                        <p class="page-subheading"><?= e($pageSubtitle) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="header-right">
                <div class="header-search">
                    <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#globalSearchModal" title="Search" aria-label="Search">
                        <i class="fas fa-search"></i>
                    </button>
                </div>

                <div class="dropdown notification-dropdown">
                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications" aria-label="Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($notifications['total'] > 0): ?>
                            <span class="notif-badge"><?= $notifications['total'] > 9 ? '9+' : $notifications['total'] ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notif-menu">
                        <div class="notif-header">
                            <strong>Notifications</strong>
                            <span class="text-muted small"><?= $notifications['total'] ?> alerts</span>
                        </div>
                        <div class="notif-body">
                            <?php if (empty($notifications['items'])): ?>
                                <div class="notif-empty">
                                    <i class="fas fa-check-circle"></i>
                                    <p>All clear — no alerts</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notifications['items'] as $n): ?>
                                    <a href="<?= e($n['url']) ?>" class="notif-item">
                                        <span class="notif-icon text-<?= e($n['color']) ?>">
                                            <i class="fas <?= e($n['icon']) ?>"></i>
                                        </span>
                                        <span class="notif-content">
                                            <strong><?= e($n['title']) ?></strong>
                                            <small><?= e($n['text']) ?></small>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($notifications['total'] > 0): ?>
                            <div class="notif-footer">
                                <a href="<?= e(roleBase()) ?>/freshness/index.php">View All Alerts</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dropdown user-dropdown">
                    <button class="user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="User menu">
                        <span class="user-avatar"><?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?></span>
                        <span class="user-name d-none d-md-inline"><?= e($user['name'] ?? 'User') ?></span>
                        <i class="fas fa-chevron-down d-none d-md-inline"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text text-muted small"><?= e(ucfirst($user['role'] ?? '')) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if (isAdmin()): ?>
                            <li><a class="dropdown-item" href="<?= e(APP_URL) ?>/admin/settings/index.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item text-danger" href="<?= e(APP_URL) ?>/public/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="main-content">
            <div class="content-inner">
