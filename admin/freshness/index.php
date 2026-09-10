<?php
/**
 * Freshness Monitoring
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Freshness Tracking';
$pageSubtitle = 'Monitor batch freshness and act before flowers expire.';
$bodyClass = 'page-freshness';
$pdo = getDB();
refreshBatchStatuses();

$statusFilter = $_GET['status'] ?? '';
$flowerId = (int) ($_GET['flower_id'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

// Load batches with remaining qty for KPI + table
$allBatches = $pdo->query(
    "SELECT b.*, f.flower_name, f.image, s.supplier_name
     FROM batches b
     JOIN flowers f ON f.id = b.flower_id
     JOIN suppliers s ON s.id = b.supplier_id
     WHERE b.quantity_remaining > 0
     ORDER BY b.expiry_date ASC, b.id DESC"
)->fetchAll();

$kpi = ['fresh' => 0, 'expiring' => 0, 'critical' => 0, 'expired' => 0];
$enriched = [];
foreach ($allBatches as $batch) {
    $fr = calculateFreshness($batch['received_date'], $batch['expiry_date']);
    $batch['_freshness'] = $fr;
    $kpi[$fr['status']] = ($kpi[$fr['status']] ?? 0) + 1;
    $enriched[] = $batch;
}

// Filter
$filtered = array_values(array_filter($enriched, function ($b) use ($statusFilter, $flowerId) {
    if ($statusFilter !== '' && $b['_freshness']['status'] !== $statusFilter) {
        return false;
    }
    if ($flowerId > 0 && (int) $b['flower_id'] !== $flowerId) {
        return false;
    }
    return true;
}));

$total = count($filtered);
$pager = paginate($total, $page, $perPage);
$rows = array_slice($filtered, $pager['offset'], $pager['per_page']);

$alertBatches = array_values(array_filter($enriched, function ($b) {
    return in_array($b['_freshness']['status'], ['expiring', 'critical', 'expired'], true);
}));
$alertBatches = array_slice($alertBatches, 0, 8);

$flowers = $pdo->query("SELECT id, flower_name FROM flowers WHERE status = 'active' ORDER BY flower_name")->fetchAll();

$queryParams = array_filter([
    'status' => $statusFilter !== '' ? $statusFilter : null,
    'flower_id' => $flowerId > 0 ? $flowerId : null,
]);
$baseUrl = $base . '/freshness/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="botanical-rule" aria-hidden="true">
    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M16 28c0-8 4-12 10-15-3 8-3 12-3 15H16z" fill="#2d5016" opacity="0.7"/>
        <path d="M16 28c0-8-4-12-10-15 3 8 3 12 3 15h7z" fill="#c9a227" opacity="0.65"/>
        <circle cx="16" cy="12" r="3" fill="#8b6db5" opacity="0.5"/>
    </svg>
</div>

<div class="kpi-grid">
    <a href="?status=fresh" class="kpi-card text-decoration-none">
        <div class="kpi-icon green"><i class="fas fa-leaf" aria-hidden="true"></i></div>
        <div class="kpi-label">Fresh</div>
        <div class="kpi-value"><?= formatNumber($kpi['fresh']) ?></div>
        <div class="kpi-meta">batches with stock</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M18 32c0-8 5-12 12-15-3 8-3 12-3 15H18z" fill="#2d5016"/></svg>
    </a>
    <a href="?status=expiring" class="kpi-card text-decoration-none">
        <div class="kpi-icon gold"><i class="fas fa-clock" aria-hidden="true"></i></div>
        <div class="kpi-label">Expiring Soon</div>
        <div class="kpi-value"><?= formatNumber($kpi['expiring']) ?></div>
        <div class="kpi-meta">act soon</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><circle cx="18" cy="14" r="5" fill="#c9a227"/></svg>
    </a>
    <a href="?status=critical" class="kpi-card text-decoration-none">
        <div class="kpi-icon amber"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></div>
        <div class="kpi-label">Critical</div>
        <div class="kpi-value"><?= formatNumber($kpi['critical']) ?></div>
        <div class="kpi-meta">priority use</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M10 26c6-8 10-14 16-20-4 10-8 16-16 20z" fill="#a67a7a"/></svg>
    </a>
    <a href="?status=expired" class="kpi-card text-decoration-none">
        <div class="kpi-icon wisteria"><i class="fas fa-times-circle" aria-hidden="true"></i></div>
        <div class="kpi-label">Expired</div>
        <div class="kpi-value"><?= formatNumber($kpi['expired']) ?></div>
        <div class="kpi-meta">record wastage</div>
        <svg class="kpi-ornament" viewBox="0 0 36 36" fill="none" aria-hidden="true"><circle cx="18" cy="16" r="6" fill="#8b6db5" opacity="0.7"/></svg>
    </a>
</div>

<?php if (!empty($alertBatches)): ?>
<div class="table-panel section-gap">
    <div class="table-header">
        <h3><i class="fas fa-bell me-2 text-warning"></i>Freshness Alerts</h3>
        <a href="<?= e($base) ?>/wastage/create.php" class="btn btn-sm btn-ghost">Record Wastage</a>
    </div>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Batch</th>
                    <th>Remaining</th>
                    <th>Expiry</th>
                    <th>Days Left</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($alertBatches as $a):
                $fr = $a['_freshness'];
            ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($a['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($a['flower_name']) ?></span>
                        </div>
                    </td>
                    <td><?= e($a['batch_number']) ?></td>
                    <td><?= (int) $a['quantity_remaining'] ?></td>
                    <td><?= formatDate($a['expiry_date']) ?></td>
                    <td><?= $fr['remaining_days'] ?>d</td>
                    <td><?= freshnessBadge($fr) ?></td>
                    <td>
                        <a href="<?= e($base) ?>/batches/view.php?id=<?= (int) $a['id'] ?>" class="btn-icon" title="View"><i class="fas fa-eye"></i></a>
                        <?php if ($fr['status'] === 'expired'): ?>
                            <a href="<?= e($base) ?>/wastage/create.php?flower_id=<?= (int) $a['flower_id'] ?>&batch_id=<?= (int) $a['id'] ?>" class="btn-icon" title="Record Wastage"><i class="fas fa-trash-alt"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <select name="flower_id" class="form-select">
                <option value="">All Flowers</option>
                <?php foreach ($flowers as $f): ?>
                    <option value="<?= (int) $f['id'] ?>" <?= $flowerId === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['flower_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-select">
                <option value="">All Freshness</option>
                <?php foreach (['fresh' => 'Fresh', 'expiring' => 'Expiring Soon', 'critical' => 'Critical', 'expired' => 'Expired'] as $k => $lab): ?>
                    <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
            <?php if ($statusFilter || $flowerId): ?>
                <a href="<?= e($base) ?>/freshness/index.php" class="btn btn-ghost">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="table-panel">
    <div class="table-header">
        <h3>All Batches with Stock</h3>
        <span class="text-muted small"><?= formatNumber($total) ?> batch(es)</span>
    </div>
    <?php if (empty($rows)): ?>
        <?= emptyState('No batches found', 'Try adjusting filters or receive new stock.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Flower</th>
                    <th>Batch</th>
                    <th>Supplier</th>
                    <th>Received</th>
                    <th>Expiry</th>
                    <th>Remaining</th>
                    <th>Freshness</th>
                    <th>Days Left</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row):
                $fr = $row['_freshness'];
            ?>
                <tr>
                    <td>
                        <div class="flower-cell">
                            <img src="<?= e(flowerImageUrl($row['image'])) ?>" class="flower-thumb" alt="">
                            <span class="name"><?= e($row['flower_name']) ?></span>
                        </div>
                    </td>
                    <td><span class="batch-number"><?= e($row['batch_number']) ?></span></td>
                    <td><?= e($row['supplier_name']) ?></td>
                    <td><?= formatDate($row['received_date']) ?></td>
                    <td><?= formatDate($row['expiry_date']) ?></td>
                    <td class="fw-semibold"><?= (int) $row['quantity_remaining'] ?></td>
                    <td>
                        <?php
                        $ringColor = match ($fr['status']) {
                            'fresh' => '#1A330E',
                            'expiring' => '#B38E2A',
                            'critical' => '#7A1C1C',
                            default => '#6E5294',
                        };
                        ?>
                        <div class="d-flex align-items-center gap-3">
                            <div class="freshness-ring" style="--pct: <?= (float) $fr['percentage'] ?>; --ring-color: <?= e($ringColor) ?>;" aria-label="Freshness <?= e((string) $fr['percentage']) ?> percent">
                                <span><?= e((string) $fr['percentage']) ?>%</span>
                            </div>
                            <div>
                                <div class="freshness-bar mb-1"><div class="fill <?= e($fr['status']) ?>" style="width:<?= $fr['percentage'] ?>%"></div></div>
                                <?= freshnessBadge($fr) ?>
                            </div>
                        </div>
                    </td>
                    <td><?= $fr['remaining_days'] ?>d</td>
                    <td>
                        <a href="<?= e($base) ?>/batches/view.php?id=<?= (int) $row['id'] ?>" class="btn-icon" title="View batch"><i class="fas fa-eye"></i></a>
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
