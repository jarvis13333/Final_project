<?php
/**
 * Admin — Analytics & Performance
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Analytics';
$pageSubtitle = 'Inventory performance, movement trends and financial insight.';
$pdo = getDB();
$currency = getSetting('currency', 'RM');

$dateFrom = trim($_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days')));
$dateTo   = trim($_GET['date_to'] ?? date('Y-m-d'));
$flowerId = (int) ($_GET['flower_id'] ?? 0);
$categoryId = (int) ($_GET['category_id'] ?? 0);
$supplierId = (int) ($_GET['supplier_id'] ?? 0);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $dateFrom = date('Y-m-d', strtotime('-30 days'));
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $dateTo = date('Y-m-d');
}
if ($dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}

$flowers = $pdo->query("SELECT id, flower_name FROM flowers WHERE status='active' ORDER BY flower_name")->fetchAll();
$categories = $pdo->query("SELECT id, category_name FROM categories WHERE status='active' ORDER BY category_name")->fetchAll();
$suppliers = $pdo->query("SELECT id, supplier_name FROM suppliers WHERE status='active' ORDER BY supplier_name")->fetchAll();

/* Shared flower/batch filter joins for period queries */
$txJoin = "FROM inventory_transactions t
           JOIN flowers f ON f.id = t.flower_id
           LEFT JOIN batches b ON b.id = t.batch_id";
$txWhere = ["DATE(t.created_at) BETWEEN ? AND ?"];
$txParams = [$dateFrom, $dateTo];

if ($flowerId > 0) {
    $txWhere[] = 't.flower_id = ?';
    $txParams[] = $flowerId;
}
if ($categoryId > 0) {
    $txWhere[] = 'f.category_id = ?';
    $txParams[] = $categoryId;
}
if ($supplierId > 0) {
    $txWhere[] = 'b.supplier_id = ?';
    $txParams[] = $supplierId;
}
$txWhereSql = implode(' AND ', $txWhere);

/* Current stock (point-in-time, filtered by flower/category/supplier) */
$stockWhere = ["b.quantity_remaining > 0", "b.status IN ('active','expiring','critical')"];
$stockParams = [];
$stockJoin = "FROM batches b JOIN flowers f ON f.id = b.flower_id";
if ($flowerId > 0) {
    $stockWhere[] = 'b.flower_id = ?';
    $stockParams[] = $flowerId;
}
if ($categoryId > 0) {
    $stockWhere[] = 'f.category_id = ?';
    $stockParams[] = $categoryId;
}
if ($supplierId > 0) {
    $stockWhere[] = 'b.supplier_id = ?';
    $stockParams[] = $supplierId;
}
$stockWhereSql = implode(' AND ', $stockWhere);

$stmt = $pdo->prepare("SELECT COALESCE(SUM(b.quantity_remaining),0) {$stockJoin} WHERE {$stockWhereSql}");
$stmt->execute($stockParams);
$currentStock = (int) $stmt->fetchColumn();

/* Period KPIs */
$stmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN t.transaction_type='STOCK_IN' THEN t.quantity ELSE 0 END),0) AS stock_in,
        COALESCE(SUM(CASE WHEN t.transaction_type='STOCK_OUT' THEN t.quantity ELSE 0 END),0) AS stock_out,
        COALESCE(SUM(CASE WHEN t.transaction_type='WASTAGE' THEN t.quantity ELSE 0 END),0) AS wastage_qty
     {$txJoin}
     WHERE {$txWhereSql}"
);
$stmt->execute($txParams);
$kpis = $stmt->fetch() ?: ['stock_in' => 0, 'stock_out' => 0, 'wastage_qty' => 0];

/* Stock movement chart (daily) */
$stmt = $pdo->prepare(
    "SELECT DATE(t.created_at) AS d,
            SUM(CASE WHEN t.transaction_type='STOCK_IN' THEN t.quantity ELSE 0 END) AS stock_in,
            SUM(CASE WHEN t.transaction_type='STOCK_OUT' THEN t.quantity ELSE 0 END) AS stock_out,
            SUM(CASE WHEN t.transaction_type='WASTAGE' THEN t.quantity ELSE 0 END) AS wastage
     {$txJoin}
     WHERE {$txWhereSql}
     GROUP BY DATE(t.created_at)
     ORDER BY d ASC"
);
$stmt->execute($txParams);
$movementRows = $stmt->fetchAll();
$movementByDate = [];
foreach ($movementRows as $m) {
    $movementByDate[$m['d']] = $m;
}

