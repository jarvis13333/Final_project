<?php
/**
 * Admin — Batches list
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Batches';
$pageSubtitle = 'Track batch freshness, expiry and remaining stock.';
$pdo = getDB();
refreshBatchStatuses();

$flowerId = (int) ($_GET['flower_id'] ?? 0);
$supplierId = (int) ($_GET['supplier_id'] ?? 0);
$status = $_GET['status'] ?? '';
$expiryFrom = $_GET['expiry_from'] ?? '';
$expiryTo = $_GET['expiry_to'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1'];
$params = [];

if ($flowerId > 0) {
    $where[] = 'b.flower_id = ?';
    $params[] = $flowerId;
}
if ($supplierId > 0) {
    $where[] = 'b.supplier_id = ?';
    $params[] = $supplierId;
}
if (in_array($status, ['active', 'expiring', 'critical', 'expired', 'depleted'], true)) {
    $where[] = 'b.status = ?';
    $params[] = $status;
}
if ($expiryFrom !== '') {
    $where[] = 'b.expiry_date >= ?';
    $params[] = $expiryFrom;
}
if ($expiryTo !== '') {
    $where[] = 'b.expiry_date <= ?';
    $params[] = $expiryTo;
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM batches b WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, $perPage);

$stmt = $pdo->prepare(
    "SELECT b.*, f.flower_name, f.image, s.supplier_name
     FROM batches b
     JOIN flowers f ON f.id = b.flower_id
     JOIN suppliers s ON s.id = b.supplier_id
     WHERE {$whereSql}
     ORDER BY b.expiry_date ASC, b.id DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$flowers = $pdo->query("SELECT id, flower_name FROM flowers ORDER BY flower_name")->fetchAll();
$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers ORDER BY supplier_name")->fetchAll();

$queryParams = array_filter([
    'flower_id' => $flowerId > 0 ? $flowerId : null,
    'supplier_id' => $supplierId > 0 ? $supplierId : null,
    'status' => $status !== '' ? $status : null,
    'expiry_from' => $expiryFrom !== '' ? $expiryFrom : null,
    'expiry_to' => $expiryTo !== '' ? $expiryTo : null,
]);
$baseUrl = $base . '/batches/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <select name="flower_id" class="form-select">
                <option value="">All Flowers</option>
                <?php foreach ($flowers as $f): ?>
                    <option value="<?= (int) $f['id'] ?>" <?= $flowerId === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['flower_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="supplier_id" class="form-select">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= $supplierId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <?php foreach (['active', 'expiring', 'critical', 'expired', 'depleted'] as $st): ?>
                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="expiry_from" class="form-control" value="<?= e($expiryFrom) ?>" title="Expiry from">
            <input type="date" name="expiry_to" class="form-control" value="<?= e($expiryTo) ?>" title="Expiry to">
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
    <div class="right">
        <a href="<?= e($base) ?>/inventory/stock_in.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Stock In</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($rows)): ?>
        <?= emptyState('No batches found', 'Try adjusting filters or receive new stock.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Batch Number</th>
                    <th>Supplier</th>
                    <th>Received</th>
                    <th>Expiry</th>
                    <th>Received Qty</th>
                    <th>Remaining</th>
                    <th>Freshness</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row):
                $fr = calculateFreshness($row['received_date'], $row['expiry_date']);
                $statusClass = match ($row['status']) {
                    'active' => 'success',
                    'expiring' => 'warning',
                    'critical', 'expired' => 'danger',
                    default => 'secondary',
                };
            ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($row['flower_name']) ?></span>
                        </div>
                    </td>
                    <td><span class="batch-number"><?= e($row['batch_number']) ?></span></td>
                    <td><?= e($row['supplier_name']) ?></td>
                    <td><?= formatDate($row['received_date']) ?></td>
                    <td><?= formatDate($row['expiry_date']) ?></td>
                    <td><?= (int) $row['quantity_received'] ?></td>
                    <td class="fw-semibold"><?= (int) $row['quantity_remaining'] ?></td>
                    <td>
                        <div class="freshness-bar mb-1"><div class="fill <?= e($fr['status']) ?>" style="width:<?= $fr['percentage'] ?>%"></div></div>
                        <?= freshnessBadge($fr) ?>
                        <small class="text-muted d-block"><?= $fr['percentage'] ?>%</small>
                    </td>
                    <td><span class="badge badge-<?= $statusClass ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                    <td>
                        <a href="<?= e($base) ?>/batches/view.php?id=<?= (int) $row['id'] ?>" class="btn-icon" title="View"><i class="fas fa-eye"></i></a>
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
