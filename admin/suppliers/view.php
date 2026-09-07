<?php
/**
 * Admin — Supplier detail
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    flash('error', 'Supplier not found.');
    header('Location: ' . APP_URL . '/admin/suppliers/index.php');
    exit;
}

$pageTitle = $supplier['supplier_name'];
$pageSubtitle = 'Supplier profile and purchase history.';

$stats = $pdo->prepare(
    "SELECT
        COUNT(*) AS batch_count,
        COALESCE(SUM(quantity_received * unit_cost), 0) AS total_purchase_value,
        COALESCE(AVG(unit_cost), 0) AS avg_unit_cost,
        COALESCE(SUM(quantity_received), 0) AS total_qty
     FROM batches WHERE supplier_id = ?"
);
$stats->execute([$id]);
$stat = $stats->fetch();

$batches = $pdo->prepare(
    "SELECT b.*, f.flower_name, f.image
     FROM batches b
     JOIN flowers f ON f.id = b.flower_id
     WHERE b.supplier_id = ?
     ORDER BY b.received_date DESC
     LIMIT 20"
);
$batches->execute([$id]);
$batchRows = $batches->fetchAll();

$orders = $pdo->prepare(
    "SELECT * FROM purchase_orders WHERE supplier_id = ? ORDER BY order_date DESC LIMIT 10"
);
$orders->execute([$id]);
$poRows = $orders->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/suppliers/edit.php?id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-pen me-1"></i>Edit</a>
        <a href="<?= e(APP_URL) ?>/admin/suppliers/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fas fa-layer-group"></i></div>
        <div class="kpi-label">Batches Received</div>
        <div class="kpi-value"><?= formatNumber($stat['batch_count']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon amber"><i class="fas fa-seedling"></i></div>
        <div class="kpi-label">Total Quantity</div>
        <div class="kpi-value"><?= formatNumber($stat['total_qty']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon gold"><i class="fas fa-coins"></i></div>
        <div class="kpi-label">Avg Unit Cost</div>
        <div class="kpi-value"><?= formatMoney($stat['avg_unit_cost']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fas fa-file-invoice-dollar"></i></div>
        <div class="kpi-label">Total Purchase Value</div>
        <div class="kpi-value"><?= formatMoney($stat['total_purchase_value']) ?></div>
    </div>
</div>

<div class="detail-grid">
    <div class="card-panel">
        <h3 class="card-title">Contact Information</h3>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="text-muted small">Contact Person</div>
                <div class="fw-semibold"><?= e($supplier['contact_person'] ?? '—') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Phone</div>
                <div class="fw-semibold"><?= e($supplier['phone'] ?? '—') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Email</div>
                <div class="fw-semibold"><?= e($supplier['email'] ?? '—') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Lead Time</div>
                <div class="fw-semibold"><?= (int) $supplier['lead_time_days'] ?> days</div>
            </div>
            <div class="col-12">
                <div class="text-muted small">Address</div>
                <div class="fw-semibold"><?= e($supplier['address'] ?? '—') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Status</div>
                <?php if ($supplier['status'] === 'active'): ?>
                    <span class="badge badge-success">Active</span>
                <?php else: ?>
                    <span class="badge badge-secondary">Inactive</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card-panel">
        <h3 class="card-title">Purchase Orders</h3>
        <p class="card-subtitle">Recent POs from this supplier</p>
        <?php if (empty($poRows)): ?>
            <p class="text-muted mt-3 mb-0">No purchase orders yet.</p>
        <?php else: ?>
        <div class="table-responsive mt-3">
            <table class="table-app">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($poRows as $po): ?>
                    <tr>
                        <td><?= e($po['order_number']) ?></td>
                        <td><?= formatDate($po['order_date']) ?></td>
                        <td><span class="badge badge-info"><?= e($po['status']) ?></span></td>
                        <td><?= formatMoney($po['total_cost']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="table-panel section-gap">
    <div class="table-header">
        <h3>Batch Purchase History</h3>
    </div>
    <?php if (empty($batchRows)): ?>
        <?= emptyState('No batches', 'No stock has been received from this supplier yet.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Batch</th>
                    <th>Received</th>
                    <th>Qty</th>
                    <th>Unit Cost</th>
                    <th>Value</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($batchRows as $b): ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($b['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($b['flower_name']) ?></span>
                        </div>
                    </td>
                    <td><?= e($b['batch_number']) ?></td>
                    <td><?= formatDate($b['received_date']) ?></td>
                    <td><?= (int) $b['quantity_received'] ?></td>
                    <td><?= formatMoney($b['unit_cost']) ?></td>
                    <td><?= formatMoney((float) $b['unit_cost'] * (int) $b['quantity_received']) ?></td>
                    <td><a href="<?= e(APP_URL) ?>/admin/batches/view.php?id=<?= (int) $b['id'] ?>" class="btn-icon"><i class="fas fa-eye"></i></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
