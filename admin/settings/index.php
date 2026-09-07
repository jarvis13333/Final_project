<?php
/**
 * Admin — System settings
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Settings';
$pageSubtitle = 'Shop information, freshness thresholds and preferences.';
$pdo = getDB();
$errors = [];
$tab = $_GET['tab'] ?? 'shop';
if (!in_array($tab, ['shop', 'freshness', 'preferences'], true)) {
    $tab = 'shop';
}

$settings = [
    'shop_name' => getSetting('shop_name', ''),
    'shop_address' => getSetting('shop_address', ''),
    'shop_phone' => getSetting('shop_phone', ''),
    'shop_email' => getSetting('shop_email', ''),
    'freshness_fresh_days' => getSetting('freshness_fresh_days', '3'),
    'freshness_expiring_days' => getSetting('freshness_expiring_days', '2'),
    'freshness_critical_days' => getSetting('freshness_critical_days', '1'),
    'currency' => getSetting('currency', 'RM'),
    'low_stock_notify' => getSetting('low_stock_notify', '1'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $section = $_POST['section'] ?? 'shop';

        if ($section === 'shop') {
            $settings['shop_name'] = trim($_POST['shop_name'] ?? '');
            $settings['shop_address'] = trim($_POST['shop_address'] ?? '');
            $settings['shop_phone'] = trim($_POST['shop_phone'] ?? '');
            $settings['shop_email'] = trim($_POST['shop_email'] ?? '');

            if ($settings['shop_name'] === '') {
                $errors[] = 'Shop name is required.';
            }
            if ($settings['shop_email'] !== '' && !filter_var($settings['shop_email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid shop email.';
            }

            if (empty($errors)) {
                setSetting('shop_name', $settings['shop_name']);
                setSetting('shop_address', $settings['shop_address']);
                setSetting('shop_phone', $settings['shop_phone']);
                setSetting('shop_email', $settings['shop_email']);
                flash('success', 'Shop information saved.');
                header('Location: ' . APP_URL . '/admin/settings/index.php?tab=shop');
                exit;
            }
            $tab = 'shop';
        } elseif ($section === 'freshness') {
            $settings['freshness_fresh_days'] = (string) max(0, (int) ($_POST['freshness_fresh_days'] ?? 3));
            $settings['freshness_expiring_days'] = (string) max(0, (int) ($_POST['freshness_expiring_days'] ?? 2));
            $settings['freshness_critical_days'] = (string) max(0, (int) ($_POST['freshness_critical_days'] ?? 1));

            $fresh = (int) $settings['freshness_fresh_days'];
            $expiring = (int) $settings['freshness_expiring_days'];
            $critical = (int) $settings['freshness_critical_days'];

            if ($critical > $expiring || $expiring > $fresh) {
                $errors[] = 'Thresholds should satisfy: critical ≤ expiring ≤ fresh (days remaining).';
            }

            if (empty($errors)) {
                setSetting('freshness_fresh_days', $settings['freshness_fresh_days']);
                setSetting('freshness_expiring_days', $settings['freshness_expiring_days']);
                setSetting('freshness_critical_days', $settings['freshness_critical_days']);
                flash('success', 'Freshness thresholds saved.');
                header('Location: ' . APP_URL . '/admin/settings/index.php?tab=freshness');
                exit;
            }
            $tab = 'freshness';
        } elseif ($section === 'preferences') {
            $settings['currency'] = trim($_POST['currency'] ?? 'RM') ?: 'RM';
            $settings['low_stock_notify'] = isset($_POST['low_stock_notify']) ? '1' : '0';

            if (strlen($settings['currency']) > 10) {
                $errors[] = 'Currency code is too long.';
            }

            if (empty($errors)) {
                setSetting('currency', $settings['currency']);
                setSetting('low_stock_notify', $settings['low_stock_notify']);
                flash('success', 'Preferences saved.');
                header('Location: ' . APP_URL . '/admin/settings/index.php?tab=preferences');
                exit;
            }
            $tab = 'preferences';
        }
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/users/index.php" class="btn btn-ghost"><i class="fas fa-users me-1"></i>User Management</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'shop' ? 'active' : '' ?>" href="?tab=shop">Shop Information</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'freshness' ? 'active' : '' ?>" href="?tab=freshness">Freshness Thresholds</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'preferences' ? 'active' : '' ?>" href="?tab=preferences">Preferences</a>
    </li>
</ul>

<?php if ($tab === 'shop'): ?>
<div class="card-panel">
    <h3 class="card-title">Shop Information</h3>
    <p class="card-subtitle">Displayed on reports and system branding.</p>
    <form method="post" class="mt-3">
        <?= csrfField() ?>
        <input type="hidden" name="section" value="shop">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="shop_name">Shop Name <span class="text-danger">*</span></label>
                <input type="text" name="shop_name" id="shop_name" class="form-control" required value="<?= e($settings['shop_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="shop_phone">Phone</label>
                <input type="text" name="shop_phone" id="shop_phone" class="form-control" value="<?= e($settings['shop_phone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="shop_email">Email</label>
                <input type="email" name="shop_email" id="shop_email" class="form-control" value="<?= e($settings['shop_email']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="shop_address">Address</label>
                <textarea name="shop_address" id="shop_address" class="form-control" rows="2"><?= e($settings['shop_address']) ?></textarea>
            </div>
            <div class="col-12 mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Shop Info</button>
            </div>
        </div>
    </form>
</div>

<?php elseif ($tab === 'freshness'): ?>
<div class="card-panel">
    <h3 class="card-title">Freshness Thresholds</h3>
    <p class="card-subtitle">Days remaining until expiry used to classify batch freshness.</p>
    <form method="post" class="mt-3">
        <?= csrfField() ?>
        <input type="hidden" name="section" value="freshness">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="freshness_fresh_days">Fresh (days remaining &gt;)</label>
                <input type="number" name="freshness_fresh_days" id="freshness_fresh_days" class="form-control" min="0" required value="<?= e($settings['freshness_fresh_days']) ?>">
                <div class="form-text">Batches with more than this many days left are Fresh.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="freshness_expiring_days">Expiring Soon (≤ days)</label>
                <input type="number" name="freshness_expiring_days" id="freshness_expiring_days" class="form-control" min="0" required value="<?= e($settings['freshness_expiring_days']) ?>">
                <div class="form-text">At or below this threshold → Expiring Soon.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="freshness_critical_days">Critical (≤ days)</label>
                <input type="number" name="freshness_critical_days" id="freshness_critical_days" class="form-control" min="0" required value="<?= e($settings['freshness_critical_days']) ?>">
                <div class="form-text">At or below this threshold → Critical.</div>
            </div>
            <div class="col-12 mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Thresholds</button>
            </div>
        </div>
    </form>
</div>

<?php else: ?>
<div class="card-panel">
    <h3 class="card-title">Preferences</h3>
    <p class="card-subtitle">Currency display and notification defaults.</p>
    <form method="post" class="mt-3">
        <?= csrfField() ?>
        <input type="hidden" name="section" value="preferences">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="currency">Currency Symbol / Code</label>
                <input type="text" name="currency" id="currency" class="form-control" maxlength="10" required value="<?= e($settings['currency']) ?>">
            </div>
            <div class="col-md-8 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input type="checkbox" name="low_stock_notify" id="low_stock_notify" class="form-check-input" value="1" <?= $settings['low_stock_notify'] === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="low_stock_notify">Enable low stock notifications</label>
                </div>
            </div>
            <div class="col-12 mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Preferences</button>
            </div>
        </div>
    </form>
</div>

<div class="card-panel section-gap mt-3">
    <h3 class="card-title">User Management</h3>
    <p class="card-subtitle mb-3">Add or edit staff and admin accounts.</p>
    <a href="<?= e(APP_URL) ?>/admin/users/index.php" class="btn btn-primary"><i class="fas fa-users me-1"></i>Manage Users</a>
</div>
<?php endif; ?>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
