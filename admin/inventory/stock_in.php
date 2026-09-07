<?php
/**
 * Admin — Stock In
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin', 'staff']);

$base = roleBase();
$pageTitle = 'Stock In';
$pageSubtitle = 'Receive new flower inventory and create a batch.';
$pdo = getDB();
$user = currentUser();
$errors = [];

$prefillFlower = (int) ($_GET['flower_id'] ?? $_POST['flower_id'] ?? 0);

$flowers = $pdo->query(
    "SELECT id, flower_name, shelf_life_days, purchase_price FROM flowers WHERE status = 'active' ORDER BY flower_name"
)->fetchAll();
$suppliers = $pdo->query(
    "SELECT id, supplier_name FROM suppliers WHERE status = 'active' ORDER BY supplier_name"
)->fetchAll();

$form = [
    'supplier_id' => (int) ($_POST['supplier_id'] ?? 0),
    'flower_id' => $prefillFlower,
    'quantity' => $_POST['quantity'] ?? '',
    'unit_cost' => $_POST['unit_cost'] ?? '',
    'received_date' => $_POST['received_date'] ?? date('Y-m-d'),
    'batch_number' => trim($_POST['batch_number'] ?? ''),
    'shelf_life_days' => $_POST['shelf_life_days'] ?? '',
    'expiry_date' => $_POST['expiry_date'] ?? '',
    'notes' => trim($_POST['notes'] ?? ''),
];

// Prefill shelf life / unit cost from flower if not posted
if ($form['flower_id'] && $form['shelf_life_days'] === '') {
    foreach ($flowers as $f) {
        if ((int) $f['id'] === $form['flower_id']) {
            $form['shelf_life_days'] = (int) $f['shelf_life_days'];
            if ($form['unit_cost'] === '') {
                $form['unit_cost'] = number_format((float) $f['purchase_price'], 2, '.', '');
            }
            break;
        }
    }
}
if ($form['received_date'] && $form['shelf_life_days'] !== '' && $form['expiry_date'] === '') {
    $form['expiry_date'] = date('Y-m-d', strtotime($form['received_date'] . ' +' . (int) $form['shelf_life_days'] . ' days'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $form['supplier_id'] = (int) ($_POST['supplier_id'] ?? 0);
        $form['flower_id'] = (int) ($_POST['flower_id'] ?? 0);
        $form['quantity'] = (int) ($_POST['quantity'] ?? 0);
        $form['unit_cost'] = (float) ($_POST['unit_cost'] ?? 0);
        $form['received_date'] = $_POST['received_date'] ?? '';
        $form['batch_number'] = trim($_POST['batch_number'] ?? '');
        $form['shelf_life_days'] = (int) ($_POST['shelf_life_days'] ?? 0);
        $form['expiry_date'] = $_POST['expiry_date'] ?? '';
        $form['notes'] = trim($_POST['notes'] ?? '');

        if ($form['supplier_id'] <= 0) {
            $errors[] = 'Please select a supplier.';
        }
        if ($form['flower_id'] <= 0) {
            $errors[] = 'Please select a flower.';
        }
        if ($form['quantity'] <= 0) {
            $errors[] = 'Quantity must be positive.';
        }
        if ($form['unit_cost'] < 0) {
            $errors[] = 'Unit cost cannot be negative.';
        }
        if ($form['received_date'] === '' || $form['expiry_date'] === '') {
            $errors[] = 'Received and expiry dates are required.';
        }
        if ($form['shelf_life_days'] <= 0) {
            $errors[] = 'Shelf life must be positive.';
        }

        $flowerName = '';
        foreach ($flowers as $f) {
            if ((int) $f['id'] === $form['flower_id']) {
                $flowerName = $f['flower_name'];
                break;
            }
        }

        if (empty($errors)) {
            $result = stockIn([
                'flower_id' => $form['flower_id'],
                'supplier_id' => $form['supplier_id'],
                'quantity' => $form['quantity'],
                'unit_cost' => $form['unit_cost'],
                'received_date' => $form['received_date'],
                'expiry_date' => $form['expiry_date'],
                'batch_number' => $form['batch_number'],
                'flower_name' => $flowerName,
                'notes' => $form['notes'],
                'user_id' => (int) $user['id'],
            ]);

            if ($result['success']) {
                flash('success', 'Stock in recorded. Batch ' . $result['batch_number'] . ' created.');
                header('Location: ' . $base . '/inventory/index.php');
                exit;
            }
            $errors[] = $result['message'] ?? 'Stock in failed.';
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
    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="supplier_id">Supplier <span class="text-danger">*</span></label>
                <select name="supplier_id" id="supplier_id" class="form-select" required>
                    <option value="">Select supplier</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= $form['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>>
                            <?= e($s['supplier_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="flower_id">Flower <span class="text-danger">*</span></label>
                <select name="flower_id" id="flower_id" class="form-select" required>
                    <option value="">Select flower</option>
                    <?php foreach ($flowers as $f): ?>
                        <option value="<?= (int) $f['id'] ?>"
                                data-shelf="<?= (int) $f['shelf_life_days'] ?>"
                                data-cost="<?= e(number_format((float) $f['purchase_price'], 2, '.', '')) ?>"
                                <?= $form['flower_id'] === (int) $f['id'] ? 'selected' : '' ?>>
                            <?= e($f['flower_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="quantity">Quantity <span class="text-danger">*</span></label>
                <input type="number" name="quantity" id="quantity" class="form-control" min="1" required
                       value="<?= e((string) $form['quantity']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="unit_cost">Unit Cost <span class="text-danger">*</span></label>
                <input type="number" name="unit_cost" id="unit_cost" class="form-control" min="0" step="0.01" required
                       value="<?= e((string) $form['unit_cost']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="batch_number">Batch Number</label>
                <input type="text" name="batch_number" id="batch_number" class="form-control"
                       placeholder="Auto-generated if empty" value="<?= e($form['batch_number']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="received_date">Received Date <span class="text-danger">*</span></label>
                <input type="date" name="received_date" id="received_date" class="form-control" required
                       value="<?= e($form['received_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="shelf_life_days">Shelf Life (days) <span class="text-danger">*</span></label>
                <input type="number" name="shelf_life_days" id="shelf_life_days" class="form-control" min="1" required
                       value="<?= e((string) $form['shelf_life_days']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="expiry_date">Expiry Date <span class="text-danger">*</span></label>
                <input type="date" name="expiry_date" id="expiry_date" class="form-control" required
                       value="<?= e($form['expiry_date']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="notes">Notes</label>
                <textarea name="notes" id="notes" class="form-control" rows="2"><?= e($form['notes']) ?></textarea>
            </div>
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i>Record Stock In</button>
                <a href="<?= e($base) ?>/inventory/index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
document.getElementById('flower_id')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    const shelf = opt.getAttribute('data-shelf');
    const cost = opt.getAttribute('data-cost');
    const shelfInput = document.getElementById('shelf_life_days');
    const costInput = document.getElementById('unit_cost');
    const expiryInput = document.getElementById('expiry_date');
    if (shelf && shelfInput) {
        shelfInput.value = shelf;
        if (expiryInput) expiryInput.dataset.manual = '';
        shelfInput.dispatchEvent(new Event('input'));
    }
    if (cost && costInput && !costInput.value) costInput.value = cost;
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
