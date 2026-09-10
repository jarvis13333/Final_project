<?php
/**
 * Wastage Records
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Wastage';
$pageSubtitle = 'Track discarded stock, reasons and cost impact.';
$pdo = getDB();

$reasonFilter = $_GET['reason'] ?? '';
$flowerId = (int) ($_GET['flower_id'] ?? 0);
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$reasons = ['Expired', 'Wilted', 'Damaged', 'Over-stocked', 'Customer Return', 'Other'];

$where = ['1=1'];
$params = [];

if ($reasonFilter !== '' && in_array($reasonFilter, $reasons, true)) {
    $where[] = 'w.reason = ?';
    $params[] = $reasonFilter;
}
if ($flowerId > 0) {
    $where[] = 'w.flower_id = ?';
    $params[] = $flowerId;
}
if ($dateFrom !== '') {
    $where[] = 'DATE(w.created_at) >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'DATE(w.created_at) <= ?';
    $params[] = $dateTo;
}

$whereSql = implode(' AND ', $where);

// Month KPIs
$monthCost = (float) $pdo->query(
    "SELECT COALESCE(SUM(total_cost), 0) FROM wastage
     WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
)->fetchColumn();

$monthQty = (int) $pdo->query(
    "SELECT COALESCE(SUM(quantity), 0) FROM wastage
     WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
)->fetchColumn();

$monthInOut = $pdo->query(
    "SELECT
        COALESCE(SUM(CASE WHEN transaction_type = 'STOCK_IN' THEN quantity ELSE 0 END), 0) AS stock_in,
        COALESCE(SUM(CASE WHEN transaction_type = 'STOCK_OUT' THEN quantity ELSE 0 END), 0) AS stock_out
     FROM inventory_transactions
     WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
)->fetch();

$inOutTotal = (int) $monthInOut['stock_in'] + (int) $monthInOut['stock_out'];
$wastageRate = $inOutTotal > 0 ? round(($monthQty / $inOutTotal) * 100, 1) : 0.0;

// Chart: by reason (all time filtered month preferred)
$reasonRows = $pdo->query(
    "SELECT reason, COALESCE(SUM(quantity), 0) AS qty, COALESCE(SUM(total_cost), 0) AS cost
     FROM wastage
     WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
     GROUP BY reason
     ORDER BY qty DESC"
)->fetchAll();

$reasonLabels = [];
$reasonQty = [];
foreach ($reasons as $r) {
    $found = null;
    foreach ($reasonRows as $rr) {
        if ($rr['reason'] === $r) {
            $found = $rr;
            break;
        }
    }
    $reasonLabels[] = $r;
    $reasonQty[] = $found ? (int) $found['qty'] : 0;
}

// Chart: monthly cost last 6 months
$monthlyCostRows = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
            COALESCE(SUM(total_cost), 0) AS cost
     FROM wastage
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY ym
     ORDER BY ym ASC"
)->fetchAll();

$monthLabels = [];
$monthCosts = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-{$i} months"));
    $monthLabels[] = date('M Y', strtotime($ym . '-01'));
    $found = null;
    foreach ($monthlyCostRows as $m) {
        if ($m['ym'] === $ym) {
            $found = $m;
            break;
        }
    }
    $monthCosts[] = $found ? round((float) $found['cost'], 2) : 0;
}

// Top wasted flower (month)
$topWaste = $pdo->query(
    "SELECT f.flower_name, SUM(w.quantity) AS qty, SUM(w.total_cost) AS cost
     FROM wastage w
     JOIN flowers f ON f.id = w.flower_id
     WHERE w.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
     GROUP BY w.flower_id
     ORDER BY cost DESC
     LIMIT 1"
)->fetch();

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM wastage w WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, $perPage);

$stmt = $pdo->prepare(
    "SELECT w.*, f.flower_name, f.image, b.batch_number, u.name AS recorded_by_name
     FROM wastage w
     JOIN flowers f ON f.id = w.flower_id
     JOIN batches b ON b.id = w.batch_id
     LEFT JOIN users u ON u.id = w.recorded_by
     WHERE {$whereSql}
     ORDER BY w.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$flowers = $pdo->query("SELECT id, flower_name FROM flowers ORDER BY flower_name")->fetchAll();

$queryParams = array_filter([
    'reason' => $reasonFilter !== '' ? $reasonFilter : null,
    'flower_id' => $flowerId > 0 ? $flowerId : null,
    'date_from' => $dateFrom !== '' ? $dateFrom : null,
    'date_to' => $dateTo !== '' ? $dateTo : null,
]);
$baseUrl = $base . '/wastage/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="kpi-grid">
    <div class="kpi-card" style="border-color: rgba(201,162,39,0.85); box-shadow: 0 8px 28px rgba(166,122,122,0.14);">
        <div class="kpi-icon red"><i class="fas fa-coins" aria-hidden="true"></i></div>
        <div class="kpi-label">Wastage Cost</div>
        <div class="kpi-value"><?= formatMoney($monthCost) ?></div>
        <div class="kpi-meta">this month</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M10 26c6-8 10-14 16-20-4 10-8 16-16 20z" fill="#a67a7a"/><circle cx="22" cy="12" r="4" fill="#c9a227" opacity="0.7"/></svg>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon amber"><i class="fas fa-trash-alt" aria-hidden="true"></i></div>
        <div class="kpi-label">Wasted Qty</div>
        <div class="kpi-value"><?= formatNumber($monthQty) ?></div>
        <div class="kpi-meta">stems this month</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon gold"><i class="fas fa-percentage" aria-hidden="true"></i></div>
        <div class="kpi-label">Wastage Rate</div>
        <div class="kpi-value"><?= e((string) $wastageRate) ?>%</div>
        <div class="kpi-meta">waste / (in + out)</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fas fa-spa" aria-hidden="true"></i></div>
        <div class="kpi-label">Highest Loss</div>
        <div class="kpi-value" style="font-size:1.15rem"><?= e($topWaste['flower_name'] ?? '—') ?></div>
        <div class="kpi-meta"><?= $topWaste ? formatMoney($topWaste['cost']) . ' · ' . formatNumber($topWaste['qty']) . ' stems' : 'No wastage this month' ?></div>
    </div>
</div>

<div class="chart-grid">
    <div class="card-panel">
        <h3 class="card-title">Wastage by Reason</h3>
        <p class="card-subtitle">This month — quantity by reason</p>
        <div class="chart-wrap"><canvas id="wasteReasonChart"></canvas></div>
    </div>
    <div class="card-panel">
        <h3 class="card-title">Monthly Wastage Cost</h3>
        <p class="card-subtitle">Last 6 months</p>
        <div class="chart-wrap"><canvas id="wasteCostChart"></canvas></div>
    </div>
</div>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <select name="flower_id" class="form-select">
                <option value="">All Flowers</option>
                <?php foreach ($flowers as $f): ?>
                    <option value="<?= (int) $f['id'] ?>" <?= $flowerId === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['flower_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="reason" class="form-select">
                <option value="">All Reasons</option>
                <?php foreach ($reasons as $r): ?>
                    <option value="<?= e($r) ?>" <?= $reasonFilter === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>" title="From">
            <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>" title="To">
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
    <div class="right">
        <?php if (isAdmin()): ?>
            <a href="<?= e(APP_URL) ?>/admin/wastage/analytics.php" class="btn btn-ghost"><i class="fas fa-chart-pie me-1"></i>Analytics</a>
        <?php endif; ?>
        <a href="<?= e($base) ?>/wastage/create.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Record Wastage</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($rows)): ?>
        <?= emptyState('No wastage records', 'Record discarded stock to track loss.', $base . '/wastage/create.php', 'Record Wastage') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Flower</th>
                    <th>Batch</th>
                    <th>Qty</th>
                    <th>Reason</th>
                    <th>Unit Cost</th>
                    <th>Total Cost</th>
                    <th>Recorded By</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= formatDate($row['created_at'], 'd M Y H:i') ?></td>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($row['flower_name']) ?></span>
                        </div>
                    </td>
                    <td>
                        <a href="<?= e($base) ?>/batches/view.php?id=<?= (int) $row['batch_id'] ?>"><?= e($row['batch_number']) ?></a>
                    </td>
                    <td class="fw-semibold"><?= (int) $row['quantity'] ?></td>
                    <td><span class="badge badge-danger"><?= e($row['reason']) ?></span></td>
                    <td><?= formatMoney($row['unit_cost']) ?></td>
                    <td class="fw-semibold"><?= formatMoney($row['total_cost']) ?></td>
                    <td><?= e($row['recorded_by_name'] ?? '—') ?></td>
                    <td><?= e($row['notes'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= renderPagination($pager, $baseUrl) ?>
    <?php endif; ?>
</div>

<script>
new Chart(document.getElementById('wasteReasonChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($reasonLabels) ?>,
        datasets: [{
            data: <?= json_encode($reasonQty) ?>,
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

new Chart(document.getElementById('wasteCostChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($monthLabels) ?>,
        datasets: [{
            label: 'Cost (RM)',
            data: <?= json_encode($monthCosts) ?>,
            backgroundColor: 'rgba(122,28,28,0.75)',
            borderRadius: 10
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(179,142,42,0.28)' } },
            x: { grid: { display: false } }
        }
    }
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
