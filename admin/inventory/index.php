<?php
/**
 * Admin — Inventory overview
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$pageTitle = 'Inventory';
$pageSubtitle = 'Current stock levels across all flowers.';
$pdo = getDB();
refreshBatchStatuses();

$q = trim($_GET['q'] ?? '');
$flowerFilter = (int) ($_GET['flower_id'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$currentStock = (int) $pdo->query(
    "SELECT COALESCE(SUM(quantity_remaining),0) FROM batches
     WHERE quantity_remaining > 0 AND status IN ('active','expiring','critical')"
)->fetchColumn();

$inventoryValue = getInventoryValue();

$lowStockCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM (
        SELECT f.id, f.minimum_stock,
          COALESCE((SELECT SUM(quantity_remaining) FROM batches b
            WHERE b.flower_id=f.id AND b.quantity_remaining>0
            AND b.status IN ('active','expiring','critical')),0) AS stock
        FROM flowers f WHERE f.status='active'
        HAVING stock < minimum_stock
     ) t"
)->fetchColumn();

$totalBatches = (int) $pdo->query(
    "SELECT COUNT(*) FROM batches WHERE quantity_remaining > 0 AND status != 'depleted'"
)->fetchColumn();

$where = ["f.status = 'active'"];
$params = [];
if ($q !== '') {
    $where[] = '(f.flower_name LIKE ? OR c.category_name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($flowerFilter > 0) {
    $where[] = 'f.id = ?';
    $params[] = $flowerFilter;
}
$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM flowers f JOIN categories c ON c.id = f.category_id WHERE {$whereSql}"
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, $perPage);

$stmt = $pdo->prepare(
    "SELECT f.*, c.category_name,
            COALESCE((
                SELECT SUM(b.quantity_remaining) FROM batches b
                WHERE b.flower_id = f.id AND b.quantity_remaining > 0
                  AND b.status IN ('active','expiring','critical')
            ), 0) AS available
     FROM flowers f
     JOIN categories c ON c.id = f.category_id
     WHERE {$whereSql}
     ORDER BY f.flower_name ASC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$queryParams = array_filter([
    'q' => $q !== '' ? $q : null,
    'flower_id' => $flowerFilter > 0 ? $flowerFilter : null,
]);
$base = roleBase();
$baseUrl = $base . '/inventory/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fas fa-boxes-stacked"></i></div>
        <div class="kpi-label">Current Stock</div>
        <div class="kpi-value"><?= formatNumber($currentStock) ?></div>
        <div class="kpi-meta">stems available</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon gold"><i class="fas fa-coins"></i></div>
        <div class="kpi-label">Inventory Value</div>
        <div class="kpi-value"><?= formatMoney($inventoryValue) ?></div>
        <div class="kpi-meta">at unit cost</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon amber"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="kpi-label">Low Stock</div>
        <div class="kpi-value"><?= formatNumber($lowStockCount) ?></div>
        <div class="kpi-meta">below minimum</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fas fa-layer-group"></i></div>
        <div class="kpi-label">Total Batches</div>
        <div class="kpi-value"><?= formatNumber($totalBatches) ?></div>
        <div class="kpi-meta">with remaining stock</div>
    </div>
</div>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <input type="text" name="q" class="form-control" placeholder="Search flowers…" value="<?= e($q) ?>">
            <button type="submit" class="btn btn-ghost"><i class="fas fa-search me-1"></i>Search</button>
        </form>
    </div>
    <div class="right">
        <a href="<?= e($base) ?>/inventory/stock_in.php" class="btn btn-primary"><i class="fas fa-arrow-down me-1"></i>Stock In</a>
        <a href="<?= e($base) ?>/inventory/stock_out.php" class="btn btn-ghost"><i class="fas fa-arrow-up me-1"></i>Stock Out</a>
        <a href="<?= e($base) ?>/inventory/adjust.php" class="btn btn-ghost"><i class="fas fa-sliders-h me-1"></i>Adjustment</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($rows)): ?>
        <?= emptyState('No inventory items', 'No active flowers match your search.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Available</th>
                    <th>Minimum</th>
                    <th>Maximum</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                            <div>
                                <span class="name d-block"><?= e($row['flower_name']) ?></span>
                                <small class="text-muted"><?= e($row['category_name']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td class="fw-semibold"><?= formatNumber($row['available']) ?></td>
                    <td><?= (int) $row['minimum_stock'] ?></td>
                    <td><?= (int) $row['maximum_stock'] ?></td>
                    <td><?= stockStatusBadge((int) $row['available'], (int) $row['minimum_stock']) ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="<?= e($base) ?>/batches/index.php?flower_id=<?= (int) $row['id'] ?>" class="btn-icon" title="View batches"><i class="fas fa-layer-group"></i></a>
                            <a href="<?= e($base) ?>/inventory/stock_in.php?flower_id=<?= (int) $row['id'] ?>" class="btn-icon" title="Stock In"><i class="fas fa-arrow-down"></i></a>
                            <a href="<?= e($base) ?>/inventory/stock_out.php?flower_id=<?= (int) $row['id'] ?>" class="btn-icon" title="Stock Out"><i class="fas fa-arrow-up"></i></a>
                        </div>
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
