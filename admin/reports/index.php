<?php
/**
 * Admin — Reports hub
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/_helpers.php';

$pdo = getDB();
$types = reportTypes();
$type = $_GET['type'] ?? '';
$filters = reportFiltersFromRequest();

$flowers = $pdo->query("SELECT id, flower_name FROM flowers ORDER BY flower_name")->fetchAll();
$categories = $pdo->query("SELECT id, category_name FROM categories ORDER BY category_name")->fetchAll();
$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers ORDER BY supplier_name")->fetchAll();

$reportData = null;
if ($type !== '' && isset($types[$type])) {
    $pageTitle = $types[$type]['label'];
    $pageSubtitle = 'Filter, print or export this report.';
    $reportData = fetchReportData($pdo, $type, $filters);
} else {
    $pageTitle = 'Reports';
    $pageSubtitle = 'Select a report to view, print or export.';
    $type = '';
}

$qs = $type ? reportQueryString($filters, $type) : '';

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<?php if ($type === ''): ?>
<div class="reports-grand">
    <!-- Stretchable frame only (lines + fill). Ornaments stay fixed-size so they never squash. -->
    <svg class="reports-grand-bg" viewBox="0 0 1000 600" preserveAspectRatio="none" aria-hidden="true">
        <path d="M 8 42
                 C 160 18 280 58 420 32
                 C 560 6 700 52 840 28
                 C 910 16 960 38 992 34
                 L 992 566
                 C 840 548 700 592 500 572
                 C 300 552 160 588 8 558 Z"
              fill="#f6f2e8" />
        <path d="M 8 42
                 C 160 18 280 58 420 32
                 C 560 6 700 52 840 28
                 C 910 16 960 38 992 34"
              fill="none" stroke="#c9a227" stroke-width="1.75" opacity="0.8" />
        <path d="M 8 558
                 C 160 588 300 552 500 572
                 C 700 592 840 548 992 566"
              fill="none" stroke="#c9a227" stroke-width="1.75" opacity="0.8" />
        <path d="M 28 6
                 C 10 140 48 280 22 420
                 C 8 500 36 545 18 598"
              fill="none" stroke="#4a7c3f" stroke-width="1.55" opacity="0.7" />
        <path d="M 972 6
                 C 990 140 952 280 978 420
                 C 992 500 964 545 982 598"
              fill="none" stroke="#4a7c3f" stroke-width="1.55" opacity="0.7" />
    </svg>

    <!-- Fixed-size botanical corners (mirrored) -->
    <span class="reports-grand-corner reports-grand-corner-tl" aria-hidden="true">
        <svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="30" cy="34" rx="13" ry="26" fill="#9bb098" opacity="0.42" transform="rotate(-38 30 34)"/>
            <ellipse cx="46" cy="26" rx="9" ry="20" fill="#9bb098" opacity="0.32" transform="rotate(-18 46 26)"/>
            <path d="M10 10 C14 38 34 52 58 62" stroke="#c9a227" stroke-width="1.3" opacity="0.7"/>
            <path d="M16 6 C12 34 28 54 48 64" stroke="#4a7c3f" stroke-width="1.1" opacity="0.55"/>
            <circle cx="14" cy="14" r="2.8" fill="#c9a227"/>
            <circle cx="8" cy="28" r="2.1" fill="#c9a227"/>
            <path d="M22 20 Q 28 32 36 20 Q 28 12 22 20 Z" fill="#2d5016" opacity="0.8"/>
        </svg>
    </span>
    <span class="reports-grand-corner reports-grand-corner-tr" aria-hidden="true">
        <svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="30" cy="34" rx="13" ry="26" fill="#9bb098" opacity="0.42" transform="rotate(-38 30 34)"/>
            <ellipse cx="46" cy="26" rx="9" ry="20" fill="#9bb098" opacity="0.32" transform="rotate(-18 46 26)"/>
            <path d="M10 10 C14 38 34 52 58 62" stroke="#c9a227" stroke-width="1.3" opacity="0.7"/>
            <path d="M16 6 C12 34 28 54 48 64" stroke="#4a7c3f" stroke-width="1.1" opacity="0.55"/>
            <circle cx="14" cy="14" r="2.8" fill="#c9a227"/>
            <circle cx="8" cy="28" r="2.1" fill="#c9a227"/>
            <path d="M22 20 Q 28 32 36 20 Q 28 12 22 20 Z" fill="#2d5016" opacity="0.8"/>
        </svg>
    </span>
    <span class="reports-grand-corner reports-grand-corner-bl" aria-hidden="true">
        <svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="30" cy="34" rx="13" ry="26" fill="#9bb098" opacity="0.42" transform="rotate(-38 30 34)"/>
            <ellipse cx="46" cy="26" rx="9" ry="20" fill="#9bb098" opacity="0.32" transform="rotate(-18 46 26)"/>
            <path d="M10 10 C14 38 34 52 58 62" stroke="#c9a227" stroke-width="1.3" opacity="0.7"/>
            <path d="M16 6 C12 34 28 54 48 64" stroke="#4a7c3f" stroke-width="1.1" opacity="0.55"/>
            <circle cx="14" cy="14" r="2.8" fill="#c9a227"/>
            <circle cx="8" cy="28" r="2.1" fill="#c9a227"/>
            <path d="M22 20 Q 28 32 36 20 Q 28 12 22 20 Z" fill="#2d5016" opacity="0.8"/>
        </svg>
    </span>
    <span class="reports-grand-corner reports-grand-corner-br" aria-hidden="true">
        <svg viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="30" cy="34" rx="13" ry="26" fill="#9bb098" opacity="0.42" transform="rotate(-38 30 34)"/>
            <ellipse cx="46" cy="26" rx="9" ry="20" fill="#9bb098" opacity="0.32" transform="rotate(-18 46 26)"/>
            <path d="M10 10 C14 38 34 52 58 62" stroke="#c9a227" stroke-width="1.3" opacity="0.7"/>
            <path d="M16 6 C12 34 28 54 48 64" stroke="#4a7c3f" stroke-width="1.1" opacity="0.55"/>
            <circle cx="14" cy="14" r="2.8" fill="#c9a227"/>
            <circle cx="8" cy="28" r="2.1" fill="#c9a227"/>
            <path d="M22 20 Q 28 32 36 20 Q 28 12 22 20 Z" fill="#2d5016" opacity="0.8"/>
        </svg>
    </span>

    <!-- Tiny center border accents (fixed size — never stretched) -->
    <span class="reports-grand-accent reports-grand-accent-top" aria-hidden="true">
        <svg viewBox="0 0 28 20" fill="none"><path d="M6 12 Q 14 2 22 12 Q 14 18 6 12 Z" fill="#c9a227" opacity="0.8"/></svg>
    </span>
    <span class="reports-grand-accent reports-grand-accent-bottom" aria-hidden="true">
        <svg viewBox="0 0 20 16" fill="none"><ellipse cx="10" cy="8" rx="4" ry="6" fill="#c9a227" opacity="0.75"/></svg>
    </span>
    <span class="reports-grand-accent reports-grand-accent-br" aria-hidden="true">
        <svg viewBox="0 0 28 36" fill="none">
            <path d="M8 8 Q 14 28 20 8 Q 14 0 8 8 Z" fill="#2d5016" opacity="0.85"/>
            <path d="M14 4 L 14 26" stroke="#f6f2e8" stroke-width="0.9" opacity="0.55"/>
        </svg>
    </span>

    <div class="reports-grand-inner reports-grid">
        <?php foreach ($types as $key => $meta): ?>
            <a href="<?= e(APP_URL) ?>/admin/reports/index.php?type=<?= e($key) ?>" class="report-tile">
                <div class="report-tile-icon" aria-hidden="true">
                    <i class="fas <?= e($meta['icon']) ?>"></i>
                </div>
                <div class="report-tile-body">
                    <h3 class="report-tile-title"><?= e($meta['label']) ?></h3>
                    <p class="report-tile-desc"><?= e($meta['desc']) ?></p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php else: ?>

<div class="page-toolbar">
    <div class="left">
        <a href="<?= e(APP_URL) ?>/admin/reports/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>All Reports</a>
    </div>
    <div class="right no-print">
        <button type="button" class="btn btn-ghost" onclick="window.print()"><i class="fas fa-print me-1"></i>Print</button>
        <a href="<?= e(APP_URL) ?>/admin/reports/export.php?<?= e($qs) ?>" class="btn btn-primary"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
    </div>
</div>

<form method="get" class="filter-bar section-gap no-print">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <?php if (in_array($type, ['movement', 'wastage', 'supplier', 'purchase', 'batch'], true)): ?>
        <input type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
        <input type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
    <?php endif; ?>

    <?php if (in_array($type, ['inventory', 'movement', 'batch', 'freshness', 'expiry', 'wastage'], true)): ?>
        <select name="flower_id" class="form-select">
            <option value="">All Flowers</option>
            <?php foreach ($flowers as $fl): ?>
                <option value="<?= (int)$fl['id'] ?>" <?= $filters['flower_id'] === (int)$fl['id'] ? 'selected' : '' ?>><?= e($fl['flower_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category_id" class="form-select">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $filters['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <?php if (in_array($type, ['inventory', 'movement', 'batch', 'freshness', 'expiry', 'wastage', 'supplier', 'purchase'], true)): ?>
        <select name="supplier_id" class="form-select">
            <option value="">All Suppliers</option>
            <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= $filters['supplier_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <?php if ($type === 'inventory'): ?>
        <select name="status" class="form-select">
            <option value="">All Stock Status</option>
            <option value="healthy" <?= $filters['status'] === 'healthy' ? 'selected' : '' ?>>Healthy</option>
            <option value="low" <?= $filters['status'] === 'low' ? 'selected' : '' ?>>Low</option>
            <option value="critical" <?= $filters['status'] === 'critical' ? 'selected' : '' ?>>Critical / Empty</option>
        </select>
    <?php elseif ($type === 'movement'): ?>
        <select name="status" class="form-select">
            <option value="">All Types</option>
            <?php foreach (['STOCK_IN','STOCK_OUT','ADJUSTMENT','WASTAGE'] as $t): ?>
                <option value="<?= $t ?>" <?= $filters['status'] === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'batch'): ?>
        <select name="status" class="form-select">
            <option value="">All Status</option>
            <?php foreach (['active','expiring','critical','expired','depleted'] as $st): ?>
                <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'freshness'): ?>
        <select name="status" class="form-select">
            <option value="">All Freshness</option>
            <?php foreach (['fresh','expiring','critical','expired'] as $st): ?>
                <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'expiry'): ?>
        <select name="status" class="form-select">
            <option value="">Next 7 days + expired</option>
            <option value="expiring" <?= $filters['status'] === 'expiring' ? 'selected' : '' ?>>Expiring (3 days)</option>
            <option value="expired" <?= $filters['status'] === 'expired' ? 'selected' : '' ?>>Expired</option>
        </select>
    <?php elseif ($type === 'wastage'): ?>
        <select name="status" class="form-select">
            <option value="">All Reasons</option>
            <?php foreach (['Expired','Wilted','Damaged','Over-stocked','Customer Return','Other'] as $r): ?>
                <option value="<?= e($r) ?>" <?= $filters['status'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'supplier'): ?>
        <select name="status" class="form-select">
            <option value="">All Status</option>
            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
    <?php elseif ($type === 'purchase'): ?>
        <select name="status" class="form-select">
            <option value="">All Status</option>
            <?php foreach (['Draft','Ordered','Partially Received','Received','Cancelled'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Apply</button>
</form>

<div class="table-panel report-print-area">
    <div class="table-header">
        <div>
            <h3><?= e($types[$type]['label']) ?></h3>
            <p class="card-subtitle mb-0">
                Generated <?= e(date('d M Y H:i')) ?>
                <?php if (in_array($type, ['movement', 'wastage', 'supplier', 'purchase', 'batch'], true)): ?>
                    · <?= e(formatDate($filters['date_from'])) ?> – <?= e(formatDate($filters['date_to'])) ?>
                <?php endif; ?>
            </p>
        </div>
        <span class="text-muted small"><?= formatNumber(count($reportData['rows'])) ?> rows</span>
    </div>

    <?php if (empty($reportData['rows'])): ?>
        <?= emptyState('No data', 'No records match the selected filters.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <?php foreach ($reportData['headers'] as $h): ?>
                        <th><?= e($h) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData['rows'] as $row): ?>
                    <tr>
                        <?php foreach ($row as $cell): ?>
                            <td><?= e((string) $cell) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
@media print {
    .no-print, .sidebar, .top-header, .mobile-bottom-nav, .page-toolbar .right { display: none !important; }
    .main-area, .main-content, .content-inner { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    .table-panel { box-shadow: none !important; border: none !important; }
}
</style>

<?php endif; ?>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
