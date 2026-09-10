<?php
/**
 * Admin — Batch detail
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pdo = getDB();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT b.*, f.flower_name, f.image, f.shelf_life_days, f.id AS flower_pk,
            s.supplier_name, s.contact_person, s.phone, s.email, s.lead_time_days
     FROM batches b
     JOIN flowers f ON f.id = b.flower_id
     JOIN suppliers s ON s.id = b.supplier_id
     WHERE b.id = ? LIMIT 1"
);
$stmt->execute([$id]);
$batch = $stmt->fetch();

if (!$batch) {
    flash('error', 'Batch not found.');
    header('Location: ' . $base . '/batches/index.php');
    exit;
}

$pageTitle = 'Batch ' . $batch['batch_number'];
$pageSubtitle = $batch['flower_name'];
$fr = calculateFreshness($batch['received_date'], $batch['expiry_date']);

$tx = $pdo->prepare(
    "SELECT t.*, u.name AS user_name
     FROM inventory_transactions t
     LEFT JOIN users u ON u.id = t.created_by
     WHERE t.batch_id = ?
     ORDER BY t.created_at DESC"
);
$tx->execute([$id]);
$transactions = $tx->fetchAll();

$waste = $pdo->prepare(
    "SELECT w.*, u.name AS user_name
     FROM wastage w
     LEFT JOIN users u ON u.id = w.recorded_by
     WHERE w.batch_id = ?
     ORDER BY w.created_at DESC"
);
$waste->execute([$id]);
$wastageRows = $waste->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <?php if (isAdmin()): ?>
            <a href="<?= e(roleBase()) ?>/inventory/adjust.php?flower_id=<?= (int) $batch['flower_id'] ?>&batch_id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-sliders-h me-1"></i>Adjust</a>
        <?php endif; ?>
        <a href="<?= e($base) ?>/batches/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="detail-grid">
    <div class="card-panel">
        <div class="d-flex gap-3 align-items-start mb-3">
            <img src="<?= e(flowerImageUrl($batch['image'])) ?>" alt="" style="width:80px;height:80px;object-fit:cover;border-radius:9999px;border:2px solid rgba(201,162,39,0.5);">
            <div>
                <h3 class="card-title mb-1"><span class="batch-number"><?= e($batch['batch_number']) ?></span></h3>
                <p class="card-subtitle mb-2"><?= e($batch['flower_name']) ?></p>
                <span class="badge badge-<?= $batch['status'] === 'active' ? 'success' : ($batch['status'] === 'expired' || $batch['status'] === 'critical' ? 'danger' : 'warning') ?>">
                    <?= e(ucfirst($batch['status'])) ?>
                </span>
            </div>
        </div>

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>Freshness</strong>
                <?= freshnessBadge($fr) ?>
            </div>
            <div class="freshness-bar-lg">
                <div class="fill <?= e($fr['status']) ?>" style="width:<?= $fr['percentage'] ?>%"></div>
            </div>
            <div class="d-flex justify-content-between mt-2 text-muted small">
                <span><?= $fr['percentage'] ?>%</span>
                <span><?= $fr['remaining_days'] ?> day(s) remaining · <?= $fr['total_days'] ?> day shelf life</span>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-md-4">
                <div class="text-muted small">Received</div>
                <div class="fw-semibold"><?= formatDate($batch['received_date']) ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Expiry</div>
                <div class="fw-semibold"><?= formatDate($batch['expiry_date']) ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Unit Cost</div>
                <div class="fw-semibold"><?= formatMoney($batch['unit_cost']) ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Received Qty</div>
                <div class="fw-semibold"><?= formatNumber($batch['quantity_received']) ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Remaining</div>
                <div class="fw-semibold"><?= formatNumber($batch['quantity_remaining']) ?></div>
            </div>
            <div class="col-6 col-md-4">
                <div class="text-muted small">Batch Value</div>
                <div class="fw-semibold"><?= formatMoney((float) $batch['unit_cost'] * (int) $batch['quantity_remaining']) ?></div>
            </div>
        </div>
    </div>

    <div class="card-panel">
        <h3 class="card-title">Supplier</h3>
        <p class="card-subtitle mb-3"><?= e($batch['supplier_name']) ?></p>
        <div class="row g-3">
            <div class="col-12">
                <div class="text-muted small">Contact</div>
                <div class="fw-semibold"><?= e($batch['contact_person'] ?? '—') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Phone</div>
                <div class="fw-semibold"><?= e($batch['phone'] ?? '—') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Lead Time</div>
                <div class="fw-semibold"><?= (int) $batch['lead_time_days'] ?> days</div>
            </div>
            <div class="col-12">
                <div class="text-muted small">Email</div>
                <div class="fw-semibold"><?= e($batch['email'] ?? '—') ?></div>
            </div>
        </div>
        <?php if (isAdmin()): ?>
            <a href="<?= e(APP_URL) ?>/admin/suppliers/view.php?id=<?= (int) $batch['supplier_id'] ?>" class="btn btn-sm btn-ghost mt-3">View Supplier</a>
        <?php endif; ?>
    </div>
</div>

<div class="table-panel section-gap">
    <div class="table-header">
        <h3>Stock Movement History</h3>
    </div>
    <?php if (empty($transactions)): ?>
        <?= emptyState('No movements', 'No transactions for this batch yet.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Qty</th>
                    <th>Reference</th>
                    <th>Notes</th>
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
                    <td><?= e($t['reference'] ?? '—') ?></td>
                    <td><?= e($t['notes'] ?? '—') ?></td>
                    <td><?= e($t['user_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="table-panel section-gap">
    <div class="table-header">
        <h3>Wastage History</h3>
    </div>
    <?php if (empty($wastageRows)): ?>
        <?= emptyState('No wastage', 'No wastage recorded for this batch.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Qty</th>
                    <th>Reason</th>
                    <th>Cost</th>
                    <th>Notes</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($wastageRows as $w): ?>
                <tr>
                    <td><?= formatDate($w['created_at'], 'd M Y H:i') ?></td>
                    <td><?= (int) $w['quantity'] ?></td>
                    <td><span class="badge badge-danger"><?= e($w['reason']) ?></span></td>
                    <td><?= formatMoney($w['total_cost']) ?></td>
                    <td><?= e($w['notes'] ?? '—') ?></td>
                    <td><?= e($w['user_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
