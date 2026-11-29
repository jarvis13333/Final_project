<?php
/**
 * Storefront checkout — place pending order (stock deducted on admin confirm)
 */
require_once __DIR__ . '/includes/storefront_boot.php';

$detail = cartDetailedItems();
if (empty($detail['items'])) {
    header('Location: ' . APP_URL . '/public/cart.php');
    exit;
}

$errors = [];
$form = [
    'customer_name' => trim($_POST['customer_name'] ?? ''),
    'customer_phone' => trim($_POST['customer_phone'] ?? ''),
    'customer_email' => trim($_POST['customer_email'] ?? ''),
    'recipient_name' => trim($_POST['recipient_name'] ?? ''),
    'recipient_phone' => trim($_POST['recipient_phone'] ?? ''),
    'recipient_address' => trim($_POST['recipient_address'] ?? ''),
    'gift_message' => trim($_POST['gift_message'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $result = placeCustomerOrder($form);
        if ($result['success']) {
            header('Location: ' . APP_URL . '/public/order_track.php?order=' . urlencode($result['order_number']) . '&phone=' . urlencode($form['customer_phone']) . '&placed=1');
            exit;
        }
        $errors[] = $result['message'] ?? 'Could not place order.';
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e(currentLocale() === 'zh' ? 'zh-Hans' : currentLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(t('Checkout')) ?> — <?= e($shopName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body class="storefront-page">
<div class="storefront-shell">
    <header class="storefront-header">
        <div>
            <h1 class="storefront-title"><?= e(t('Checkout')) ?></h1>
            <p class="storefront-tagline text-muted mb-0"><?= e(t('Enter contact and recipient details.')) ?></p>
        </div>
        <a href="<?= e(APP_URL) ?>/public/cart.php" class="btn btn-ghost"><?= e(t('Back to Cart')) ?></a>
    </header>

    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e(t($err, $err)) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="post" class="card-panel needs-validation" novalidate>
                <?= csrfField() ?>
                <h3 class="card-title"><?= e(t('Your contact')) ?></h3>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label"><?= e(t('Name')) ?> <span class="text-danger">*</span></label>
                        <input type="text" name="customer_name" class="form-control" required value="<?= e($form['customer_name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= e(t('Phone')) ?> <span class="text-danger">*</span></label>
                        <input type="text" name="customer_phone" class="form-control" required value="<?= e($form['customer_phone']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(t('Email')) ?></label>
                        <input type="email" name="customer_email" class="form-control" value="<?= e($form['customer_email']) ?>">
                    </div>
                </div>
                <h3 class="card-title"><?= e(t('Recipient')) ?></h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label"><?= e(t('Recipient name')) ?> <span class="text-danger">*</span></label>
                        <input type="text" name="recipient_name" class="form-control" required value="<?= e($form['recipient_name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= e(t('Recipient phone')) ?></label>
                        <input type="text" name="recipient_phone" class="form-control" value="<?= e($form['recipient_phone']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(t('Delivery address')) ?> <span class="text-danger">*</span></label>
                        <textarea name="recipient_address" class="form-control" rows="3" required><?= e($form['recipient_address']) ?></textarea>
                        <div class="form-text"><?= e(t('Delivery scheduling will be arranged by the shop after confirmation.')) ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(t('Gift message')) ?></label>
                        <textarea name="gift_message" class="form-control" rows="2" maxlength="500"><?= e($form['gift_message']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i><?= e(t('Place Order')) ?></button>
                    </div>
                </div>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="card-panel">
                <h3 class="card-title"><?= e(t('Order summary')) ?></h3>
                <ul class="list-unstyled mb-3">
                    <?php foreach ($detail['items'] as $item): ?>
                        <li class="d-flex justify-content-between gap-2 py-2 border-bottom">
                            <span><?= e(localizedRowValue($item['flower'], 'flower_name')) ?> × <?= (int) $item['quantity'] ?></span>
                            <span class="fw-semibold"><?= formatMoney($item['subtotal'], $currency) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex justify-content-between fs-5 fw-semibold">
                    <span><?= e(t('Total')) ?></span>
                    <span><?= formatMoney($detail['total'], $currency) ?></span>
                </div>
                <p class="small text-muted mt-3 mb-0"><?= e(t('Stock is reserved when the shop confirms your order (FEFO).')) ?></p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
