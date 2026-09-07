<?php
/**
 * Purchase Orders — List
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Purchase Orders';
$pageSubtitle = 'Create and track supplier purchase orders.';
$pdo = getDB();

$status = $_GET['status'] ?? '';
$supplierId = (int) ($_GET['supplier_id'] ?? 0);
$q = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$statuses = ['Draft', 'Ordered', 'Partially Received', 'Received', 'Cancelled'];

$where = ['1=1'];
$params = [];

if ($status !== '' && in_array($status, $statuses, true)) {
    $where[] = 'po.status = ?';
    $params[] = $status;
}
if ($supplierId > 0) {
    $where[] = 'po.supplier_id = ?';
    $params[] = $supplierId;
}
if ($q !== '') {
    $where[] = 'po.order_number LIKE ?';
    $params[] = '%' . $q . '%';
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM purchase_orders po WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, $perPage);

$stmt = $pdo->prepare(
    "SELECT po.*, s.supplier_name, u.name AS created_by_name
     FROM purchase_orders po
     JOIN suppliers s ON s.id = po.supplier_id
     LEFT JOIN users u ON u.id = po.created_by
     WHERE {$whereSql}
     ORDER BY po.order_date DESC, po.id DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers WHERE status = 'active' ORDER BY supplier_name")->fetchAll();

$queryParams = array_filter([
    'status' => $status !== '' ? $status : null,
    'supplier_id' => $supplierId > 0 ? $supplierId : null,
    'q' => $q !== '' ? $q : null,
]);
$baseUrl = APP_URL . '/admin/purchase_orders/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <input type="text" name="q" class="form-control" placeholder="Order #…" value="<?= e($q) ?>">
            <select name="supplier_id" class="form-select">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= $supplierId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/reorder/index.php" class="btn btn-ghost"><i class="fas fa-lightbulb me-1"></i>Smart Reorder</a>
        <a href="<?= e(APP_URL) ?>/admin/purchase_orders/create.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>New Purchase Order</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($rows)): ?>
        <?= emptyState('No purchase orders', 'Create a purchase order from Smart Reorder or manually.', APP_URL . '/admin/purchase_orders/create.php', 'New Purchase Order') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Supplier</th>
                    <th>Order Date</th>
                    <th>Expected</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Created By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row):
                $badge = match ($row['status']) {
                    'Draft' => 'secondary',
                    'Ordered' => 'info',
                    'Partially Received' => 'warning',
                    'Received' => 'success',
                    'Cancelled' => 'danger',
                    default => 'secondary',
                };
            ?>
                <tr>
                    <td class="fw-semibold"><?= e($row['order_number']) ?></td>
                    <td><?= e($row['supplier_name']) ?></td>
                    <td><?= formatDate($row['order_date']) ?></td>
                    <td><?= formatDate($row['expected_date']) ?></td>
                    <td><span class="badge badge-<?= $badge ?>"><?= e($row['status']) ?></span></td>
                    <td class="fw-semibold"><?= formatMoney($row['total_cost']) ?></td>
                    <td><?= e($row['created_by_name'] ?? '—') ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="<?= e(APP_URL) ?>/admin/purchase_orders/view.php?id=<?= (int) $row['id'] ?>" class="btn-icon" title="View"><i class="fas fa-eye"></i></a>
                            <?php if ($row['status'] === 'Draft'): ?>
                                <a href="<?= e(APP_URL) ?>/admin/purchase_orders/edit.php?id=<?= (int) $row['id'] ?>" class="btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
                            <?php endif; ?>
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
