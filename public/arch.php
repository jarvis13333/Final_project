<?php
/**
 * Fantasy flower-arch portal — entry showcase before the storefront shop.
 */
require_once __DIR__ . '/includes/storefront_boot.php';

$pdo = getDB();
$featured = [];

try {
    $stmt = $pdo->query(
        "SELECT f.id, f.flower_name, f.flower_name_ms, f.flower_name_zh,
                f.selling_price, f.image,
                c.category_name, c.category_name_ms, c.category_name_zh
         FROM flowers f
         JOIN categories c ON c.id = f.category_id
         WHERE f.status = 'active'
         ORDER BY f.flower_name
         LIMIT 24"
    );
    $candidates = $stmt->fetchAll();
    foreach ($candidates as $flower) {
        $breakdown = getSellableStockBreakdown((int) $flower['id']);
        if ($breakdown['total'] <= 0) {
            continue;
        }
        $flower['_breakdown'] = $breakdown;
        $featured[] = $flower;
        if (count($featured) >= 3) {
            break;
        }
    }
} catch (Throwable $e) {
    $featured = [];
}

$localeShortLabels = ['en' => 'EN', 'ms' => 'MS', 'zh' => '中'];
$localeShort = $localeShortLabels[currentLocale()] ?? strtoupper(currentLocale());
$storefrontUrl = APP_URL . '/public/storefront.php';

/* Drop-in media (optional). JPG is always the fallback when video/GLB are missing. */
$archImagePath = __DIR__ . '/assets/images/arch-portal.jpg';
$archVideoPath = __DIR__ . '/assets/media/arch-portal.mp4';
$archGlbPath = __DIR__ . '/assets/media/arch-portal.glb';
$archImageUrl = APP_URL . '/public/assets/images/arch-portal.jpg';
$archVideoUrl = is_file($archVideoPath) ? (APP_URL . '/public/assets/media/arch-portal.mp4') : '';
$archGlbUrl = is_file($archGlbPath) ? (APP_URL . '/public/assets/media/arch-portal.glb') : '';
$archImageOk = is_file($archImagePath);
?>
<!DOCTYPE html>
<html lang="<?= e(currentLocale() === 'zh' ? 'zh-Hans' : currentLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($shopName) ?> — <?= e(t('Step into wonder')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/public/assets/css/arch.css" rel="stylesheet">
</head>
<body class="arch-page"
      data-storefront-url="<?= e($storefrontUrl) ?>"
      data-arch-cx="50%"
      data-arch-cy="46%"
      data-arch-video="<?= e($archVideoUrl) ?>"
      data-arch-glb="<?= e($archGlbUrl) ?>">

