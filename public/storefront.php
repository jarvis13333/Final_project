<?php
/**
 * Public storefront — catalog + add to cart
 */
require_once __DIR__ . '/includes/storefront_boot.php';

$pdo = getDB();
$categoryId = (int) ($_GET['category_id'] ?? 0);
$q = trim($_GET['q'] ?? '');
$flashMsg = null;
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $flashMsg = t('Invalid security token.');
        $flashType = 'danger';
    } else {
        $result = cartAdd((int) ($_POST['flower_id'] ?? 0), max(1, (int) ($_POST['quantity'] ?? 1)));
        if ($result['success']) {
            $flashMsg = t('Added to cart.');
        } else {
            $flashMsg = t($result['message'], $result['message']);
            $flashType = 'danger';
        }
    }
}

$categories = $pdo->query(
    "SELECT c.id, c.category_name, c.category_name_ms, c.category_name_zh,
            (SELECT COUNT(*) FROM flowers f WHERE f.category_id = c.id AND f.status = 'active') AS flower_count
     FROM categories c
     WHERE c.status = 'active'
     ORDER BY c.category_name"
)->fetchAll();

$where = ["f.status = 'active'"];
$params = [];
if ($categoryId > 0) {
    $where[] = 'f.category_id = ?';
    $params[] = $categoryId;
}
if ($q !== '') {
    $where[] = '(f.flower_name LIKE ? OR f.flower_name_ms LIKE ? OR f.flower_name_zh LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT f.*, c.category_name, c.category_name_ms, c.category_name_zh
     FROM flowers f
     JOIN categories c ON c.id = f.category_id
     WHERE {$whereSql}
     ORDER BY c.category_name, f.flower_name"
);
$stmt->execute($params);
$flowers = $stmt->fetchAll();

$pillBase = array_filter(['q' => $q !== '' ? $q : null]);
$cartQty = cartCount();
$archUrl = APP_URL . '/public/arch.php';
$localeShortLabels = ['en' => 'EN', 'ms' => 'MS', 'zh' => '中'];
$localeShort = $localeShortLabels[currentLocale()] ?? strtoupper(currentLocale());
?>
<!DOCTYPE html>
<html lang="<?= e(currentLocale() === 'zh' ? 'zh-Hans' : currentLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($shopName) ?> — <?= e(t('Storefront')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/public/assets/css/app.css" rel="stylesheet">
    <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
    <script>
    (function () {
        try {
            var params = new URLSearchParams(window.location.search);
            if (params.get('skip_arch') === '1') {
                sessionStorage.setItem('fs_arch_entered', '1');
                return;
            }
            if (sessionStorage.getItem('fs_arch_entered') === '1') return;
            window.location.replace(<?= json_encode($archUrl, JSON_UNESCAPED_SLASHES) ?>);
        } catch (e) { /* keep shop usable */ }
    })();
    </script>
    <?php endif; ?>
