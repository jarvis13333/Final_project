<?php
/**
 * Admin — Flower detail
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT f.*, c.category_name
     FROM flowers f
     JOIN categories c ON c.id = f.category_id
     WHERE f.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$flower = $stmt->fetch();

if (!$flower) {
    flash('error', 'Flower not found.');
    header('Location: ' . APP_URL . '/admin/flowers/index.php');
    exit;
}

$pageTitle = $flower['flower_name'];
$pageSubtitle = 'Flower details and stock overview.';
$stock = getFlowerStock($id);

$batches = $pdo->prepare(
    "SELECT b.*, s.supplier_name
     FROM batches b
     JOIN suppliers s ON s.id = b.supplier_id
     WHERE b.flower_id = ?
     ORDER BY b.expiry_date ASC, b.id DESC
     LIMIT 20"
);
$batches->execute([$id]);
$batchRows = $batches->fetchAll();

$tx = $pdo->prepare(
    "SELECT t.*, u.name AS user_name, b.batch_number
     FROM inventory_transactions t
     LEFT JOIN users u ON u.id = t.created_by
     LEFT JOIN batches b ON b.id = t.batch_id
     WHERE t.flower_id = ?
     ORDER BY t.created_at DESC
     LIMIT 15"
);
$tx->execute([$id]);
$transactions = $tx->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/flowers/history.php?flower_id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-history me-1"></i>History</a>
        <a href="<?= e(APP_URL) ?>/admin/flowers/edit.php?id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-pen me-1"></i>Edit</a>
        <a href="<?= e(APP_URL) ?>/admin/inventory/stock_in.php?flower_id=<?= $id ?>" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Stock In</a>
    </div>
</div>

<div class="detail-grid">
    <div class="card-panel">
        <div class="d-flex gap-3 align-items-start mb-3">
            <img src="<?= e(flowerImageUrl($flower['image'])) ?>" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:12px;">
            <div>
                <h3 class="card-title mb-1"><?= e($flower['flower_name']) ?></h3>
                <p class="card-subtitle mb-2"><?= e($flower['category_name']) ?></p>
                <?php if ($flower['status'] === 'active'): ?>
                    <span class="badge badge-success">Active</span>
                <?php else: ?>
                    <span class="badge badge-secondary">Inactive</span>
                <?php endif; ?>
                <?= stockStatusBadge($stock, (int) $flower['minimum_stock']) ?>
            </div>
        </div>
        <?php if ($flower['description']): ?>
            <p class="text-muted"><?= e($flower['description']) ?></p>
        <?php endif; ?>
        <div class="row g-3 mt-1">
            <div class="col-6 col-md-4">
                <div class="text-muted small">Current Stock</div>
                <div class="fw-semibold"><?= formatNumber($stock) ?> stems</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Min / Max</div>
                <div class="fw-semibold"><?= (int) $flower['minimum_stock'] ?> / <?= (int) $flower['maximum_stock'] ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Shelf Life</div>
                <div class="fw-semibold"><?= (int) $flower['shelf_life_days'] ?> days</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Temperature</div>
                <div class="fw-semibold"><?= e($flower['recommended_temperature'] ?: '—') ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Purchase Price</div>
                <div class="fw-semibold"><?= formatMoney($flower['purchase_price']) ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Selling Price</div>
                <div class="fw-semibold"><?= formatMoney($flower['selling_price']) ?></div>
            </div>
        </div>
    </div>

    <div class="card-panel">
        <h3 class="card-title">Quick Actions</h3>
        <p class="card-subtitle">Common inventory operations</p>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a href="<?= e(APP_URL) ?>/admin/inventory/stock_in.php?flower_id=<?= $id ?>" class="btn btn-primary btn-sm">Stock In</a>
            <a href="<?= e(APP_URL) ?>/admin/inventory/stock_out.php?flower_id=<?= $id ?>" class="btn btn-ghost btn-sm">Stock Out</a>
            <a href="<?= e(APP_URL) ?>/admin/inventory/adjust.php?flower_id=<?= $id ?>" class="btn btn-ghost btn-sm">Adjust</a>
            <a href="<?= e(APP_URL) ?>/admin/batches/index.php?flower_id=<?= $id ?>" class="btn btn-ghost btn-sm">View Batches</a>
        </div>
    </div>
</div>

<div class="table-panel section-gap">
    <div class="table-header">
        <h3>Batches</h3>
        <a href="<?= e(APP_URL) ?>/admin/batches/index.php?flower_id=<?= $id ?>" class="btn btn-sm btn-ghost">View All</a>
    </div>
    <?php if (empty($batchRows)): ?>
        <?= emptyState('No batches', 'Stock in this flower to create the first batch.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Batch</th>
                    <th>Supplier</th>
                    <th>Received</th>
                    <th>Expiry</th>
                    <th>Remaining</th>
                    <th>Freshness</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($batchRows as $b):
                $fr = calculateFreshness($b['received_date'], $b['expiry_date']);
            ?>
                <tr>
                    <td><?= e($b['batch_number']) ?></td>
                    <td><?= e($b['supplier_name']) ?></td>
                    <td><?= formatDate($b['received_date']) ?></td>
                    <td><?= formatDate($b['expiry_date']) ?></td>
                    <td><?= (int) $b['quantity_remaining'] ?> / <?= (int) $b['quantity_received'] ?></td>
                    <td>
                        <div class="freshness-bar"><div class="fill <?= e($fr['status']) ?>" style="width:<?= $fr['percentage'] ?>%"></div></div>
                        <?= freshnessBadge($fr) ?>
                    </td>
                    <td><span class="badge badge-<?= $b['status'] === 'active' ? 'success' : ($b['status'] === 'expired' || $b['status'] === 'critical' ? 'danger' : 'warning') ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                    <td><a href="<?= e(APP_URL) ?>/admin/batches/view.php?id=<?= (int) $b['id'] ?>" class="btn-icon"><i class="fas fa-eye"></i></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="table-panel section-gap">
    <div class="table-header">
        <h3>Recent Transactions</h3>
        <a href="<?= e(APP_URL) ?>/admin/flowers/history.php?flower_id=<?= $id ?>" class="btn btn-sm btn-ghost">Full History</a>
    </div>
    <?php if (empty($transactions)): ?>
        <?= emptyState('No transactions', 'Inventory movements will appear here.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Qty</th>
                    <th>Batch</th>
                    <th>Reference</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($transactions as $t):
                $typeBadge = match ($t['transaction_type']) {
                    'STOCK_IN' => 'success',
                    'STOCK_OUT' => 'info',
                    'WASTAGE' => 'danger',
                    default => 'secondary',
                };
            ?>
                <tr>
                    <td><?= formatDate($t['created_at'], 'd M Y H:i') ?></td>
                    <td><span class="badge badge-<?= $typeBadge ?>"><?= e($t['transaction_type']) ?></span></td>
                    <td><?= (int) $t['quantity'] ?></td>
                    <td><?= e($t['batch_number'] ?? '—') ?></td>
                    <td><?= e($t['reference'] ?? '—') ?></td>
                    <td><?= e($t['user_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
