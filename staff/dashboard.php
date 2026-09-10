<?php
/**
 * Staff Dashboard — simplified KPI overview
 */
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole(['staff', 'admin']);

$pageTitle = 'Flower Stock Overview';
$pageSubtitle = 'Your daily stock and freshness overview.';
$pdo = getDB();
refreshBatchStatuses();
$base = roleBase();

$totalStock = (int) $pdo->query(
    "SELECT COALESCE(SUM(quantity_remaining),0) FROM batches
     WHERE quantity_remaining > 0 AND status IN ('active','expiring','critical')"
)->fetchColumn();

$lowStock = (int) $pdo->query(
    "SELECT COUNT(*) FROM (
        SELECT f.id, f.minimum_stock,
          COALESCE((SELECT SUM(quantity_remaining) FROM batches b
            WHERE b.flower_id=f.id AND b.quantity_remaining>0
            AND b.status IN ('active','expiring','critical')),0) AS stock
        FROM flowers f WHERE f.status='active'
        HAVING stock < minimum_stock
     ) t"
)->fetchColumn();

$expiringSoon = (int) $pdo->query(
    "SELECT COUNT(*) FROM batches
     WHERE quantity_remaining > 0
       AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)"
)->fetchColumn();

$todayOut = (int) $pdo->query(
    "SELECT COALESCE(SUM(quantity),0) FROM inventory_transactions
     WHERE transaction_type = 'STOCK_OUT' AND DATE(created_at) = CURDATE()"
)->fetchColumn();

$expiringRows = $pdo->query(
    "SELECT b.*, f.flower_name, f.image
     FROM batches b JOIN flowers f ON f.id = b.flower_id
     WHERE b.quantity_remaining > 0
       AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
     ORDER BY b.expiry_date ASC LIMIT 8"
)->fetchAll();

$recent = $pdo->query(
    "SELECT t.*, f.flower_name, u.name AS user_name
     FROM inventory_transactions t
     JOIN flowers f ON f.id = t.flower_id
     LEFT JOIN users u ON u.id = t.created_by
     ORDER BY t.created_at DESC LIMIT 8"
)->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="botanical-rule" aria-hidden="true">
    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M16 28c0-8 4-12 10-15-3 8-3 12-3 15H16z" fill="#2d5016" opacity="0.7"/>
        <path d="M16 28c0-8-4-12-10-15 3 8 3 12 3 15h7z" fill="#c9a227" opacity="0.65"/>
        <circle cx="16" cy="12" r="3" fill="#8b6db5" opacity="0.5"/>
    </svg>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fas fa-boxes-stacked" aria-hidden="true"></i></div>
        <div class="kpi-label">Current Stock</div>
        <div class="kpi-value"><?= formatNumber($totalStock) ?></div>
        <div class="kpi-meta">stems available</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M18 32c0-8 5-12 12-15-3 8-3 12-3 15H18z" fill="#2d5016"/></svg>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon amber"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></div>
        <div class="kpi-label">Low Stock</div>
        <div class="kpi-value"><?= formatNumber($lowStock) ?></div>
        <div class="kpi-meta">items below minimum</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M6 28c8-4 14-10 18-18-2 10-6 16-18 18z" fill="#c9a227"/></svg>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon gold"><i class="fas fa-clock" aria-hidden="true"></i></div>
        <div class="kpi-label">Expiring Soon</div>
        <div class="kpi-value"><?= formatNumber($expiringSoon) ?></div>
        <div class="kpi-meta">within 3 days</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><circle cx="18" cy="14" r="5" fill="#c9a227"/></svg>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fas fa-arrow-up" aria-hidden="true"></i></div>
        <div class="kpi-label">Stock Out Today</div>
        <div class="kpi-value"><?= formatNumber($todayOut) ?></div>
        <div class="kpi-meta">stems issued today</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M10 26c6-8 10-14 16-20-4 10-8 16-16 20z" fill="#a67a7a"/></svg>
    </div>
</div>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e($base) ?>/inventory/stock_in.php" class="btn btn-primary"><i class="fas fa-arrow-down me-1"></i>Stock In</a>
        <a href="<?= e($base) ?>/inventory/stock_out.php" class="btn btn-ghost"><i class="fas fa-arrow-up me-1"></i>Stock Out</a>
        <a href="<?= e($base) ?>/batches/index.php" class="btn btn-ghost"><i class="fas fa-layer-group me-1"></i>Batches</a>
    </div>
</div>

<div class="two-col">
    <div class="table-panel">
        <div class="table-header">
            <h3>Expiring Soon</h3>
            <a href="<?= e($base) ?>/batches/index.php?status=expiring" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <?php if (empty($expiringRows)): ?>
            <?= emptyState('No expiring batches', 'All batches are within safe freshness range.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead>
                    <tr>
                        <th>Flower</th>
                        <th>Batch</th>
                        <th>Qty</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($expiringRows as $row):
                    $fr = calculateFreshness($row['received_date'], $row['expiry_date']);
                ?>
                    <tr>
                        <td>
                            <div class="flower-cell">
                                <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                                <span class="name"><?= e($row['flower_name']) ?></span>
                            </div>
                        </td>
                        <td><?= e($row['batch_number']) ?></td>
                        <td><?= (int) $row['quantity_remaining'] ?></td>
                        <td><?= formatDate($row['expiry_date']) ?></td>
                        <td><?= freshnessBadge($fr) ?></td>
                        <td><a href="<?= e($base) ?>/batches/view.php?id=<?= (int) $row['id'] ?>" class="btn-icon"><i class="fas fa-eye"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="table-panel">
        <div class="table-header">
            <h3>Recent Activity</h3>
        </div>
        <?php if (empty($recent)): ?>
            <?= emptyState('No activity yet', 'Stock movements will appear here.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Flower</th>
                        <th>Type</th>
                        <th>Qty</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $r):
                    $typeBadge = match ($r['transaction_type']) {
                        'STOCK_IN' => 'success',
                        'STOCK_OUT' => 'info',
                        'WASTAGE' => 'danger',
                        default => 'secondary',
                    };
                ?>
                    <tr>
                        <td><?= formatDate($r['created_at'], 'd M H:i') ?></td>
                        <td><?= e($r['flower_name']) ?></td>
                        <td><span class="badge badge-<?= $typeBadge ?>"><?= e($r['transaction_type']) ?></span></td>
                        <td><?= (int) $r['quantity'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
