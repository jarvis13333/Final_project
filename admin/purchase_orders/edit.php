<?php
/**
 * Purchase Orders — Edit (Draft only)
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$user = currentUser();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

if ($id <= 0) {
    flash('error', 'Invalid purchase order.');
    header('Location: ' . APP_URL . '/admin/purchase_orders/index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ?');
$stmt->execute([$id]);
$po = $stmt->fetch();

if (!$po) {
    flash('error', 'Purchase order not found.');
    header('Location: ' . APP_URL . '/admin/purchase_orders/index.php');
    exit;
}

if ($po['status'] !== 'Draft') {
    flash('warning', 'Only Draft purchase orders can be edited. Update status on the view page.');
    header('Location: ' . APP_URL . '/admin/purchase_orders/view.php?id=' . $id);
    exit;
}

$suppliers = $pdo->query(
    "SELECT id, supplier_name, lead_time_days FROM suppliers WHERE status = 'active' ORDER BY supplier_name"
)->fetchAll();

$flowers = $pdo->query(
    "SELECT id, flower_name, purchase_price FROM flowers WHERE status = 'active' ORDER BY flower_name"
)->fetchAll();

$existingItems = $pdo->prepare(
    'SELECT * FROM purchase_order_items WHERE purchase_order_id = ? ORDER BY id ASC'
);
$existingItems->execute([$id]);
$items = $existingItems->fetchAll();

$form = [
    'supplier_id' => (int) $po['supplier_id'],
    'order_number' => $po['order_number'],
    'order_date' => $po['order_date'],
    'expected_date' => $po['expected_date'] ?? '',
    'status' => $po['status'],
];

$statuses = ['Draft', 'Ordered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $form['supplier_id'] = (int) ($_POST['supplier_id'] ?? 0);
        $form['order_number'] = trim($_POST['order_number'] ?? '');
        $form['order_date'] = $_POST['order_date'] ?? '';
        $form['expected_date'] = $_POST['expected_date'] ?? '';
        $form['status'] = in_array($_POST['status'] ?? '', $statuses, true) ? $_POST['status'] : 'Draft';

        $itemFlowers = $_POST['item_flower_id'] ?? [];
        $itemQtys = $_POST['item_quantity'] ?? [];
        $itemCosts = $_POST['item_unit_cost'] ?? [];
        $items = [];
        foreach ($itemFlowers as $i => $fid) {
            $fid = (int) $fid;
            $qty = (int) ($itemQtys[$i] ?? 0);
            $cost = (float) ($itemCosts[$i] ?? 0);
            if ($fid > 0 || $qty > 0) {
                $items[] = [
                    'flower_id' => $fid,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'subtotal' => round($qty * $cost, 2),
                ];
            }
        }

        if ($form['supplier_id'] <= 0) {
            $errors[] = 'Please select a supplier.';
        }
        if ($form['order_number'] === '') {
            $errors[] = 'Order number is required.';
        }
        if ($form['order_date'] === '') {
            $errors[] = 'Order date is required.';
        }

        $dup = $pdo->prepare('SELECT id FROM purchase_orders WHERE order_number = ? AND id != ? LIMIT 1');
        $dup->execute([$form['order_number'], $id]);
        if ($dup->fetch()) {
            $errors[] = 'Order number already exists.';
        }

        $validItems = [];
        foreach ($items as $it) {
            if ($it['flower_id'] <= 0) {
                continue;
            }
            if ($it['quantity'] <= 0) {
                $errors[] = 'Each item quantity must be positive.';
                break;
            }
            $validItems[] = $it;
        }
        if (empty($validItems) && empty($errors)) {
            $errors[] = 'Add at least one order item.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                $total = array_sum(array_column($validItems, 'subtotal'));

                $pdo->prepare(
                    'UPDATE purchase_orders
                     SET supplier_id = ?, order_number = ?, order_date = ?, expected_date = ?, status = ?, total_cost = ?
                     WHERE id = ? AND status = ?'
                )->execute([
                    $form['supplier_id'],
                    $form['order_number'],
                    $form['order_date'],
                    $form['expected_date'] ?: null,
                    $form['status'],
                    $total,
                    $id,
                    'Draft',
                ]);

                $pdo->prepare('DELETE FROM purchase_order_items WHERE purchase_order_id = ?')->execute([$id]);

                $itemStmt = $pdo->prepare(
                    'INSERT INTO purchase_order_items (purchase_order_id, flower_id, quantity, unit_cost, subtotal)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($validItems as $it) {
                    $itemStmt->execute([
                        $id,
                        $it['flower_id'],
                        $it['quantity'],
                        $it['unit_cost'],
                        $it['subtotal'],
                    ]);
                }

                $pdo->commit();
                flash('success', 'Purchase order updated.');
                header('Location: ' . APP_URL . '/admin/purchase_orders/view.php?id=' . $id);
                exit;
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('PO Edit: ' . $ex->getMessage());
                $errors[] = 'Failed to update purchase order.';
            }
        }
    }
}

$pageTitle = 'Edit PO ' . $po['order_number'];
$pageSubtitle = 'Update draft purchase order details and items.';

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/purchase_orders/view.php?id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="needs-validation" novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="card-panel">
        <h3 class="card-title">Order Details</h3>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="supplier_id">Supplier <span class="text-danger">*</span></label>
                <select name="supplier_id" id="supplier_id" class="form-select" required>
                    <option value="">Select supplier…</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= $form['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="order_number">Order Number</label>
                <input type="text" name="order_number" id="order_number" class="form-control" required value="<?= e($form['order_number']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="status">Status</label>
                <select name="status" id="status" class="form-select">
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $form['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="order_date">Order Date <span class="text-danger">*</span></label>
                <input type="date" name="order_date" id="order_date" class="form-control" required value="<?= e($form['order_date']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="expected_date">Expected Date</label>
                <input type="date" name="expected_date" id="expected_date" class="form-control" value="<?= e($form['expected_date']) ?>">
            </div>
        </div>
    </div>

    <div class="card-panel section-gap">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="card-title mb-0">Order Items</h3>
            </div>
            <button type="button" class="btn btn-ghost" id="addPoRow"><i class="fas fa-plus me-1"></i>Add Row</button>
        </div>
        <div class="table-responsive">
            <table class="table-app">
                <thead>
                    <tr>
                        <th>Flower</th>
                        <th style="width:120px">Quantity</th>
                        <th style="width:140px">Unit Cost</th>
                        <th style="width:140px">Subtotal</th>
                        <th style="width:60px"></th>
                    </tr>
                </thead>
                <tbody id="poItemsBody">
                <?php foreach ($items as $it): ?>
                    <tr class="po-item-row">
                        <td>
                            <select name="item_flower_id[]" class="form-select item-flower" required>
                                <option value="">Select…</option>
                                <?php foreach ($flowers as $f): ?>
                                    <option value="<?= (int) $f['id'] ?>"
                                            data-price="<?= e(number_format((float) $f['purchase_price'], 2, '.', '')) ?>"
                                            <?= (int) $it['flower_id'] === (int) $f['id'] ? 'selected' : '' ?>>
                                        <?= e($f['flower_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <input type="number" name="item_quantity[]" class="form-control item-qty" min="1" required
                                   value="<?= e((string) $it['quantity']) ?>">
                        </td>
                        <td>
                            <input type="number" name="item_unit_cost[]" class="form-control item-cost" step="0.01" min="0" required
                                   value="<?= e(number_format((float) $it['unit_cost'], 2, '.', '')) ?>">
                        </td>
                        <td>
                            <input type="text" class="form-control item-subtotal" readonly
                                   value="<?= e(number_format((float) ($it['subtotal'] ?? 0), 2, '.', '')) ?>">
                        </td>
                        <td>
                            <button type="button" class="btn-icon remove-po-row" title="Remove"><i class="fas fa-times"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end fw-semibold">Total</td>
                        <td><strong id="poGrandTotal">0.00</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="mt-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Changes</button>
        <a href="<?= e(APP_URL) ?>/admin/purchase_orders/view.php?id=<?= $id ?>" class="btn btn-ghost">Cancel</a>
    </div>
</form>

<template id="poRowTemplate">
    <tr class="po-item-row">
        <td>
            <select name="item_flower_id[]" class="form-select item-flower" required>
                <option value="">Select…</option>
                <?php foreach ($flowers as $f): ?>
                    <option value="<?= (int) $f['id'] ?>"
                            data-price="<?= e(number_format((float) $f['purchase_price'], 2, '.', '')) ?>">
                        <?= e($f['flower_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" name="item_quantity[]" class="form-control item-qty" min="1" required value="1"></td>
        <td><input type="number" name="item_unit_cost[]" class="form-control item-cost" step="0.01" min="0" required value="0.00"></td>
        <td><input type="text" class="form-control item-subtotal" readonly value="0.00"></td>
        <td><button type="button" class="btn-icon remove-po-row" title="Remove"><i class="fas fa-times"></i></button></td>
    </tr>
</template>

<script>
(function () {
    const body = document.getElementById('poItemsBody');
    const addBtn = document.getElementById('addPoRow');
    const tpl = document.getElementById('poRowTemplate');

    function calcRow(row) {
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const cost = parseFloat(row.querySelector('.item-cost').value) || 0;
        row.querySelector('.item-subtotal').value = (qty * cost).toFixed(2);
        calcTotal();
    }

    function calcTotal() {
        let total = 0;
        body.querySelectorAll('.item-subtotal').forEach(function (el) {
            total += parseFloat(el.value) || 0;
        });
        document.getElementById('poGrandTotal').textContent = total.toFixed(2);
    }

    function bindRow(row) {
        const flower = row.querySelector('.item-flower');
        flower.addEventListener('change', function () {
            const opt = flower.options[flower.selectedIndex];
            if (opt && opt.dataset.price) {
                row.querySelector('.item-cost').value = parseFloat(opt.dataset.price).toFixed(2);
            }
            calcRow(row);
        });
        row.querySelector('.item-qty').addEventListener('input', function () { calcRow(row); });
        row.querySelector('.item-cost').addEventListener('input', function () { calcRow(row); });
        row.querySelector('.remove-po-row').addEventListener('click', function () {
            if (body.querySelectorAll('.po-item-row').length <= 1) return;
            row.remove();
            calcTotal();
        });
    }

    body.querySelectorAll('.po-item-row').forEach(bindRow);
    calcTotal();

    addBtn.addEventListener('click', function () {
        const node = tpl.content.cloneNode(true);
        const row = node.querySelector('tr');
        body.appendChild(row);
        bindRow(row);
    });
})();
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
