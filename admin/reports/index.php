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
<?php
$reportIconTones = ['green', 'amber', 'gold', 'red', 'wisteria', 'green', 'amber', 'gold'];
$reportOrnaments = [
    '<path d="M18 32c0-8 5-12 12-15-3 8-3 12-3 15H18z" fill="#2d5016"/><path d="M18 32c0-8-5-12-12-15 3 8 3 12 3 15h9z" fill="#c9a227"/>',
    '<path d="M6 28c8-4 14-10 18-18-2 10-6 16-18 18z" fill="#c9a227"/>',
    '<circle cx="18" cy="14" r="5" fill="#c9a227"/><path d="M18 19v10" stroke="#2d5016" stroke-width="1.5"/>',
    '<path d="M10 26c6-8 10-14 16-20-4 10-8 16-16 20z" fill="#a67a7a"/>',
    '<path d="M18 32c0-8 5-12 12-15-3 8-3 12-3 15H18z" fill="#6E5294"/><circle cx="18" cy="12" r="3" fill="#c9a227"/>',
    '<path d="M8 28c10-6 16-14 20-22-4 12-8 18-20 22z" fill="#2d5016" opacity="0.7"/>',
    '<path d="M18 30c0-10-6-14-12-18 4 10 4 14 4 18h8z" fill="#c9a227"/>',
    '<path d="M10 26c6-8 10-14 16-20-4 10-8 16-16 20z" fill="#2d5016" opacity="0.55"/>',
];
$ri = 0;
?>
<div class="kpi-grid reports-hub">
    <?php foreach ($types as $key => $meta):
        $tone = $reportIconTones[$ri % count($reportIconTones)];
        $orn = $reportOrnaments[$ri % count($reportOrnaments)];
        $short = preg_replace('/\s+Report$/i', '', $meta['label']);
        $ri++;
    ?>
        <a href="<?= e(APP_URL) ?>/admin/reports/index.php?type=<?= e($key) ?>" class="kpi-card">
            <div class="kpi-icon <?= e($tone) ?>" aria-hidden="true">
                <i class="fas <?= e($meta['icon']) ?>"></i>
            </div>
            <div class="kpi-label"><?= e($short) ?></div>
            <div class="kpi-value">View</div>
            <div class="kpi-meta"><?= e($meta['desc']) ?></div>
            <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><?= $orn ?></svg>
        </a>
    <?php endforeach; ?>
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
