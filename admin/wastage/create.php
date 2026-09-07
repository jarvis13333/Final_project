<?php
/**
 * Record Wastage
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Record Wastage';
$pageSubtitle = 'Log discarded stock and reduce batch quantity.';
$pdo = getDB();
$user = currentUser();
$errors = [];

$reasons = ['Expired', 'Wilted', 'Damaged', 'Over-stocked', 'Customer Return', 'Other'];

$prefillFlower = (int) ($_GET['flower_id'] ?? $_POST['flower_id'] ?? 0);
$prefillBatch = (int) ($_GET['batch_id'] ?? $_POST['batch_id'] ?? 0);

$flowers = $pdo->query(
    "SELECT f.id, f.flower_name
     FROM flowers f
     WHERE f.status = 'active'
       AND EXISTS (
           SELECT 1 FROM batches b
           WHERE b.flower_id = f.id AND b.quantity_remaining > 0
       )
     ORDER BY f.flower_name"
)->fetchAll();

$allBatches = $pdo->query(
    "SELECT id, flower_id, batch_number, expiry_date, quantity_remaining, unit_cost, status
     FROM batches
     WHERE quantity_remaining > 0
     ORDER BY expiry_date ASC"
)->fetchAll();

$form = [
    'flower_id' => $prefillFlower,
    'batch_id' => $prefillBatch,
    'quantity' => $_POST['quantity'] ?? '',
    'reason' => $_POST['reason'] ?? '',
    'notes' => trim($_POST['notes'] ?? ''),
    'unit_cost' => $_POST['unit_cost'] ?? '',
];

// Prefill unit cost from selected batch
if ($form['batch_id'] > 0 && $form['unit_cost'] === '') {
    foreach ($allBatches as $b) {
        if ((int) $b['id'] === $form['batch_id']) {
            $form['unit_cost'] = number_format((float) $b['unit_cost'], 2, '.', '');
            if ($form['flower_id'] <= 0) {
                $form['flower_id'] = (int) $b['flower_id'];
            }
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $form['flower_id'] = (int) ($_POST['flower_id'] ?? 0);
        $form['batch_id'] = (int) ($_POST['batch_id'] ?? 0);
        $form['quantity'] = (int) ($_POST['quantity'] ?? 0);
        $form['reason'] = $_POST['reason'] ?? '';
        $form['notes'] = trim($_POST['notes'] ?? '');
        $form['unit_cost'] = $_POST['unit_cost'] ?? '';

        if ($form['flower_id'] <= 0) {
            $errors[] = 'Please select a flower.';
        }
        if ($form['batch_id'] <= 0) {
            $errors[] = 'Please select a batch.';
        }
        if ($form['quantity'] <= 0) {
            $errors[] = 'Quantity must be positive.';
        }
        if (!in_array($form['reason'], $reasons, true)) {
            $errors[] = 'Please select a valid reason.';
        }

        if (empty($errors)) {
            $result = recordWastage([
                'flower_id' => $form['flower_id'],
                'batch_id' => $form['batch_id'],
                'quantity' => $form['quantity'],
                'reason' => $form['reason'],
                'notes' => $form['notes'],
                'user_id' => (int) $user['id'],
            ]);

            if ($result['success']) {
                flash('success', 'Wastage recorded. Loss: ' . formatMoney($result['total_cost']));
                header('Location: ' . $base . '/wastage/index.php');
                exit;
            }
            $errors[] = $result['message'] ?? 'Failed to record wastage.';
        }
    }
}

$batchJson = array_map(function ($b) {
    return [
        'id' => (int) $b['id'],
        'flower_id' => (int) $b['flower_id'],
        'batch_number' => $b['batch_number'],
        'expiry_date' => $b['expiry_date'],
        'quantity_remaining' => (int) $b['quantity_remaining'],
        'unit_cost' => (float) $b['unit_cost'],
        'status' => $b['status'],
    ];
}, $allBatches);

$qty = (float) ($form['quantity'] !== '' ? $form['quantity'] : 0);
$uc = (float) ($form['unit_cost'] !== '' ? $form['unit_cost'] : 0);
$totalCost = number_format($qty * $uc, 2, '.', '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e($base) ?>/wastage/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card-panel">
    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="flower_id">Flower <span class="text-danger">*</span></label>
                <select name="flower_id" id="flower_id" class="form-select" required>
                    <option value="">Select flower…</option>
                    <?php foreach ($flowers as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= $form['flower_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['flower_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="batch_id">Batch <span class="text-danger">*</span></label>
                <select name="batch_id" id="batch_id" class="form-select" required>
                    <option value="">Select batch…</option>
                </select>
                <small class="text-muted" id="batch_hint">Select a flower to load batches.</small>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="waste_quantity">Quantity <span class="text-danger">*</span></label>
                <input type="number" name="quantity" id="waste_quantity" class="form-control" min="1" required
                       value="<?= e((string) $form['quantity']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="waste_unit_cost">Unit Cost (RM)</label>
                <input type="number" name="unit_cost" id="waste_unit_cost" class="form-control" step="0.01" min="0" readonly
                       value="<?= e((string) $form['unit_cost']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="waste_total_cost">Total Cost (RM)</label>
                <input type="text" id="waste_total_cost" class="form-control" readonly value="<?= e($totalCost) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="reason">Reason <span class="text-danger">*</span></label>
                <select name="reason" id="reason" class="form-select" required>
                    <option value="">Select reason…</option>
                    <?php foreach ($reasons as $r): ?>
                        <option value="<?= e($r) ?>" <?= $form['reason'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="notes">Notes</label>
                <input type="text" name="notes" id="notes" class="form-control" maxlength="255"
                       value="<?= e($form['notes']) ?>" placeholder="Optional details…">
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Record Wastage</button>
            <a href="<?= e($base) ?>/wastage/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<script>
(function () {
    const batches = <?= json_encode($batchJson, JSON_UNESCAPED_UNICODE) ?>;
    const flowerSelect = document.getElementById('flower_id');
    const batchSelect = document.getElementById('batch_id');
    const unitCost = document.getElementById('waste_unit_cost');
    const qtyInput = document.getElementById('waste_quantity');
    const totalInput = document.getElementById('waste_total_cost');
    const hint = document.getElementById('batch_hint');
    const preselectedBatch = <?= (int) $form['batch_id'] ?>;

    function calcTotal() {
        const q = parseFloat(qtyInput.value) || 0;
        const c = parseFloat(unitCost.value) || 0;
        totalInput.value = (q * c).toFixed(2);
    }

    function fillBatches() {
        const flowerId = parseInt(flowerSelect.value, 10) || 0;
        batchSelect.innerHTML = '<option value="">Select batch…</option>';
        if (!flowerId) {
            hint.textContent = 'Select a flower to load batches.';
            unitCost.value = '';
            calcTotal();
            return;
        }
        const list = batches.filter(b => b.flower_id === flowerId);
        if (!list.length) {
            hint.textContent = 'No batches with remaining stock for this flower.';
            return;
        }
        list.forEach(b => {
            const opt = document.createElement('option');
            opt.value = b.id;
            opt.textContent = b.batch_number + ' — ' + b.quantity_remaining + ' left · exp ' + b.expiry_date;
            opt.dataset.unitCost = b.unit_cost;
            opt.dataset.maxQty = b.quantity_remaining;
            if (preselectedBatch === b.id) opt.selected = true;
            batchSelect.appendChild(opt);
        });
        hint.textContent = list.length + ' batch(es) available.';
        onBatchChange();
    }

    function onBatchChange() {
        const opt = batchSelect.options[batchSelect.selectedIndex];
        if (opt && opt.dataset.unitCost !== undefined) {
            unitCost.value = parseFloat(opt.dataset.unitCost).toFixed(2);
            qtyInput.max = opt.dataset.maxQty || '';
        } else {
            unitCost.value = '';
        }
        calcTotal();
    }

    flowerSelect.addEventListener('change', fillBatches);
    batchSelect.addEventListener('change', onBatchChange);
    qtyInput.addEventListener('input', calcTotal);
    fillBatches();
})();
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
