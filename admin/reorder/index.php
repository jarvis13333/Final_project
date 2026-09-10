<?php
/**
 * Smart Reorder Suggestions
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Smart Reorder';
$pageSubtitle = 'Reorder recommendations based on usage, lead time and stock levels.';
$pdo = getDB();

$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$flowers = $pdo->query(
    "SELECT * FROM flowers WHERE status = 'active' ORDER BY flower_name ASC"
)->fetchAll();

$rows = [];
$counts = ['required' => 0, 'soon' => 0, 'ok' => 0];

foreach ($flowers as $flower) {
    $supplier = getPrimarySupplier((int) $flower['id']);
    $reorder = calculateReorder($flower, $supplier);
    $counts[$reorder['status']] = ($counts[$reorder['status']] ?? 0) + 1;

    if ($statusFilter !== '' && $reorder['status'] !== $statusFilter) {
        continue;
    }

    $rows[] = [
        'flower' => $flower,
        'supplier' => $supplier,
        'reorder' => $reorder,
    ];
}

// Sort: required first, then soon, then ok
usort($rows, function ($a, $b) {
    $order = ['required' => 0, 'soon' => 1, 'ok' => 2];
    $cmp = ($order[$a['reorder']['status']] ?? 9) <=> ($order[$b['reorder']['status']] ?? 9);
    if ($cmp !== 0) {
        return $cmp;
    }
    return strcasecmp($a['flower']['flower_name'], $b['flower']['flower_name']);
});

$total = count($rows);
$pager = paginate($total, $page, $perPage);
$pageRows = array_slice($rows, $pager['offset'], $pager['per_page']);

$queryParams = array_filter([
    'status' => $statusFilter !== '' ? $statusFilter : null,
]);
$baseUrl = APP_URL . '/admin/reorder/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="kpi-grid">
    <a href="?status=required" class="kpi-card text-decoration-none">
        <div class="kpi-icon red"><i class="fas fa-exclamation-circle" aria-hidden="true"></i></div>
        <div class="kpi-label">Urgent</div>
        <div class="kpi-value"><?= formatNumber($counts['required']) ?></div>
        <div class="kpi-meta">reorder required</div>
    </a>
    <a href="?status=soon" class="kpi-card text-decoration-none">
        <div class="kpi-icon gold"><i class="fas fa-eye" aria-hidden="true"></i></div>
        <div class="kpi-label">Monitor</div>
        <div class="kpi-value"><?= formatNumber($counts['soon']) ?></div>
        <div class="kpi-meta">approaching reorder point</div>
    </a>
    <a href="?status=ok" class="kpi-card text-decoration-none">
        <div class="kpi-icon green"><i class="fas fa-leaf" aria-hidden="true"></i></div>
        <div class="kpi-label">Healthy</div>
        <div class="kpi-value"><?= formatNumber($counts['ok']) ?></div>
        <div class="kpi-meta">stock within safe range</div>
    </a>
    <div class="kpi-card">
        <div class="kpi-icon amber"><i class="fas fa-spa"></i></div>
        <div class="kpi-label">Active Flowers</div>
        <div class="kpi-value"><?= formatNumber(count($flowers)) ?></div>
        <div class="kpi-meta">monitored</div>
    </div>
</div>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="required" <?= $statusFilter === 'required' ? 'selected' : '' ?>>Reorder Required</option>
                <option value="soon" <?= $statusFilter === 'soon' ? 'selected' : '' ?>>Reorder Soon</option>
                <option value="ok" <?= $statusFilter === 'ok' ? 'selected' : '' ?>>Stock OK</option>
            </select>
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
            <?php if ($statusFilter): ?>
                <a href="<?= e(APP_URL) ?>/admin/reorder/index.php" class="btn btn-ghost">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/purchase_orders/create.php" class="btn btn-primary"><i class="fas fa-file-invoice me-1"></i>New Purchase Order</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($pageRows)): ?>
        <?= emptyState('No flowers match', 'Try a different filter or activate more flowers.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Current</th>
                    <th>Min</th>
                    <th>Max</th>
                    <th>Avg Daily Usage</th>
                    <th>Lead Time</th>
                    <th>Supplier</th>
                    <th>Reorder Status</th>
                    <th>Recommended Qty</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pageRows as $item):
                $f = $item['flower'];
                $s = $item['supplier'];
                $r = $item['reorder'];
                $badgeClass = match ($r['status']) {
                    'required' => 'danger',
                    'soon' => 'warning',
                    default => 'success',
                };
                $badgeIcon = match ($r['status']) {
                    'required' => 'fa-exclamation-circle',
                    'soon' => 'fa-eye',
                    default => 'fa-leaf',
                };
                $displayLabel = match ($r['status']) {
                    'required' => 'Urgent',
                    'soon' => 'Monitor',
                    default => 'Healthy',
                };
            ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($f['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($f['flower_name']) ?></span>
                        </div>
                    </td>
                    <td class="fw-semibold"><?= formatNumber($r['current_stock']) ?></td>
                    <td><?= formatNumber($r['minimum_stock']) ?></td>
                    <td><?= formatNumber($r['maximum_stock']) ?></td>
                    <td><?= e(number_format((float) $r['avg_daily_usage'], 2)) ?></td>
                    <td><?= (int) $r['lead_time_days'] ?> days</td>
                    <td><?= e($s['supplier_name'] ?? '—') ?></td>
                    <td><span class="badge badge-<?= $badgeClass ?>"><i class="fas <?= $badgeIcon ?> me-1" aria-hidden="true"></i><?= e($displayLabel) ?></span></td>
                    <td class="fw-semibold"><?= $r['recommended_qty'] > 0 ? formatNumber($r['recommended_qty']) : '—' ?></td>
                    <td>
                        <?php if (in_array($r['status'], ['required', 'soon'], true) && $r['recommended_qty'] > 0): ?>
                            <a href="<?= e(APP_URL) ?>/admin/purchase_orders/create.php?flower_id=<?= (int) $f['id'] ?>&quantity=<?= (int) $r['recommended_qty'] ?><?= $s ? '&supplier_id=' . (int) $s['id'] : '' ?>"
                               class="btn btn-sm btn-primary" title="Create Purchase Order">
                                <i class="fas fa-cart-plus me-1"></i>Create PO
                            </a>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= renderPagination($pager, $baseUrl) ?>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
