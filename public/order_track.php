<?php
/**
 * Track customer order by order number + phone
 */
require_once __DIR__ . '/includes/storefront_boot.php';

$orderNumber = trim($_GET['order'] ?? $_POST['order'] ?? '');
$phone = trim($_GET['phone'] ?? $_POST['phone'] ?? '');
$placed = isset($_GET['placed']);
$order = null;
$items = [];
$error = null;

if ($orderNumber !== '' && $phone !== '') {
    $order = findCustomerOrderForTracking($orderNumber, $phone);
    if (!$order) {
        $error = t('Order not found. Check the order number and phone.');
    } else {
        $items = getCustomerOrderItems((int) $order['id']);
    }
}

$statusLabels = [
    'pending' => t('Pending confirmation'),
    'confirmed' => t('Confirmed'),
    'preparing' => t('Preparing'),
    'out_for_delivery' => t('Out for delivery'),
    'delivered' => t('Delivered'),
    'cancelled' => t('Cancelled'),
];
?>
<!DOCTYPE html>
<html lang="<?= e(currentLocale() === 'zh' ? 'zh-Hans' : currentLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(t('Track Order')) ?> — <?= e($shopName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body class="storefront-page">
<div class="storefront-shell">
    <header class="storefront-header">
        <div>
            <h1 class="storefront-title"><?= e(t('Track Order')) ?></h1>
            <p class="storefront-tagline text-muted mb-0"><?= e($shopName) ?></p>
        </div>
        <a href="<?= e(APP_URL) ?>/public/storefront.php" class="btn btn-ghost"><?= e(t('Storefront')) ?></a>
    </header>

    <?php if ($placed && $order): ?>
        <div class="alert alert-success"><?= e(t('Order placed successfully. We will confirm and prepare it shortly.')) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="get" class="card-panel mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label"><?= e(t('Order number')) ?></label>
                <input type="text" name="order" class="form-control" placeholder="SO-2026-0001" value="<?= e($orderNumber) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label"><?= e(t('Phone')) ?></label>
                <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100"><?= e(t('Track')) ?></button>
            </div>
        </div>
    </form>

    <?php if ($order): ?>
    <div class="card-panel">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <h3 class="card-title mb-1"><?= e($order['order_number']) ?></h3>
                <p class="text-muted mb-0"><?= e(formatDate($order['created_at'], 'd M Y H:i')) ?></p>
            </div>
            <span class="badge badge-<?= $order['status'] === 'cancelled' ? 'danger' : ($order['status'] === 'pending' ? 'warning' : 'success') ?>">
                <?= e($statusLabels[$order['status']] ?? $order['status']) ?>
            </span>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="text-muted small"><?= e(t('Customer')) ?></div>
                <div class="fw-semibold"><?= e($order['customer_name']) ?> · <?= e($order['customer_phone']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small"><?= e(t('Recipient')) ?></div>
                <div class="fw-semibold"><?= e($order['recipient_name']) ?></div>
                <div class="small"><?= e($order['recipient_address']) ?></div>
            </div>
            <?php if ($order['gift_message']): ?>
            <div class="col-12">
                <div class="text-muted small"><?= e(t('Gift message')) ?></div>
                <div><?= e($order['gift_message']) ?></div>
            </div>
            <?php endif; ?>
            <div class="col-md-6">
                <div class="text-muted small"><?= e(t('Delivery status')) ?></div>
                <div class="fw-semibold"><?= e(t(ucfirst(str_replace('_', ' ', $order['delivery_status'])))) ?></div>
                <div class="form-text"><?= e(t('Detailed courier tracking coming in a later stage.')) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small"><?= e(t('Total')) ?></div>
                <div class="fw-semibold fs-5"><?= formatMoney($order['total_amount'], $currency) ?></div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table-app">
                <thead>
                    <tr>
                        <th><?= e(t('Flower')) ?></th>
                        <th><?= e(t('Qty')) ?></th>
                        <th><?= e(t('Price')) ?></th>
                        <th><?= e(t('Subtotal')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e(localizedRowValue($item, 'flower_name')) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= formatMoney($item['unit_price'], $currency) ?></td>
                        <td><?= formatMoney($item['subtotal'], $currency) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