<div class="arch-stage" id="archStage">
    <div class="arch-media" id="archMedia" aria-hidden="true">
        <?php if ($archImageOk): ?>
            <img class="arch-backdrop-img" id="archBackdrop"
                 src="<?= e($archImageUrl) ?>"
                 alt=""
                 decoding="async"
                 fetchpriority="high">
        <?php else: ?>
            <div class="arch-backdrop-img arch-backdrop-fallback" id="archBackdrop"></div>
        <?php endif; ?>
        <?php if ($archVideoUrl !== ''): ?>
            <video class="arch-backdrop-video" id="archVideo"
                   muted loop playsinline preload="metadata"
                   poster="<?= e($archImageUrl) ?>">
                <source src="<?= e($archVideoUrl) ?>" type="video/mp4">
            </video>
        <?php endif; ?>
        <!-- Future GLB mount: place model at public/assets/media/arch-portal.glb — JS enables when data-arch-glb is set. -->
        <div class="arch-model-slot" id="archModelSlot" hidden></div>
        <div class="arch-warm-glow" id="archWarmGlow"></div>
    </div>

    <canvas class="arch-canvas" id="archCanvas" aria-hidden="true"></canvas>
    <div class="arch-vignette" aria-hidden="true"></div>

    <header class="arch-topbar">
        <a class="arch-brand" href="<?= e(APP_URL) ?>/public/arch.php"><?= e($shopName) ?></a>
        <div class="arch-topbar-actions">
            <div class="dropdown">
                <button class="arch-chip" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        title="<?= e(t('Language')) ?>" aria-label="<?= e(t('Language')) ?>">
                    <i class="fas fa-language" aria-hidden="true"></i>
                    <span><?= e($localeShort) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach (supportedLocales() as $localeCode => $localeName):
                        $query = $_GET;
                        $query['lang'] = $localeCode;
                        $languageUrl = strtok($_SERVER['REQUEST_URI'] ?? '', '?') . '?' . http_build_query($query);
                    ?>
                        <li>
                            <a class="dropdown-item<?= currentLocale() === $localeCode ? ' active' : '' ?>"
                               href="<?= e($languageUrl) ?>"><?= e($localeName) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a href="<?= e(APP_URL) ?>/public/order_track.php" class="arch-chip"><?= e(t('Track Order')) ?></a>
            <a href="<?= e($storefrontUrl) ?>?skip_arch=1" class="arch-chip arch-skip" id="archSkipShop"><?= e(t('Skip to shop')) ?></a>
            <a href="<?= e(APP_URL) ?>/public/login.php" class="arch-chip arch-chip-strong">
                <i class="fas fa-sign-in-alt" aria-hidden="true"></i><?= e(t('Sign In')) ?>
            </a>
        </div>
    </header>

    <main class="arch-main">
        <section class="arch-copy" data-parallax="0.035">
            <div class="arch-copy-panel">
                <p class="arch-kicker"><?= e($shopName) ?></p>
                <h1 class="arch-headline">
                    <span class="arch-headline-line"><?= e(t('Step into wonder')) ?></span>
                </h1>
                <p class="arch-lead">
                    <?= e(t('Walk through the arch into our garden shop — fresh stems, curated bouquets, and blooms chosen with care.')) ?>
                </p>
                <div class="arch-cta-row">
                    <button type="button" class="arch-cta" id="archEnterBtn">
                        <span><?= e(t('Walk through the arch')) ?></span>
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </section>

        <aside class="arch-featured" aria-label="<?= e(t('Featured blooms')) ?>" data-parallax="0.06">
            <?php if (empty($featured)): ?>
                <article class="arch-glass-card arch-glass-empty">
                    <p class="arch-glass-title mb-1"><?= e(t('Featured blooms')) ?></p>
                    <p class="arch-glass-meta mb-0"><?= e(t('Order fresh flowers online.')) ?></p>
                </article>
            <?php else: ?>
                <?php foreach ($featured as $flower):
                    $bd = $flower['_breakdown'];
                    $showExpiring = $highlightExpiring && !empty($bd['has_expiring']);
                    $freshQty = (int) $bd['fresh'];
                    $expQty = (int) $bd['expiring'];
                ?>
                    <article class="arch-glass-card<?= $showExpiring ? ' is-expiring' : '' ?>">
                        <?php if ($showExpiring): ?>
                            <span class="arch-ribbon"><?= e(t('Expiring Soon')) ?></span>
                        <?php elseif ($freshQty > 0): ?>
                            <span class="arch-ribbon arch-ribbon-fresh"><?= e(t('Fresh')) ?></span>
                        <?php endif; ?>
                        <div class="arch-glass-media">
                            <img src="<?= e(flowerImageUrl($flower['image'])) ?>"
                                 alt=""
                                 class="arch-glass-img"
                                 loading="lazy">
                        </div>
                        <div class="arch-glass-body">
                            <h2 class="arch-glass-title"><?= e(localizedRowValue($flower, 'flower_name')) ?></h2>
                            <p class="arch-glass-meta"><?= e(localizedRowValue($flower, 'category_name')) ?></p>
                            <p class="arch-glass-price"><?= formatMoney($flower['selling_price'], $currency) ?></p>
                            <p class="arch-glass-stock">
                                <?php if ($freshQty > 0): ?>
                                    <span><?= e(t('Fresh stock')) ?>: <?= formatNumber($freshQty) ?></span>
                                <?php endif; ?>
                                <?php if ($expQty > 0): ?>
                                    <span><?= e(t('Expiring Soon')) ?>: <?= formatNumber($expQty) ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>
    </main>

    <button type="button" class="arch-orbit" id="archOrbitBtn" aria-label="<?= e(t('Walk through the arch')) ?>">
        <svg class="arch-orbit-ring" viewBox="0 0 120 120" aria-hidden="true">
            <defs>
                <path id="archOrbitPath" d="M60,60 m-46,0 a46,46 0 1,1 92,0 a46,46 0 1,1 -92,0" />
            </defs>
            <text class="arch-orbit-text">
                <textPath href="#archOrbitPath" startOffset="0%">
                    <?= e(t('Enter experience')) ?> · <?= e(t('Enter experience')) ?> ·
                </textPath>
            </text>
        </svg>
        <span class="arch-orbit-core">
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </span>
    </button>

    <div class="arch-portal-mask" id="archPortalMask" aria-hidden="true"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="<?= e(APP_URL) ?>/public/assets/js/arch.js"></script>
</body>
</html>
