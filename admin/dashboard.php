<?php
/**
 * Admin Dashboard
 */
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Flower Stock Overview';
$pageSubtitle = 'Monitor flower inventory, freshness and stock movement.';

$pdo = getDB();
refreshBatchStatuses();

// KPIs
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

$wastageCost = (float) $pdo->query(
    "SELECT COALESCE(SUM(total_cost),0) FROM wastage
     WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
)->fetchColumn();

$inventoryValue = getInventoryValue();

// Stock movement (last 14 days)
$movement = $pdo->query(
    "SELECT DATE(created_at) AS d,
            SUM(CASE WHEN transaction_type='STOCK_IN' THEN quantity ELSE 0 END) AS stock_in,
            SUM(CASE WHEN transaction_type='STOCK_OUT' THEN quantity ELSE 0 END) AS stock_out,
            SUM(CASE WHEN transaction_type='WASTAGE' THEN quantity ELSE 0 END) AS wastage
     FROM inventory_transactions
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
     GROUP BY DATE(created_at)
     ORDER BY d ASC"
)->fetchAll();

$moveLabels = [];
$moveIn = []; $moveOut = []; $moveWaste = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $moveLabels[] = date('d M', strtotime($d));
    $found = null;
    foreach ($movement as $m) {
        if ($m['d'] === $d) { $found = $m; break; }
    }
    $moveIn[] = $found ? (int)$found['stock_in'] : 0;
    $moveOut[] = $found ? (int)$found['stock_out'] : 0;
    $moveWaste[] = $found ? (int)$found['wastage'] : 0;
}

// Freshness distribution
$freshDist = ['fresh' => 0, 'expiring' => 0, 'critical' => 0, 'expired' => 0];
$batchesAll = $pdo->query(
    "SELECT received_date, expiry_date, quantity_remaining FROM batches WHERE quantity_remaining > 0"
)->fetchAll();
foreach ($batchesAll as $b) {
    $f = calculateFreshness($b['received_date'], $b['expiry_date']);
    $freshDist[$f['status']] = ($freshDist[$f['status']] ?? 0) + 1;
}

// Expiring soon table
$expiringRows = $pdo->query(
    "SELECT b.*, f.flower_name, f.image
     FROM batches b JOIN flowers f ON f.id = b.flower_id
     WHERE b.quantity_remaining > 0
       AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
     ORDER BY b.expiry_date ASC LIMIT 8"
)->fetchAll();

// Low stock table
$lowStockRows = $pdo->query(
    "SELECT f.*, c.category_name,
       COALESCE((SELECT SUM(quantity_remaining) FROM batches b
         WHERE b.flower_id=f.id AND b.quantity_remaining>0
         AND b.status IN ('active','expiring','critical')),0) AS stock
     FROM flowers f
     JOIN categories c ON c.id = f.category_id
     WHERE f.status='active'
     HAVING stock < minimum_stock
     ORDER BY stock ASC LIMIT 8"
)->fetchAll();

// Recent activity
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
        <div class="kpi-label">Total Stock</div>
        <div class="kpi-value"><?= formatNumber($totalStock) ?></div>
        <div class="kpi-meta">stems available</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M18 32c0-8 5-12 12-15-3 8-3 12-3 15H18z" fill="#2d5016"/><path d="M18 32c0-8-5-12-12-15 3 8 3 12 3 15h9z" fill="#c9a227"/></svg>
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
        <div class="kpi-meta">batches within 3 days</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><circle cx="18" cy="14" r="5" fill="#c9a227"/><path d="M18 19v10" stroke="#2d5016" stroke-width="1.5"/></svg>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fas fa-trash-alt" aria-hidden="true"></i></div>
        <div class="kpi-label">Wastage Cost</div>
        <div class="kpi-value"><?= formatMoney($wastageCost) ?></div>
        <div class="kpi-meta">this month · Inventory value: <?= formatMoney($inventoryValue) ?></div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M10 26c6-8 10-14 16-20-4 10-8 16-16 20z" fill="#a67a7a"/></svg>
    </div>
</div>

