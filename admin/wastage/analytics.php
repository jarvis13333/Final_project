<?php
/**
 * Wastage Analytics (Admin)
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Wastage Analytics';
$pageSubtitle = 'Deep dive into waste patterns and cost drivers.';
$pdo = getDB();

// Most wasted flowers (90 days)
$byFlower = $pdo->query(
    "SELECT f.id, f.flower_name, f.image,
            SUM(w.quantity) AS qty,
            SUM(w.total_cost) AS cost,
            COUNT(w.id) AS incidents
     FROM wastage w
     JOIN flowers f ON f.id = w.flower_id
     WHERE w.created_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
     GROUP BY w.flower_id
     ORDER BY cost DESC
     LIMIT 10"
)->fetchAll();

$byReason = $pdo->query(
    "SELECT reason,
            SUM(quantity) AS qty,
            SUM(total_cost) AS cost,
            COUNT(*) AS incidents
     FROM wastage
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
     GROUP BY reason
     ORDER BY cost DESC"
)->fetchAll();

$daily = $pdo->query(
    "SELECT DATE(created_at) AS d,
            SUM(quantity) AS qty,
            SUM(total_cost) AS cost
     FROM wastage
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY DATE(created_at)
     ORDER BY d ASC"
)->fetchAll();

$dayLabels = [];
$dayQty = [];
$dayCost = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $dayLabels[] = date('d M', strtotime($d));
    $found = null;
    foreach ($daily as $row) {
        if ($row['d'] === $d) {
            $found = $row;
            break;
        }
    }
    $dayQty[] = $found ? (int) $found['qty'] : 0;
    $dayCost[] = $found ? round((float) $found['cost'], 2) : 0;
}

$totalCost90 = array_sum(array_column($byFlower, 'cost'));
$totalQty90 = array_sum(array_column($byFlower, 'qty'));
$topFlower = $byFlower[0] ?? null;
$topReason = $byReason[0] ?? null;

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/wastage/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back to Wastage</a>
        <a href="<?= e(APP_URL) ?>/admin/wastage/create.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Record Wastage</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fas fa-coins"></i></div>
        <div class="kpi-label">Loss (90 days)</div>
        <div class="kpi-value"><?= formatMoney($totalCost90) ?></div>
        <div class="kpi-meta"><?= formatNumber($totalQty90) ?> stems wasted</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon amber"><i class="fas fa-spa"></i></div>
        <div class="kpi-label">Most Wasted Flower</div>
        <div class="kpi-value" style="font-size:1.15rem"><?= e($topFlower['flower_name'] ?? '—') ?></div>
        <div class="kpi-meta"><?= $topFlower ? formatMoney($topFlower['cost']) . ' · ' . formatNumber($topFlower['qty']) . ' stems' : 'No data' ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon gold"><i class="fas fa-tag"></i></div>
        <div class="kpi-label">Top Reason</div>
        <div class="kpi-value" style="font-size:1.15rem"><?= e($topReason['reason'] ?? '—') ?></div>
        <div class="kpi-meta"><?= $topReason ? formatMoney($topReason['cost']) : 'No data' ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fas fa-list"></i></div>
        <div class="kpi-label">Incidents</div>
        <div class="kpi-value"><?= formatNumber(array_sum(array_column($byReason, 'incidents'))) ?></div>
        <div class="kpi-meta">last 90 days</div>
    </div>
</div>

<div class="chart-grid">
    <div class="card-panel">
        <h3 class="card-title">Daily Wastage (30 days)</h3>
        <p class="card-subtitle">Quantity and cost trend</p>
        <div class="chart-wrap"><canvas id="dailyWasteChart"></canvas></div>
    </div>
    <div class="card-panel">
        <h3 class="card-title">Cost by Reason</h3>
        <p class="card-subtitle">Last 90 days</p>
        <div class="chart-wrap"><canvas id="reasonCostChart"></canvas></div>
    </div>
</div>

<div class="two-col">
    <div class="table-panel">
        <div class="table-header">
            <h3>Most Wasted Flowers</h3>
            <span class="text-muted small">90 days</span>
        </div>
        <?php if (empty($byFlower)): ?>
            <?= emptyState('No wastage data', 'Records will appear once wastage is logged.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead>
                    <tr>
                        <th>Flower</th>
                        <th>Qty</th>
                        <th>Cost</th>
                        <th>Incidents</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($byFlower as $row): ?>
                    <tr>
                        <td>
                            <div class="flower-cell">
                                <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                                <span class="name"><?= e($row['flower_name']) ?></span>
                            </div>
                        </td>
                        <td><?= formatNumber($row['qty']) ?></td>
                        <td class="fw-semibold"><?= formatMoney($row['cost']) ?></td>
                        <td><?= (int) $row['incidents'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="table-panel">
        <div class="table-header">
            <h3>By Reason</h3>
            <span class="text-muted small">90 days</span>
        </div>
        <?php if (empty($byReason)): ?>
            <?= emptyState('No reason data', 'Wastage reasons will show here.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead>
                    <tr>
                        <th>Reason</th>
                        <th>Qty</th>
                        <th>Cost</th>
                        <th>Incidents</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($byReason as $row): ?>
                    <tr>
                        <td><span class="badge badge-danger"><?= e($row['reason']) ?></span></td>
                        <td><?= formatNumber($row['qty']) ?></td>
                        <td class="fw-semibold"><?= formatMoney($row['cost']) ?></td>
                        <td><?= (int) $row['incidents'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
new Chart(document.getElementById('dailyWasteChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($dayLabels) ?>,
        datasets: [
            {
                label: 'Qty',
                data: <?= json_encode($dayQty) ?>,
                borderColor: '#7A1C1C',
                backgroundColor: 'rgba(122,28,28,0.12)',
                fill: true,
                tension: 0.35,
                yAxisID: 'y'
            },
            {
                label: 'Cost (RM)',
                data: <?= json_encode($dayCost) ?>,
                borderColor: '#1A330E',
                backgroundColor: 'transparent',
                tension: 0.35,
                yAxisID: 'y1'
            }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: {
            y: { beginAtZero: true, position: 'left', grid: { color: 'rgba(179,142,42,0.28)' } },
            y1: { beginAtZero: true, position: 'right', grid: { display: false } },
            x: { grid: { display: false } }
        }
    }
});

new Chart(document.getElementById('reasonCostChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($byReason, 'reason')) ?>,
        datasets: [{
            data: <?= json_encode(array_map(fn($r) => round((float) $r['cost'], 2), $byReason)) ?>,
            backgroundColor: ['#7A1C1C', '#B38E2A', '#1A330E', '#6E5294', '#3E5234', '#E5DBC3'],
            borderWidth: 2,
            borderColor: '#F9F6EE'
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        cutout: '60%'
    }
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