$moveLabels = [];
$moveIn = [];
$moveOut = [];
$moveWaste = [];
$periodStart = new DateTime($dateFrom);
$periodEnd = new DateTime($dateTo);
$daysDiff = (int) $periodStart->diff($periodEnd)->days;
// Cap chart points for readability
$step = $daysDiff > 60 ? (int) ceil($daysDiff / 60) : 1;
for ($i = 0; $i <= $daysDiff; $i += $step) {
    $d = (clone $periodStart)->modify("+{$i} days")->format('Y-m-d');
    $moveLabels[] = date('d M', strtotime($d));
    $found = $movementByDate[$d] ?? null;
    // Aggregate skipped days when stepping
    $inSum = $outSum = $wasteSum = 0;
    for ($j = 0; $j < $step && ($i + $j) <= $daysDiff; $j++) {
        $dj = (clone $periodStart)->modify('+' . ($i + $j) . ' days')->format('Y-m-d');
        if (isset($movementByDate[$dj])) {
            $inSum += (int) $movementByDate[$dj]['stock_in'];
            $outSum += (int) $movementByDate[$dj]['stock_out'];
            $wasteSum += (int) $movementByDate[$dj]['wastage'];
        }
    }
    $moveIn[] = $inSum;
    $moveOut[] = $outSum;
    $moveWaste[] = $wasteSum;
}

/* Wastage by flower bar */
$wasteWhere = ["DATE(w.created_at) BETWEEN ? AND ?"];
$wasteParams = [$dateFrom, $dateTo];
$wasteJoin = "FROM wastage w JOIN flowers f ON f.id = w.flower_id LEFT JOIN batches b ON b.id = w.batch_id";
if ($flowerId > 0) {
    $wasteWhere[] = 'w.flower_id = ?';
    $wasteParams[] = $flowerId;
}
if ($categoryId > 0) {
    $wasteWhere[] = 'f.category_id = ?';
    $wasteParams[] = $categoryId;
}
if ($supplierId > 0) {
    $wasteWhere[] = 'b.supplier_id = ?';
    $wasteParams[] = $supplierId;
}
$wasteWhereSql = implode(' AND ', $wasteWhere);

$stmt = $pdo->prepare(
    "SELECT f.flower_name, COALESCE(SUM(w.quantity),0) AS qty
     {$wasteJoin}
     WHERE {$wasteWhereSql}
     GROUP BY f.id, f.flower_name
     ORDER BY qty DESC
     LIMIT 10"
);
$stmt->execute($wasteParams);
$wasteByFlower = $stmt->fetchAll();
$wasteLabels = array_column($wasteByFlower, 'flower_name');
$wasteQty = array_map('intval', array_column($wasteByFlower, 'qty'));

/* Flower performance */
$txOn = ["DATE(t.created_at) BETWEEN ? AND ?"];
$perfParams = [$dateFrom, $dateTo];
if ($supplierId > 0) {
    $txOn[] = 'EXISTS (SELECT 1 FROM batches bx WHERE bx.id = t.batch_id AND bx.supplier_id = ?)';
    $perfParams[] = $supplierId;
}
$flowerWhere = ["f.status = 'active'"];
if ($flowerId > 0) {
    $flowerWhere[] = 'f.id = ?';
    $perfParams[] = $flowerId;
}
if ($categoryId > 0) {
    $flowerWhere[] = 'f.category_id = ?';
    $perfParams[] = $categoryId;
}
$txOnSql = implode(' AND ', $txOn);
$flowerWhereSql = implode(' AND ', $flowerWhere);

$stmt = $pdo->prepare(
    "SELECT f.id, f.flower_name, f.image, c.category_name,
            COALESCE(SUM(CASE WHEN t.transaction_type='STOCK_OUT' THEN t.quantity ELSE 0 END),0) AS stock_out,
            COALESCE(SUM(CASE WHEN t.transaction_type='WASTAGE' THEN t.quantity ELSE 0 END),0) AS wastage_qty
     FROM flowers f
     JOIN categories c ON c.id = f.category_id
     LEFT JOIN inventory_transactions t ON t.flower_id = f.id AND {$txOnSql}
     WHERE {$flowerWhereSql}
     GROUP BY f.id, f.flower_name, f.image, c.category_name"
);
$stmt->execute($perfParams);
$perfAll = $stmt->fetchAll();

$fastMoving = $perfAll;
usort($fastMoving, fn($a, $b) => (int)$b['stock_out'] <=> (int)$a['stock_out']);
$fastMoving = array_slice($fastMoving, 0, 8);

$slowMoving = $perfAll;
usort($slowMoving, fn($a, $b) => (int)$a['stock_out'] <=> (int)$b['stock_out']);
$slowMoving = array_slice($slowMoving, 0, 8);

$mostWasted = $perfAll;
usort($mostWasted, fn($a, $b) => (int)$b['wastage_qty'] <=> (int)$a['wastage_qty']);
$mostWasted = array_values(array_filter($mostWasted, fn($r) => (int)$r['wastage_qty'] > 0));
$mostWasted = array_slice($mostWasted, 0, 8);