<div class="chart-grid">
    <div class="card-panel">
        <h3 class="card-title">Stock Movement</h3>
        <p class="card-subtitle">Last 14 days — In, Out &amp; Wastage</p>
        <div class="chart-wrap"><canvas id="stockMovementChart"></canvas></div>
    </div>
    <div class="card-panel">
        <h3 class="card-title">Freshness Distribution</h3>
        <p class="card-subtitle">Current batch freshness status</p>
        <div class="chart-wrap"><canvas id="freshnessChart"></canvas></div>
    </div>
</div>

<div class="two-col">
    <div class="table-panel">
        <div class="table-header">
            <h3>Expiring Soon</h3>
            <a href="<?= e(APP_URL) ?>/admin/freshness/index.php" class="btn btn-sm btn-ghost">View All</a>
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
                        <th>Days</th>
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
                        <td><?= (int)$row['quantity_remaining'] ?></td>
                        <td><?= formatDate($row['expiry_date']) ?></td>
                        <td><?= $fr['remaining_days'] ?>d</td>
                        <td><?= freshnessBadge($fr) ?></td>
                        <td><a href="<?= e(APP_URL) ?>/admin/batches/view.php?id=<?= (int)$row['id'] ?>" class="btn-icon" title="View"><i class="fas fa-eye"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="table-panel">
        <div class="table-header">
            <h3>Low Stock</h3>
            <a href="<?= e(APP_URL) ?>/admin/reorder/index.php" class="btn btn-sm btn-ghost">Reorder</a>
        </div>
        <?php if (empty($lowStockRows)): ?>
            <?= emptyState('Stock levels healthy', 'No flowers are below minimum stock.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead>
                    <tr>
                        <th>Flower</th>
                        <th>Stock</th>
                        <th>Min</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($lowStockRows as $row): ?>
                    <tr>
                        <td>
                            <div class="flower-cell">
                                <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                                <span class="name"><?= e($row['flower_name']) ?></span>
                            </div>
                        </td>
                        <td><?= (int)$row['stock'] ?></td>
                        <td><?= (int)$row['minimum_stock'] ?></td>
                        <td><?= stockStatusBadge((int)$row['stock'], (int)$row['minimum_stock']) ?></td>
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
        <h3>Recent Inventory Activity</h3>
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
                    <th>Reference</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recent as $r):
                $typeBadge = match($r['transaction_type']) {
                    'STOCK_IN' => 'success',
                    'STOCK_OUT' => 'info',
                    'WASTAGE' => 'danger',
                    default => 'secondary',
                };
            ?>
                <tr>
                    <td><?= formatDate($r['created_at'], 'd M Y H:i') ?></td>
                    <td><?= e($r['flower_name']) ?></td>
                    <td><span class="badge badge-<?= $typeBadge ?>"><?= e($r['transaction_type']) ?></span></td>
                    <td><?= (int)$r['quantity'] ?></td>
                    <td><?= e($r['reference'] ?? '—') ?></td>
                    <td><?= e($r['user_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
const moveLabels = <?= json_encode($moveLabels) ?>;
const moveIn = <?= json_encode($moveIn) ?>;
const moveOut = <?= json_encode($moveOut) ?>;
const moveWaste = <?= json_encode($moveWaste) ?>;
const freshDist = <?= json_encode(array_values($freshDist)) ?>;

new Chart(document.getElementById('stockMovementChart'), {
    type: 'line',
    data: {
        labels: moveLabels,
        datasets: [
            { label: 'Stock In', data: moveIn, borderColor: '#1A330E', backgroundColor: 'rgba(26,51,14,0.12)', fill: true, tension: 0.35 },
            { label: 'Stock Out', data: moveOut, borderColor: '#B38E2A', backgroundColor: 'transparent', tension: 0.35 },
            { label: 'Wastage', data: moveWaste, borderColor: '#7A1C1C', backgroundColor: 'transparent', tension: 0.35 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true, grid: { color: 'rgba(179,142,42,0.28)' } }, x: { grid: { display: false } } }
    }
});

new Chart(document.getElementById('freshnessChart'), {
    type: 'doughnut',
    data: {
        labels: ['Fresh', 'Expiring Soon', 'Critical', 'Expired'],
        datasets: [{
            data: freshDist,
            backgroundColor: ['#1A330E', '#B38E2A', '#7A1C1C', '#6E5294'],
            borderWidth: 2,
            borderColor: '#F9F6EE'
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        cutout: '65%'
    }
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