</head>
<body class="storefront-page">
<div class="storefront-shell">
    <header class="storefront-header">
        <div>
            <h1 class="storefront-title"><?= e($shopName) ?></h1>
            <p class="storefront-tagline text-muted mb-0"><?= e(t('Order fresh flowers online.')) ?></p>
        </div>
        <div class="storefront-header-actions">
            <a href="<?= e($archUrl) ?>?replay=1" class="btn btn-ghost"><?= e(t('Return to Arch')) ?></a>
            <div class="dropdown">
                <button class="btn btn-ghost dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        title="<?= e(t('Language')) ?>" aria-label="<?= e(t('Language')) ?>">
                    <i class="fas fa-language me-1" aria-hidden="true"></i><?= e($localeShort) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach (supportedLocales() as $localeCode => $localeName):
                        $query = $_GET;
                        $query['lang'] = $localeCode;
                        unset($query['skip_arch']);
                        $languageUrl = strtok($_SERVER['REQUEST_URI'] ?? '', '?') . '?' . http_build_query($query);
                    ?>
                        <li>
                            <a class="dropdown-item<?= currentLocale() === $localeCode ? ' active' : '' ?>"
                               href="<?= e($languageUrl) ?>"><?= e($localeName) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a href="<?= e(APP_URL) ?>/public/order_track.php" class="btn btn-ghost"><?= e(t('Track Order')) ?></a>
            <a href="<?= e(APP_URL) ?>/public/cart.php" class="btn btn-primary position-relative">
                <i class="fas fa-shopping-cart me-1"></i><?= e(t('Cart')) ?>
                <?php if ($cartQty > 0): ?>
                    <span class="storefront-cart-badge"><?= $cartQty > 9 ? '9+' : $cartQty ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(APP_URL) ?>/public/login.php" class="btn btn-ghost">
                <i class="fas fa-sign-in-alt me-1"></i><?= e(t('Sign In')) ?>
            </a>
        </div>
    </header>

    <?php if ($flashMsg): ?>
        <div class="alert alert-<?= e($flashType) ?>"><?= e($flashMsg) ?></div>
    <?php endif; ?>

    <form method="get" class="filter-bar storefront-search mb-3">
        <input type="text" name="q" class="form-control" placeholder="<?= e(t('Search…')) ?>" value="<?= e($q) ?>">
        <?php if ($categoryId > 0): ?>
            <input type="hidden" name="category_id" value="<?= $categoryId ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn-ghost"><i class="fas fa-search me-1"></i><?= e(t('Search')) ?></button>
    </form>

    <div class="category-pills" role="navigation" aria-label="<?= e(t('Category filter')) ?>">
        <a href="<?= e(APP_URL) ?>/public/storefront.php<?= $pillBase ? '?' . http_build_query($pillBase) : '' ?>"
           class="category-pill<?= $categoryId === 0 ? ' is-active' : '' ?>"><?= e(t('All')) ?></a>
        <?php foreach ($categories as $cat):
            $pillQs = $pillBase + ['category_id' => (int) $cat['id']];
        ?>
            <a href="<?= e(APP_URL) ?>/public/storefront.php?<?= e(http_build_query($pillQs)) ?>"
               class="category-pill<?= $categoryId === (int) $cat['id'] ? ' is-active' : '' ?>">
                <?= e(localizedRowValue($cat, 'category_name')) ?>
                <span class="pill-count"><?= (int) $cat['flower_count'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($flowers)): ?>
        <div class="card-panel storefront-empty mt-4">
            <p class="mb-0 text-muted"><?= e(t('No flowers found')) ?></p>
        </div>
    <?php else: ?>
    <div class="storefront-grid">
        <?php foreach ($flowers as $flower):
            $breakdown = getSellableStockBreakdown((int) $flower['id']);
            $available = $breakdown['total'];
            $showExpiring = $highlightExpiring && $breakdown['has_expiring'];
        ?>
            <article class="storefront-card card-panel<?= $showExpiring ? ' is-expiring' : '' ?>">
                <?php if ($showExpiring): ?>
                    <span class="storefront-ribbon"><?= e(t('Expiring Soon')) ?></span>
                <?php endif; ?>
                <img src="<?= e(flowerImageUrl($flower['image'])) ?>" alt="" class="storefront-card-img">
                <div class="storefront-card-body">
                    <h2 class="storefront-card-title"><?= e(localizedRowValue($flower, 'flower_name')) ?></h2>
                    <p class="storefront-card-meta text-muted mb-1"><?= e(localizedRowValue($flower, 'category_name')) ?></p>
                    <p class="storefront-card-price fw-semibold mb-2"><?= formatMoney($flower['selling_price'], $currency) ?></p>
                    <p class="small text-muted mb-2">
                        <?= e(t('Available')) ?>: <strong><?= formatNumber($available) ?></strong>
                        <?php if ($showExpiring): ?>
                            · <?= e(t('Includes expiring stock')) ?>
                        <?php endif; ?>
                    </p>
                    <?php if ($available > 0): ?>
                    <form method="post" class="storefront-add-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="flower_id" value="<?= (int) $flower['id'] ?>">
                        <div class="input-group input-group-sm">
                            <input type="number" name="quantity" class="form-control" min="1" max="<?= $available ?>" value="1">
                            <button type="submit" class="btn btn-primary"><?= e(t('Add to Cart')) ?></button>
                        </div>
                    </form>
                    <?php else: ?>
                        <span class="badge badge-secondary"><?= e(t('Unavailable')) ?></span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
