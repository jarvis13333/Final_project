<?php
/**
 * Admin — Edit supplier
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    flash('error', 'Supplier not found.');
    header('Location: ' . APP_URL . '/admin/suppliers/index.php');
    exit;
}

$pageTitle = 'Edit Supplier';
$pageSubtitle = 'Update ' . $supplier['supplier_name'];
$errors = [];
$form = [
    'supplier_name' => $supplier['supplier_name'],
    'contact_person' => $supplier['contact_person'] ?? '',
    'phone' => $supplier['phone'] ?? '',
    'email' => $supplier['email'] ?? '',
    'address' => $supplier['address'] ?? '',
    'lead_time_days' => (int) $supplier['lead_time_days'],
    'status' => $supplier['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $form['supplier_name'] = trim($_POST['supplier_name'] ?? '');
        $form['contact_person'] = trim($_POST['contact_person'] ?? '');
        $form['phone'] = trim($_POST['phone'] ?? '');
        $form['email'] = trim($_POST['email'] ?? '');
        $form['address'] = trim($_POST['address'] ?? '');
        $form['lead_time_days'] = (int) ($_POST['lead_time_days'] ?? 0);
        $form['status'] = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($form['supplier_name'] === '') {
            $errors[] = 'Supplier name is required.';
        }
        if ($form['lead_time_days'] < 0) {
            $errors[] = 'Lead time cannot be negative.';
        }
        if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }

        if (empty($errors)) {
            $upd = $pdo->prepare(
                'UPDATE suppliers SET supplier_name=?, contact_person=?, phone=?, email=?, address=?,
                 lead_time_days=?, status=?, updated_at=NOW() WHERE id=?'
            );
            $upd->execute([
                $form['supplier_name'],
                $form['contact_person'] ?: null,
                $form['phone'] ?: null,
                $form['email'] ?: null,
                $form['address'] ?: null,
                $form['lead_time_days'],
                $form['status'],
                $id,
            ]);
            flash('success', 'Supplier updated successfully.');
            header('Location: ' . APP_URL . '/admin/suppliers/index.php');
            exit;
        }
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/suppliers/view.php?id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-eye me-1"></i>View</a>
        <a href="<?= e(APP_URL) ?>/admin/suppliers/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card-panel">
    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="supplier_name">Supplier Name <span class="text-danger">*</span></label>
                <input type="text" name="supplier_name" id="supplier_name" class="form-control" required value="<?= e($form['supplier_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="contact_person">Contact Person</label>
                <input type="text" name="contact_person" id="contact_person" class="form-control" value="<?= e($form['contact_person']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="phone">Phone</label>
                <input type="text" name="phone" id="phone" class="form-control" value="<?= e($form['phone']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="email">Email</label>
                <input type="email" name="email" id="email" class="form-control" value="<?= e($form['email']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="lead_time_days">Lead Time (days) <span class="text-danger">*</span></label>
                <input type="number" name="lead_time_days" id="lead_time_days" class="form-control" min="0" required value="<?= e((string) $form['lead_time_days']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="address">Address</label>
                <textarea name="address" id="address" class="form-control" rows="2"><?= e($form['address']) ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="status">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Supplier</button>
                <a href="<?= e(APP_URL) ?>/admin/suppliers/index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