/* Highest value = stock × unit cost */
$hvWhere = ["b.quantity_remaining > 0", "b.status != 'depleted'"];
$hvParams = [];
if ($flowerId > 0) {
    $hvWhere[] = 'f.id = ?';
    $hvParams[] = $flowerId;
}
if ($categoryId > 0) {
    $hvWhere[] = 'f.category_id = ?';
    $hvParams[] = $categoryId;
}
if ($supplierId > 0) {
    $hvWhere[] = 'b.supplier_id = ?';
    $hvParams[] = $supplierId;
}
$hvWhereSql = implode(' AND ', $hvWhere);
$stmt = $pdo->prepare(
    "SELECT f.id, f.flower_name, f.image, c.category_name,
            COALESCE(SUM(b.quantity_remaining),0) AS stock,
            COALESCE(SUM(b.quantity_remaining * b.unit_cost),0) AS inventory_value
     FROM flowers f
     JOIN categories c ON c.id = f.category_id
     JOIN batches b ON b.flower_id = f.id
     WHERE {$hvWhereSql}
     GROUP BY f.id, f.flower_name, f.image, c.category_name
     ORDER BY inventory_value DESC
     LIMIT 8"
);
$stmt->execute($hvParams);
$highestValue = $stmt->fetchAll();

/* Financial */
$stmt = $pdo->prepare("SELECT COALESCE(SUM(b.quantity_remaining * b.unit_cost),0) {$stockJoin} WHERE {$stockWhereSql}");
$stmt->execute($stockParams);
$inventoryValue = (float) $stmt->fetchColumn();

