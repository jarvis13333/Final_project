<?php
/**
 * Admin — Flowers list
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Flowers';
$pageSubtitle = 'Manage flower catalog and stock levels.';
$pdo = getDB();

$q = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['category_id'] ?? 0);
$status = $_GET['status'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(f.flower_name LIKE ? OR f.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($categoryId > 0) {
    $where[] = 'f.category_id = ?';
    $params[] = $categoryId;
}
if (in_array($status, ['active', 'inactive'], true)) {
    $where[] = 'f.status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM flowers f WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, $perPage);

$sql = "SELECT f.*, c.category_name,
        COALESCE((
            SELECT SUM(b.quantity_remaining) FROM batches b
            WHERE b.flower_id = f.id
              AND b.quantity_remaining > 0
              AND b.status IN ('active','expiring','critical')
        ), 0) AS stock
        FROM flowers f
        JOIN categories c ON c.id = f.category_id
        WHERE {$whereSql}
        ORDER BY f.flower_name ASC
        LIMIT {$pager['per_page']} OFFSET {$pager['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$flowers = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, category_name FROM categories WHERE status = 'active' ORDER BY category_name")->fetchAll();

$queryParams = array_filter([
    'q' => $q !== '' ? $q : null,
    'category_id' => $categoryId > 0 ? $categoryId : null,
    'status' => $status !== '' ? $status : null,
]);
$baseUrl = APP_URL . '/admin/flowers/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <input type="text" name="q" class="form-control" placeholder="Search flowers…" value="<?= e($q) ?>">
            <select name="category_id" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/categories/index.php" class="btn btn-ghost"><i class="fas fa-tags me-1"></i>Categories</a>
        <a href="<?= e(APP_URL) ?>/admin/flowers/create.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Add Flower</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($flowers)): ?>
        <?= emptyState('No flowers found', 'Try adjusting filters or add a new flower.', APP_URL . '/admin/flowers/create.php', 'Add Flower') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Category</th>
                    <th>Stock</th>
                    <th>Shelf Life</th>
                    <th>Purchase Price</th>
                    <th>Selling Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($flowers as $row): ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($row['flower_name']) ?></span>
                        </div>
                    </td>
                    <td><?= e($row['category_name']) ?></td>
                    <td>
                        <?= formatNumber($row['stock']) ?>
                        <?= stockStatusBadge((int) $row['stock'], (int) $row['minimum_stock']) ?>
                    </td>
                    <td><?= (int) $row['shelf_life_days'] ?> days</td>
                    <td><?= formatMoney($row['purchase_price']) ?></td>
                    <td><?= formatMoney($row['selling_price']) ?></td>
                    <td>
                        <?php if ($row['status'] === 'active'): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns">
                            <a href="<?= e(APP_URL) ?>/admin/flowers/view.php?id=<?= (int) $row['id'] ?>" class="btn-icon" title="View"><i class="fas fa-eye"></i></a>
                            <a href="<?= e(APP_URL) ?>/admin/flowers/edit.php?id=<?= (int) $row['id'] ?>" class="btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
                            <a href="<?= e(APP_URL) ?>/admin/flowers/history.php?flower_id=<?= (int) $row['id'] ?>" class="btn-icon" title="Stock History"><i class="fas fa-history"></i></a>
                            <?php if ($row['status'] === 'active'): ?>
                                <a href="<?= e(APP_URL) ?>/admin/flowers/deactivate.php?id=<?= (int) $row['id'] ?>"
                                   class="btn-icon text-danger"
                                   title="Deactivate"
                                   data-confirm="Deactivate <?= e($row['flower_name']) ?>? It will be hidden from active catalog.">
                                    <i class="fas fa-ban"></i>
                                </a>
                            <?php else: ?>
                                <a href="<?= e(APP_URL) ?>/admin/flowers/deactivate.php?id=<?= (int) $row['id'] ?>&reactivate=1"
                                   class="btn-icon text-success"
                                   title="Reactivate"
                                   data-confirm="Reactivate <?= e($row['flower_name']) ?>?">
                                    <i class="fas fa-check-circle"></i>
                                </a>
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
