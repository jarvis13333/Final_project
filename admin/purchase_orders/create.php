<?php
/**
 * Purchase Orders — Create
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'New Purchase Order';
$pageSubtitle = 'Order flowers from a supplier.';
$pdo = getDB();
$user = currentUser();
$errors = [];

$suppliers = $pdo->query(
    "SELECT id, supplier_name, lead_time_days FROM suppliers WHERE status = 'active' ORDER BY supplier_name"
)->fetchAll();

$flowers = $pdo->query(
    "SELECT id, flower_name, purchase_price FROM flowers WHERE status = 'active' ORDER BY flower_name"
)->fetchAll();

$prefillSupplier = (int) ($_GET['supplier_id'] ?? $_POST['supplier_id'] ?? 0);
$prefillFlower = (int) ($_GET['flower_id'] ?? 0);
$prefillQty = (int) ($_GET['quantity'] ?? 0);

$defaultLead = 3;
foreach ($suppliers as $s) {
    if ((int) $s['id'] === $prefillSupplier) {
        $defaultLead = (int) $s['lead_time_days'];
        break;
    }
}

$form = [
    'supplier_id' => $prefillSupplier,
    'order_number' => $_POST['order_number'] ?? generateOrderNumber(),
    'order_date' => $_POST['order_date'] ?? date('Y-m-d'),
    'expected_date' => $_POST['expected_date'] ?? date('Y-m-d', strtotime("+{$defaultLead} days")),
    'status' => $_POST['status'] ?? 'Draft',
    'notes' => trim($_POST['notes'] ?? ''),
];

$items = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemFlowers = $_POST['item_flower_id'] ?? [];
    $itemQtys = $_POST['item_quantity'] ?? [];
    $itemCosts = $_POST['item_unit_cost'] ?? [];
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
} elseif ($prefillFlower > 0) {
    $unitCost = 0;
    foreach ($flowers as $f) {
        if ((int) $f['id'] === $prefillFlower) {
            $unitCost = (float) $f['purchase_price'];
            break;
        }
    }
    $qty = max(1, $prefillQty);
    $items[] = [
        'flower_id' => $prefillFlower,
        'quantity' => $qty,
        'unit_cost' => $unitCost,
        'subtotal' => round($qty * $unitCost, 2),
    ];
} else {
    $items[] = ['flower_id' => 0, 'quantity' => '', 'unit_cost' => '', 'subtotal' => 0];
}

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

        if ($form['supplier_id'] <= 0) {
            $errors[] = 'Please select a supplier.';
        }
        if ($form['order_number'] === '') {
            $errors[] = 'Order number is required.';
        }
        if ($form['order_date'] === '') {
            $errors[] = 'Order date is required.';
        }

        $dup = $pdo->prepare('SELECT id FROM purchase_orders WHERE order_number = ? LIMIT 1');
        $dup->execute([$form['order_number']]);
        if ($dup->fetch()) {
            $errors[] = 'Order number already exists. Regenerating…';
            $form['order_number'] = generateOrderNumber();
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
            if ($it['unit_cost'] < 0) {
                $errors[] = 'Unit cost cannot be negative.';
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
                $total = 0;
                foreach ($validItems as $it) {
                    $total += $it['subtotal'];
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO purchase_orders (supplier_id, order_number, order_date, expected_date, status, total_cost, created_by, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
                );
                $stmt->execute([
                    $form['supplier_id'],
                    $form['order_number'],
                    $form['order_date'],
                    $form['expected_date'] ?: null,
                    $form['status'],
                    $total,
                    (int) $user['id'],
                ]);
                $poId = (int) $pdo->lastInsertId();

                $itemStmt = $pdo->prepare(
                    'INSERT INTO purchase_order_items (purchase_order_id, flower_id, quantity, unit_cost, subtotal)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($validItems as $it) {
                    $itemStmt->execute([
                        $poId,
                        $it['flower_id'],
                        $it['quantity'],
                        $it['unit_cost'],
                        $it['subtotal'],
                    ]);
                }

                $pdo->commit();
                flash('success', 'Purchase order ' . $form['order_number'] . ' created.');
                header('Location: ' . APP_URL . '/admin/purchase_orders/view.php?id=' . $poId);
                exit;
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('PO Create: ' . $ex->getMessage());
                $errors[] = 'Failed to save purchase order. Please try again.';
            }
        }
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/purchase_orders/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="needs-validation" novalidate id="poForm">
    <?= csrfField() ?>
    <div class="card-panel">
        <h3 class="card-title">Order Details</h3>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="supplier_id">Supplier <span class="text-danger">*</span></label>
                <select name="supplier_id" id="supplier_id" class="form-select" required>
                    <option value="">Select supplier…</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" data-lead="<?= (int) $s['lead_time_days'] ?>"
                            <?= $form['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="order_number">Order Number</label>
                <input type="text" name="order_number" id="order_number" class="form-control" required
                       value="<?= e($form['order_number']) ?>">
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
                <p class="card-subtitle mb-0">Add flowers and quantities</p>
            </div>
            <button type="button" class="btn btn-ghost" id="addPoRow"><i class="fas fa-plus me-1"></i>Add Row</button>
        </div>
        <div class="table-responsive">
            <table class="table-app" id="poItemsTable">
                <thead>
                    <tr>
                        <th style="min-width:220px">Flower</th>
                        <th style="width:120px">Quantity</th>
                        <th style="width:140px">Unit Cost</th>
                        <th style="width:140px">Subtotal</th>
                        <th style="width:60px"></th>
                    </tr>
                </thead>
                <tbody id="poItemsBody">
                <?php foreach ($items as $idx => $it): ?>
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
                                   value="<?= e($it['unit_cost'] !== '' ? number_format((float) $it['unit_cost'], 2, '.', '') : '') ?>">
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
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Purchase Order</button>
        <a href="<?= e(APP_URL) ?>/admin/purchase_orders/index.php" class="btn btn-ghost">Cancel</a>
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
    const supplierSelect = document.getElementById('supplier_id');
    const orderDate = document.getElementById('order_date');
    const expectedDate = document.getElementById('expected_date');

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
            if (body.querySelectorAll('.po-item-row').length <= 1) {
                row.querySelector('.item-flower').value = '';
                row.querySelector('.item-qty').value = '';
                row.querySelector('.item-cost').value = '';
                row.querySelector('.item-subtotal').value = '0.00';
                calcTotal();
                return;
            }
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

    supplierSelect.addEventListener('change', function () {
        const opt = supplierSelect.options[supplierSelect.selectedIndex];
        const lead = parseInt(opt?.dataset.lead || '3', 10);
        if (orderDate.value && !expectedDate.dataset.manual) {
            const d = new Date(orderDate.value);
            d.setDate(d.getDate() + lead);
            expectedDate.value = d.toISOString().slice(0, 10);
        }
    });
    expectedDate.addEventListener('change', function () {
        expectedDate.dataset.manual = '1';
    });
    orderDate.addEventListener('change', function () {
        if (!expectedDate.dataset.manual) {
            supplierSelect.dispatchEvent(new Event('change'));
        }
    });
})();
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
