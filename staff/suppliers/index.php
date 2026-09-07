<?php
/**
 * Staff — Suppliers (read-only)
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Suppliers';
$pageSubtitle = 'View flower suppliers and lead times.';
$pdo = getDB();

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? 'active';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(supplier_name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($status, ['active', 'inactive'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM suppliers WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, $perPage);

$stmt = $pdo->prepare(
    "SELECT * FROM suppliers WHERE {$whereSql}
     ORDER BY supplier_name ASC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

$queryParams = array_filter([
    'q' => $q !== '' ? $q : null,
    'status' => $status !== '' ? $status : null,
]);
$baseUrl = APP_URL . '/staff/suppliers/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <input type="text" name="q" class="form-control" placeholder="Search suppliers…" value="<?= e($q) ?>">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($suppliers)): ?>
        <?= emptyState('No suppliers found', 'Ask an admin to add suppliers.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Contact</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Lead Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td class="fw-semibold"><?= e($s['supplier_name']) ?></td>
                    <td><?= e($s['contact_person'] ?? '—') ?></td>
                    <td><?= e($s['phone'] ?? '—') ?></td>
                    <td><?= e($s['email'] ?? '—') ?></td>
                    <td><?= (int) $s['lead_time_days'] ?> days</td>
                    <td>
                        <?php if ($s['status'] === 'active'): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Inactive</span>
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
