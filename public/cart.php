<?php
/**
 * Storefront shopping cart
 */
require_once __DIR__ . '/includes/storefront_boot.php';

$flashMsg = null;
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $flashMsg = t('Invalid security token.');
        $flashType = 'danger';
    } else {
        $action = $_POST['action'] ?? 'update';
        if ($action === 'clear') {
            cartClear();
            $flashMsg = t('Cart cleared.');
        } else {
            $flowerId = (int) ($_POST['flower_id'] ?? 0);
            $qty = (int) ($_POST['quantity'] ?? 0);
            $result = cartUpdate($flowerId, $qty);
            if (!$result['success']) {
                $flashMsg = t($result['message'], $result['message']);
                $flashType = 'danger';
            } else {
                $flashMsg = t('Cart updated.');
            }
        }
    }
}

$detail = cartDetailedItems();
?>
<!DOCTYPE html>
<html lang="<?= e(currentLocale() === 'zh' ? 'zh-Hans' : currentLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(t('Cart')) ?> — <?= e($shopName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body class="storefront-page">
<div class="storefront-shell">
    <header class="storefront-header">
        <div>
            <h1 class="storefront-title"><?= e(t('Cart')) ?></h1>
            <p class="storefront-tagline text-muted mb-0"><?= e($shopName) ?></p>
        </div>
        <div class="storefront-header-actions">
            <a href="<?= e(APP_URL) ?>/public/storefront.php" class="btn btn-ghost"><?= e(t('Continue Shopping')) ?></a>
            <a href="<?= e(APP_URL) ?>/public/order_track.php" class="btn btn-ghost"><?= e(t('Track Order')) ?></a>
        </div>
    </header>

    <?php if ($flashMsg): ?>
        <div class="alert alert-<?= e($flashType) ?>"><?= e($flashMsg) ?></div>
    <?php endif; ?>
    <?php foreach ($detail['errors'] as $err): ?>
        <div class="alert alert-warning"><?= e(t($err, $err)) ?></div>
    <?php endforeach; ?>

    <?php if (empty($detail['items'])): ?>
        <div class="card-panel">
            <p class="mb-3 text-muted"><?= e(t('Your cart is empty.')) ?></p>
            <a href="<?= e(APP_URL) ?>/public/storefront.php" class="btn btn-primary"><?= e(t('Browse flowers')) ?></a>
        </div>
    <?php else: ?>
        <div class="card-panel">
            <div class="table-responsive">
                <table class="table-app">
                    <thead>
                        <tr>
                            <th><?= e(t('Flower')) ?></th>
                            <th><?= e(t('Price')) ?></th>
                            <th><?= e(t('Qty')) ?></th>
                            <th><?= e(t('Subtotal')) ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($detail['items'] as $item):
                        $f = $item['flower'];
                        $showExpiring = $highlightExpiring && !empty($item['breakdown']['has_expiring']);
                    ?>
                        <tr>
                            <td>
                                <div class="flower-cell">
                                    <img src="<?= e(flowerImageUrl($f['image'])) ?>" class="flower-thumb" alt="">
                                    <div>
                                        <span class="name d-block"><?= e(localizedRowValue($f, 'flower_name')) ?></span>
                                        <?php if ($showExpiring): ?>
                                            <span class="badge badge-warning badge-compact"><?= e(t('Expiring Soon')) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= formatMoney($item['unit_price'], $currency) ?></td>
                            <td style="min-width:140px">
                                <form method="post" class="d-flex gap-1 align-items-center">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="flower_id" value="<?= (int) $item['flower_id'] ?>">
                                    <input type="number" name="quantity" class="form-control form-control-sm" min="0" max="<?= (int) $item['available'] ?>" value="<?= (int) $item['quantity'] ?>">
                                    <button type="submit" class="btn btn-ghost btn-sm"><?= e(t('Update')) ?></button>
                                </form>
                            </td>
                            <td class="fw-semibold"><?= formatMoney($item['subtotal'], $currency) ?></td>
                            <td>
                                <form method="post">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="flower_id" value="<?= (int) $item['flower_id'] ?>">
                                    <input type="hidden" name="quantity" value="0">
                                    <button type="submit" class="btn-icon" title="<?= e(t('Remove')) ?>"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-ghost"><?= e(t('Clear Cart')) ?></button>
                </form>
                <div class="text-end">
                    <div class="fs-5 fw-semibold mb-2"><?= e(t('Total')) ?>: <?= formatMoney($detail['total'], $currency) ?></div>
                    <a href="<?= e(APP_URL) ?>/public/checkout.php" class="btn btn-primary"><?= e(t('Checkout')) ?></a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
