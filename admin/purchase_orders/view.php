<?php
/**
 * Purchase Orders — View & status update
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'Invalid purchase order.');
    header('Location: ' . APP_URL . '/admin/purchase_orders/index.php');
    exit;
}

$statuses = ['Draft', 'Ordered', 'Partially Received', 'Received', 'Cancelled'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? 'update_status';
        if ($action === 'update_status') {
            $newStatus = $_POST['status'] ?? '';
            if (!in_array($newStatus, $statuses, true)) {
                $errors[] = 'Invalid status.';
            } else {
                $pdo->prepare('UPDATE purchase_orders SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
                $msg = 'Status updated to ' . $newStatus . '.';
                if ($newStatus === 'Received' || $newStatus === 'Partially Received') {
                    $msg .= ' Remember to Stock In received items separately to create batches.';
                }
                flash('success', $msg);
                header('Location: ' . APP_URL . '/admin/purchase_orders/view.php?id=' . $id);
                exit;
            }
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT po.*, s.supplier_name, s.contact_person, s.phone, s.email, s.lead_time_days,
            u.name AS created_by_name
     FROM purchase_orders po
     JOIN suppliers s ON s.id = po.supplier_id
     LEFT JOIN users u ON u.id = po.created_by
     WHERE po.id = ?"
);
$stmt->execute([$id]);
$po = $stmt->fetch();

if (!$po) {
    flash('error', 'Purchase order not found.');
    header('Location: ' . APP_URL . '/admin/purchase_orders/index.php');
    exit;
}

$items = $pdo->prepare(
    "SELECT poi.*, f.flower_name, f.image, f.shelf_life_days
     FROM purchase_order_items poi
     JOIN flowers f ON f.id = poi.flower_id
     WHERE poi.purchase_order_id = ?
     ORDER BY poi.id ASC"
);
$items->execute([$id]);
$poItems = $items->fetchAll();

$pageTitle = 'PO ' . $po['order_number'];
$pageSubtitle = 'Purchase order details and status.';

$badge = match ($po['status']) {
    'Draft' => 'secondary',
    'Ordered' => 'info',
    'Partially Received' => 'warning',
    'Received' => 'success',
    'Cancelled' => 'danger',
    default => 'secondary',
};

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <?php if ($po['status'] === 'Draft'): ?>
            <a href="<?= e(APP_URL) ?>/admin/purchase_orders/edit.php?id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-pen me-1"></i>Edit</a>
        <?php endif; ?>
        <a href="<?= e(APP_URL) ?>/admin/purchase_orders/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if (in_array($po['status'], ['Ordered', 'Partially Received', 'Received'], true)): ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle me-1"></i>
    When goods arrive, mark this PO as <strong>Received</strong>, then use
    <a href="<?= e(APP_URL) ?>/admin/inventory/stock_in.php">Stock In</a>
    to create batches for each flower. Receiving does not auto-update inventory.
</div>
<?php endif; ?>

<div class="two-col">
    <div class="card-panel">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h3 class="card-title mb-1"><?= e($po['order_number']) ?></h3>
                <p class="card-subtitle mb-0"><?= e($po['supplier_name']) ?></p>
            </div>
            <span class="badge badge-<?= $badge ?>"><?= e($po['status']) ?></span>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="text-muted small">Order Date</div>
                <div class="fw-semibold"><?= formatDate($po['order_date']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Expected Date</div>
                <div class="fw-semibold"><?= formatDate($po['expected_date']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Total Cost</div>
                <div class="fw-semibold"><?= formatMoney($po['total_cost']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Created By</div>
                <div class="fw-semibold"><?= e($po['created_by_name'] ?? '—') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Created At</div>
                <div class="fw-semibold"><?= formatDate($po['created_at'], 'd M Y H:i') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Lead Time</div>
                <div class="fw-semibold"><?= (int) $po['lead_time_days'] ?> days</div>
            </div>
            <div class="col-12">
                <div class="text-muted small">Supplier Contact</div>
                <div class="fw-semibold"><?= e($po['contact_person'] ?? '—') ?> · <?= e($po['phone'] ?? '—') ?></div>
            </div>
        </div>
    </div>

    <div class="card-panel">
        <h3 class="card-title">Update Status</h3>
        <p class="card-subtitle">Progress: Draft → Ordered → Received</p>
        <form method="post" class="needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_status">
            <div class="mb-3">
                <label class="form-label" for="status">Status</label>
                <select name="status" id="status" class="form-select" required>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $po['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i>Update Status</button>
            <?php if ($po['status'] !== 'Received' && $po['status'] !== 'Cancelled'): ?>
                <a href="<?= e(APP_URL) ?>/admin/inventory/stock_in.php" class="btn btn-ghost"><i class="fas fa-box-open me-1"></i>Stock In</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="table-panel section-gap">
    <div class="table-header">
        <h3>Order Items</h3>
        <span class="text-muted small"><?= count($poItems) ?> line(s)</span>
    </div>
    <?php if (empty($poItems)): ?>
        <?= emptyState('No items', 'This purchase order has no line items.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Quantity</th>
                    <th>Unit Cost</th>
                    <th>Subtotal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($poItems as $item): ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($item['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($item['flower_name']) ?></span>
                        </div>
                    </td>
                    <td class="fw-semibold"><?= formatNumber($item['quantity']) ?></td>
                    <td><?= formatMoney($item['unit_cost']) ?></td>
                    <td class="fw-semibold"><?= formatMoney($item['subtotal']) ?></td>
                    <td>
                        <?php if (in_array($po['status'], ['Ordered', 'Partially Received', 'Received'], true)): ?>
                            <a href="<?= e(APP_URL) ?>/admin/inventory/stock_in.php?flower_id=<?= (int) $item['flower_id'] ?>"
                               class="btn btn-sm btn-ghost" title="Stock In this flower">
                                <i class="fas fa-box-open me-1"></i>Stock In
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end fw-semibold">Total</td>
                    <td class="fw-semibold"><?= formatMoney($po['total_cost']) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
