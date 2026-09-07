<?php
/**
 * Admin — Flower stock history
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$flowerId = (int) ($_GET['flower_id'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$stmt = $pdo->prepare('SELECT id, flower_name, image FROM flowers WHERE id = ? LIMIT 1');
$stmt->execute([$flowerId]);
$flower = $stmt->fetch();

if (!$flower) {
    flash('error', 'Flower not found.');
    header('Location: ' . APP_URL . '/admin/flowers/index.php');
    exit;
}

$pageTitle = 'Stock History';
$pageSubtitle = $flower['flower_name'];

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM inventory_transactions WHERE flower_id = ?');
$countStmt->execute([$flowerId]);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, $perPage);

$tx = $pdo->prepare(
    "SELECT t.*, u.name AS user_name, b.batch_number
     FROM inventory_transactions t
     LEFT JOIN users u ON u.id = t.created_by
     LEFT JOIN batches b ON b.id = t.batch_id
     WHERE t.flower_id = ?
     ORDER BY t.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$tx->execute([$flowerId]);
$rows = $tx->fetchAll();

$baseUrl = APP_URL . '/admin/flowers/history.php?flower_id=' . $flowerId;

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left">
        <div class="flower-cell">
            <img src="<?= e(flowerImageUrl($flower['image'])) ?>" class="flower-thumb" alt="">
            <span class="name"><?= e($flower['flower_name']) ?></span>
        </div>
    </div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/flowers/view.php?id=<?= $flowerId ?>" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($rows)): ?>
        <?= emptyState('No history', 'No inventory transactions recorded for this flower yet.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Batch</th>
                    <th>Reference</th>
                    <th>Notes</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r):
                $typeBadge = match ($r['transaction_type']) {
                    'STOCK_IN' => 'success',
                    'STOCK_OUT' => 'info',
                    'WASTAGE' => 'danger',
                    default => 'secondary',
                };
            ?>
                <tr>
                    <td><?= formatDate($r['created_at'], 'd M Y H:i') ?></td>
                    <td><span class="badge badge-<?= $typeBadge ?>"><?= e($r['transaction_type']) ?></span></td>
                    <td><?= (int) $r['quantity'] ?></td>
                    <td><?= e($r['batch_number'] ?? '—') ?></td>
                    <td><?= e($r['reference'] ?? '—') ?></td>
                    <td><?= e($r['notes'] ?? '—') ?></td>
                    <td><?= e($r['user_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= renderPagination($pager, $baseUrl) ?>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
