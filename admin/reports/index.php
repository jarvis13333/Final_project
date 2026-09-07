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
<div class="kpi-grid section-gap" style="grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));">
    <?php foreach ($types as $key => $meta): ?>
        <a href="<?= e(APP_URL) ?>/admin/reports/index.php?type=<?= e($key) ?>" class="card-panel" style="text-decoration:none;color:inherit;display:block;">
            <div class="d-flex align-items-start gap-3">
                <div class="kpi-icon green" style="width:44px;height:44px;flex-shrink:0;">
                    <i class="fas <?= e($meta['icon']) ?>"></i>
                </div>
                <div>
                    <h3 class="card-title mb-1"><?= e($meta['label']) ?></h3>
                    <p class="card-subtitle mb-0"><?= e($meta['desc']) ?></p>
                </div>
            </div>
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
