<?php
/**
 * Admin — Stock Out (FEFO)
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Stock Out';
$pageSubtitle = 'Issue stock using FEFO (First Expired, First Out).';
$pdo = getDB();
$user = currentUser();
$errors = [];

$prefillFlower = (int) ($_GET['flower_id'] ?? $_POST['flower_id'] ?? 0);

$flowers = $pdo->query(
    "SELECT f.id, f.flower_name,
            COALESCE((
                SELECT SUM(b.quantity_remaining) FROM batches b
                WHERE b.flower_id = f.id AND b.quantity_remaining > 0
                  AND b.status IN ('active','expiring','critical')
            ), 0) AS available
     FROM flowers f
     WHERE f.status = 'active'
     ORDER BY f.flower_name"
)->fetchAll();

$form = [
    'flower_id' => $prefillFlower,
    'quantity' => $_POST['quantity'] ?? '',
    'notes' => trim($_POST['notes'] ?? ''),
    'override_fefo' => !empty($_POST['override_fefo']),
    'batch_id' => (int) ($_POST['batch_id'] ?? 0),
];

$available = 0;
$batches = [];
if ($form['flower_id'] > 0) {
    foreach ($flowers as $f) {
        if ((int) $f['id'] === $form['flower_id']) {
            $available = (int) $f['available'];
            break;
        }
    }
    $bStmt = $pdo->prepare(
        "SELECT id, batch_number, expiry_date, quantity_remaining, status
         FROM batches
         WHERE flower_id = ? AND quantity_remaining > 0
           AND status IN ('active','expiring','critical')
         ORDER BY expiry_date ASC"
    );
    $bStmt->execute([$form['flower_id']]);
    $batches = $bStmt->fetchAll();
}

$canOverride = canAccess('override_fefo');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $form['flower_id'] = (int) ($_POST['flower_id'] ?? 0);
        $form['quantity'] = (int) ($_POST['quantity'] ?? 0);
        $form['notes'] = trim($_POST['notes'] ?? '');
        $form['override_fefo'] = !empty($_POST['override_fefo']);
        $form['batch_id'] = (int) ($_POST['batch_id'] ?? 0);

        if ($form['flower_id'] <= 0) {
            $errors[] = 'Please select a flower.';
        }
        if ($form['quantity'] <= 0) {
            $errors[] = 'Quantity must be positive.';
        }

        $available = getFlowerStock($form['flower_id']);
        if ($form['quantity'] > $available) {
            $errors[] = "Insufficient stock. Available: {$available}";
        }
        if ($form['override_fefo'] && $canOverride && $form['batch_id'] <= 0) {
            $errors[] = 'Please select a batch when overriding FEFO.';
        }

        if (empty($errors)) {
            $payload = [
                'flower_id' => $form['flower_id'],
                'quantity' => $form['quantity'],
                'notes' => $form['notes'],
                'user_id' => (int) $user['id'],
            ];
            if ($form['override_fefo'] && $canOverride && $form['batch_id'] > 0) {
                $payload['override_fefo'] = true;
                $payload['batch_id'] = $form['batch_id'];
            }

            $result = stockOut($payload);
            if ($result['success']) {
                $used = array_map(fn($b) => $b['batch'] . '×' . $b['qty'], $result['batches'] ?? []);
                flash('success', 'Stock out recorded' . ($used ? ' from ' . implode(', ', $used) : '') . '.');
                header('Location: ' . $base . '/inventory/index.php');
                exit;
            }
            $errors[] = $result['message'] ?? 'Stock out failed.';
        }

        // refresh batches after error
        if ($form['flower_id'] > 0) {
            $bStmt = $pdo->prepare(
                "SELECT id, batch_number, expiry_date, quantity_remaining, status
                 FROM batches
                 WHERE flower_id = ? AND quantity_remaining > 0
                   AND status IN ('active','expiring','critical')
                 ORDER BY expiry_date ASC"
            );
            $bStmt->execute([$form['flower_id']]);
            $batches = $bStmt->fetchAll();
            $available = getFlowerStock($form['flower_id']);
        }
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e($base) ?>/inventory/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card-panel">
    <form method="post" class="needs-validation" id="stockOutForm" novalidate>
        <?= csrfField() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="flower_id">Flower <span class="text-danger">*</span></label>
                <select name="flower_id" id="flower_id" class="form-select" required>
                    <option value="">Select flower</option>
                    <?php foreach ($flowers as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= $form['flower_id'] === (int) $f['id'] ? 'selected' : '' ?>>
                            <?= e($f['flower_name']) ?> (<?= (int) $f['available'] ?> available)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Available Stock</label>
                <div class="form-control-plaintext fw-semibold"><?= formatNumber($available) ?> stems</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="quantity">Quantity <span class="text-danger">*</span></label>
                <input type="number" name="quantity" id="quantity" class="form-control" min="1"
                       max="<?= max(1, $available) ?>" required value="<?= e((string) $form['quantity']) ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="notes">Notes</label>
                <input type="text" name="notes" id="notes" class="form-control" value="<?= e($form['notes']) ?>">
            </div>

            <?php if ($canOverride): ?>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="override_fefo" id="override_fefo" value="1"
                           <?= $form['override_fefo'] ? 'checked' : '' ?>
                           onchange="document.getElementById('batchPickWrap').style.display = this.checked ? 'block' : 'none'">
                    <label class="form-check-label" for="override_fefo">Override FEFO — pick a specific batch</label>
                </div>
            </div>
            <div class="col-md-6" id="batchPickWrap" style="display:<?= $form['override_fefo'] ? 'block' : 'none' ?>">
                <label class="form-label" for="batch_id">Batch</label>
                <select name="batch_id" id="batch_id" class="form-select">
                    <option value="">Select batch</option>
                    <?php foreach ($batches as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= $form['batch_id'] === (int) $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['batch_number']) ?> — exp <?= formatDate($b['expiry_date']) ?> (<?= (int) $b['quantity_remaining'] ?> left)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if (!empty($batches) && !$form['override_fefo']): ?>
            <div class="col-12">
                <p class="text-muted small mb-2">FEFO order (will be used automatically):</p>
                <div class="table-responsive">
                    <table class="table-app">
                        <thead><tr><th>Batch</th><th>Expiry</th><th>Remaining</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($batches as $b): ?>
                            <tr>
                                <td><?= e($b['batch_number']) ?></td>
                                <td><?= formatDate($b['expiry_date']) ?></td>
                                <td><?= (int) $b['quantity_remaining'] ?></td>
                                <td><span class="badge badge-<?= $b['status'] === 'active' ? 'success' : 'warning' ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-12 mt-4">
                <button type="submit" name="do_stock_out" value="1" class="btn btn-primary"
                        <?= $available <= 0 ? 'disabled' : '' ?>>
                    <i class="fas fa-check me-1"></i>Record Stock Out
                </button>
                <a href="<?= e($base) ?>/inventory/index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
// Prevent accidental submit when only changing flower (use GET-like reload without do_stock_out)
document.getElementById('flower_id')?.addEventListener('change', function () {
    const form = document.getElementById('stockOutForm');
    const url = new URL(window.location.href);
    url.searchParams.set('flower_id', this.value);
    window.location.href = url.toString();
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
