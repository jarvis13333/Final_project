<?php
/**
 * Admin — Stock Adjustment
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Stock Adjustment';
$pageSubtitle = 'Correct batch quantities after physical count.';
$pdo = getDB();
$user = currentUser();
$errors = [];

$prefillFlower = (int) ($_GET['flower_id'] ?? $_POST['flower_id'] ?? 0);

$flowers = $pdo->query(
    "SELECT id, flower_name FROM flowers WHERE status = 'active' ORDER BY flower_name"
)->fetchAll();

$form = [
    'flower_id' => $prefillFlower,
    'batch_id' => (int) ($_POST['batch_id'] ?? ($_GET['batch_id'] ?? 0)),
    'new_quantity' => $_POST['new_quantity'] ?? '',
    'notes' => trim($_POST['notes'] ?? ''),
];

$batches = [];
$selectedBatch = null;
if ($form['flower_id'] > 0) {
    $bStmt = $pdo->prepare(
        "SELECT id, batch_number, expiry_date, quantity_remaining, status
         FROM batches
         WHERE flower_id = ? AND status != 'depleted'
         ORDER BY expiry_date ASC"
    );
    $bStmt->execute([$form['flower_id']]);
    $batches = $bStmt->fetchAll();
    foreach ($batches as $b) {
        if ((int) $b['id'] === $form['batch_id']) {
            $selectedBatch = $b;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_adjust'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $form['flower_id'] = (int) ($_POST['flower_id'] ?? 0);
        $form['batch_id'] = (int) ($_POST['batch_id'] ?? 0);
        $form['new_quantity'] = (int) ($_POST['new_quantity'] ?? -1);
        $form['notes'] = trim($_POST['notes'] ?? '');

        if ($form['flower_id'] <= 0) {
            $errors[] = 'Please select a flower.';
        }
        if ($form['batch_id'] <= 0) {
            $errors[] = 'Please select a batch.';
        }
        if ($form['new_quantity'] < 0) {
            $errors[] = 'New quantity cannot be negative.';
        }
        if ($form['notes'] === '') {
            $errors[] = 'Please provide a reason/notes for the adjustment.';
        }

        if (empty($errors)) {
            $result = adjustStock([
                'flower_id' => $form['flower_id'],
                'batch_id' => $form['batch_id'],
                'new_quantity' => $form['new_quantity'],
                'notes' => $form['notes'],
                'user_id' => (int) $user['id'],
            ]);
            if ($result['success']) {
                flash('success', 'Stock adjustment recorded successfully.');
                header('Location: ' . $base . '/inventory/index.php');
                exit;
            }
            $errors[] = $result['message'] ?? 'Adjustment failed.';
        }

        $bStmt = $pdo->prepare(
            "SELECT id, batch_number, expiry_date, quantity_remaining, status
             FROM batches WHERE flower_id = ? AND status != 'depleted' ORDER BY expiry_date ASC"
        );
        $bStmt->execute([$form['flower_id']]);
        $batches = $bStmt->fetchAll();
        foreach ($batches as $b) {
            if ((int) $b['id'] === $form['batch_id']) {
                $selectedBatch = $b;
                break;
            }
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
    <form method="get" class="mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label" for="flower_id">Flower</label>
                <select name="flower_id" id="flower_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Select flower</option>
                    <?php foreach ($flowers as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= $form['flower_id'] === (int) $f['id'] ? 'selected' : '' ?>>
                            <?= e($f['flower_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </form>

    <?php if ($form['flower_id'] > 0): ?>
    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="flower_id" value="<?= $form['flower_id'] ?>">
        <input type="hidden" name="do_adjust" value="1">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="batch_id">Batch <span class="text-danger">*</span></label>
                <select name="batch_id" id="batch_id" class="form-select" required>
                    <option value="">Select batch</option>
                    <?php foreach ($batches as $b): ?>
                        <option value="<?= (int) $b['id'] ?>"
                                data-qty="<?= (int) $b['quantity_remaining'] ?>"
                                <?= $form['batch_id'] === (int) $b['id'] ? 'selected' : '' ?>>
                            <?= e($b['batch_number']) ?> — <?= (int) $b['quantity_remaining'] ?> remaining (exp <?= formatDate($b['expiry_date']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Current Qty</label>
                <div class="form-control-plaintext fw-semibold" id="current_qty">
                    <?= $selectedBatch ? (int) $selectedBatch['quantity_remaining'] : '—' ?>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="new_quantity">New Quantity <span class="text-danger">*</span></label>
                <input type="number" name="new_quantity" id="new_quantity" class="form-control" min="0" required
                       value="<?= e((string) $form['new_quantity']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="notes">Notes / Reason <span class="text-danger">*</span></label>
                <textarea name="notes" id="notes" class="form-control" rows="2" required><?= e($form['notes']) ?></textarea>
            </div>
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i>Apply Adjustment</button>
                <a href="<?= e($base) ?>/inventory/index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
    <?php else: ?>
        <p class="text-muted mb-0">Select a flower to load its batches.</p>
    <?php endif; ?>
</div>

<script>
document.getElementById('batch_id')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    const qty = opt.getAttribute('data-qty');
    const el = document.getElementById('current_qty');
    const newQty = document.getElementById('new_quantity');
    if (el) el.textContent = qty ?? '—';
    if (newQty && qty !== null && newQty.value === '') newQty.value = qty;
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