// Purchase cost: STOCK_IN qty * batch unit_cost (fallback flower purchase_price)
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(t.quantity * COALESCE(b.unit_cost, f.purchase_price, 0)),0)
     {$txJoin}
     WHERE {$txWhereSql} AND t.transaction_type = 'STOCK_IN'"
);
$stmt->execute($txParams);
$purchaseCost = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(w.total_cost),0) {$wasteJoin} WHERE {$wasteWhereSql}"
);
$stmt->execute($wasteParams);
$wastageCost = (float) $stmt->fetchColumn();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>" title="From">
            <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>" title="To">
            <select name="flower_id" class="form-select">
                <option value="">All Flowers</option>
                <?php foreach ($flowers as $fl): ?>
                    <option value="<?= (int)$fl['id'] ?>" <?= $flowerId === (int)$fl['id'] ? 'selected' : '' ?>><?= e($fl['flower_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="category_id" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="supplier_id" class="form-select">
                <option value="">All Suppliers</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= $supplierId === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fas fa-boxes-stacked"></i></div>
        <div class="kpi-label">Current Stock</div>
        <div class="kpi-value"><?= formatNumber($currentStock) ?></div>
        <div class="kpi-meta">stems available</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon gold"><i class="fas fa-arrow-down"></i></div>
        <div class="kpi-label">Stock In</div>
        <div class="kpi-value"><?= formatNumber($kpis['stock_in']) ?></div>
        <div class="kpi-meta">period total</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon amber"><i class="fas fa-arrow-up"></i></div>
        <div class="kpi-label">Stock Out</div>
        <div class="kpi-value"><?= formatNumber($kpis['stock_out']) ?></div>
        <div class="kpi-meta">period total</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fas fa-trash-alt"></i></div>
        <div class="kpi-label">Wastage Qty</div>
        <div class="kpi-value"><?= formatNumber($kpis['wastage_qty']) ?></div>
        <div class="kpi-meta">stems wasted</div>
    </div>
</div>

<div class="chart-grid section-gap">
    <div class="card-panel">
        <h3 class="card-title">Stock Movement</h3>
        <p class="card-subtitle"><?= e(formatDate($dateFrom)) ?> – <?= e(formatDate($dateTo)) ?></p>
        <div class="chart-wrap"><canvas id="stockMovementChart"></canvas></div>
    </div>
    <div class="card-panel">
        <h3 class="card-title">Wastage by Flower</h3>
        <p class="card-subtitle">Top flowers by wastage quantity</p>
        <div class="chart-wrap"><canvas id="wastageBarChart"></canvas></div>
    </div>
</div>

<div class="two-col section-gap">
    <div class="table-panel">
        <div class="table-header"><h3>Fast Moving</h3><span class="text-muted small">Most STOCK_OUT</span></div>
        <?php if (empty($fastMoving) || (int)$fastMoving[0]['stock_out'] === 0): ?>
            <?= emptyState('No stock-out data', 'No outbound movements in this period.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead><tr><th>Flower</th><th>Category</th><th>Stock Out</th></tr></thead>
                <tbody>
                <?php foreach ($fastMoving as $row): if ((int)$row['stock_out'] <= 0) continue; ?>
                    <tr>
                        <td>
                            <div class="flower-cell">
                                <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                                <span class="name"><?= e($row['flower_name']) ?></span>
                            </div>
                        </td>
                        <td><?= e($row['category_name']) ?></td>
                        <td class="fw-semibold"><?= formatNumber($row['stock_out']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="table-panel">
        <div class="table-header"><h3>Slow Moving</h3><span class="text-muted small">Least STOCK_OUT</span></div>
        <?php if (empty($slowMoving)): ?>
            <?= emptyState('No data', 'No flowers to compare.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead><tr><th>Flower</th><th>Category</th><th>Stock Out</th></tr></thead>
                <tbody>
                <?php foreach ($slowMoving as $row): ?>
                    <tr>
                        <td>
                            <div class="flower-cell">
                                <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                                <span class="name"><?= e($row['flower_name']) ?></span>
                            </div>
                        </td>
                        <td><?= e($row['category_name']) ?></td>
                        <td><?= formatNumber($row['stock_out']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="two-col section-gap">
    <div class="table-panel">
        <div class="table-header"><h3>Most Wasted</h3></div>
        <?php if (empty($mostWasted)): ?>
            <?= emptyState('No wastage', 'No wastage recorded in this period.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead><tr><th>Flower</th><th>Category</th><th>Wasted</th></tr></thead>
                <tbody>
                <?php foreach ($mostWasted as $row): ?>
                    <tr>
                        <td>
                            <div class="flower-cell">
                                <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                                <span class="name"><?= e($row['flower_name']) ?></span>
                            </div>
                        </td>
                        <td><?= e($row['category_name']) ?></td>
                        <td class="text-danger fw-semibold"><?= formatNumber($row['wastage_qty']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="table-panel">
        <div class="table-header"><h3>Highest Value</h3><span class="text-muted small">Stock × unit cost</span></div>
        <?php if (empty($highestValue)): ?>
            <?= emptyState('No stock value', 'No inventory matching filters.') ?>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table-app">
                <thead><tr><th>Flower</th><th>Stock</th><th>Value</th></tr></thead>
                <tbody>
                <?php foreach ($highestValue as $row): ?>
                    <tr>
                        <td>
                            <div class="flower-cell">
                                <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                                <span class="name"><?= e($row['flower_name']) ?></span>
                            </div>
                        </td>
                        <td><?= formatNumber($row['stock']) ?></td>
                        <td class="fw-semibold"><?= formatMoney($row['inventory_value'], $currency) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="kpi-grid section-gap">
    <div class="kpi-card">
        <div class="kpi-icon green"><i class="fas fa-coins"></i></div>
        <div class="kpi-label">Inventory Value</div>
        <div class="kpi-value"><?= formatMoney($inventoryValue, $currency) ?></div>
        <div class="kpi-meta">current stock value</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon gold"><i class="fas fa-shopping-bag"></i></div>
        <div class="kpi-label">Purchase Cost</div>
        <div class="kpi-value"><?= formatMoney($purchaseCost, $currency) ?></div>
        <div class="kpi-meta">STOCK_IN × unit cost</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon red"><i class="fas fa-money-bill-wave"></i></div>
        <div class="kpi-label">Wastage Cost</div>
        <div class="kpi-value"><?= formatMoney($wastageCost, $currency) ?></div>
        <div class="kpi-meta">period loss</div>
    </div>
</div>

<script>
new Chart(document.getElementById('stockMovementChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($moveLabels) ?>,
        datasets: [
            { label: 'Stock In', data: <?= json_encode($moveIn) ?>, borderColor: '#1A330E', backgroundColor: 'rgba(26,51,14,0.12)', fill: true, tension: 0.35 },
            { label: 'Stock Out', data: <?= json_encode($moveOut) ?>, borderColor: '#B38E2A', backgroundColor: 'transparent', tension: 0.35 },
            { label: 'Wastage', data: <?= json_encode($moveWaste) ?>, borderColor: '#7A1C1C', backgroundColor: 'transparent', tension: 0.35 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true, grid: { color: 'rgba(179,142,42,0.28)' } }, x: { grid: { display: false } } }
    }
});

new Chart(document.getElementById('wastageBarChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($wasteLabels) ?>,
        datasets: [{
            label: 'Wastage qty',
            data: <?= json_encode($wasteQty) ?>,
            backgroundColor: '#7A1C1C',
            borderRadius: 10
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, grid: { color: 'rgba(179,142,42,0.28)' } }, x: { grid: { display: false } } }
    }
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
