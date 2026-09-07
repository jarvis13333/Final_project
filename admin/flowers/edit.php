<?php
/**
 * Admin — Edit flower
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM flowers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$flower = $stmt->fetch();

if (!$flower) {
    flash('error', 'Flower not found.');
    header('Location: ' . APP_URL . '/admin/flowers/index.php');
    exit;
}

$pageTitle = 'Edit Flower';
$pageSubtitle = 'Update ' . $flower['flower_name'];
$categories = $pdo->query("SELECT id, category_name FROM categories WHERE status = 'active' ORDER BY category_name")->fetchAll();
$errors = [];
$form = [
    'flower_name' => $flower['flower_name'],
    'category_id' => (int) $flower['category_id'],
    'description' => $flower['description'] ?? '',
    'shelf_life_days' => (int) $flower['shelf_life_days'],
    'recommended_temperature' => $flower['recommended_temperature'] ?? '',
    'minimum_stock' => (int) $flower['minimum_stock'],
    'maximum_stock' => (int) $flower['maximum_stock'],
    'purchase_price' => (float) $flower['purchase_price'],
    'selling_price' => (float) $flower['selling_price'],
    'status' => $flower['status'],
    'image' => $flower['image'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $form['flower_name'] = trim($_POST['flower_name'] ?? '');
        $form['category_id'] = (int) ($_POST['category_id'] ?? 0);
        $form['description'] = trim($_POST['description'] ?? '');
        $form['shelf_life_days'] = (int) ($_POST['shelf_life_days'] ?? 0);
        $form['recommended_temperature'] = trim($_POST['recommended_temperature'] ?? '');
        $form['minimum_stock'] = (int) ($_POST['minimum_stock'] ?? 0);
        $form['maximum_stock'] = (int) ($_POST['maximum_stock'] ?? 0);
        $form['purchase_price'] = (float) ($_POST['purchase_price'] ?? 0);
        $form['selling_price'] = (float) ($_POST['selling_price'] ?? 0);
        $form['status'] = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($form['flower_name'] === '') {
            $errors[] = 'Flower name is required.';
        }
        if ($form['category_id'] <= 0) {
            $errors[] = 'Please select a category.';
        }
        if ($form['shelf_life_days'] <= 0) {
            $errors[] = 'Shelf life must be a positive number.';
        }
        if ($form['minimum_stock'] < 0 || $form['maximum_stock'] < 0) {
            $errors[] = 'Stock levels cannot be negative.';
        }
        if ($form['minimum_stock'] > $form['maximum_stock']) {
            $errors[] = 'Minimum stock cannot exceed maximum stock.';
        }
        if ($form['purchase_price'] < 0 || $form['selling_price'] < 0) {
            $errors[] = 'Prices cannot be negative.';
        }

        $imageName = $flower['image'];
        if (empty($errors) && !empty($_FILES['image']['name'])) {
            $upload = uploadFlowerImage($_FILES['image']);
            if (!$upload['success']) {
                $errors[] = $upload['message'];
            } elseif ($upload['filename']) {
                $imageName = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $upd = $pdo->prepare(
                'UPDATE flowers SET category_id=?, flower_name=?, description=?, image=?, shelf_life_days=?,
                 recommended_temperature=?, minimum_stock=?, maximum_stock=?, purchase_price=?, selling_price=?,
                 status=?, updated_at=NOW() WHERE id=?'
            );
            $upd->execute([
                $form['category_id'],
                $form['flower_name'],
                $form['description'] ?: null,
                $imageName,
                $form['shelf_life_days'],
                $form['recommended_temperature'] ?: null,
                $form['minimum_stock'],
                $form['maximum_stock'],
                $form['purchase_price'],
                $form['selling_price'],
                $form['status'],
                $id,
            ]);
            flash('success', 'Flower updated successfully.');
            header('Location: ' . APP_URL . '/admin/flowers/index.php');
            exit;
        }
        $form['image'] = $imageName;
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/flowers/view.php?id=<?= $id ?>" class="btn btn-ghost"><i class="fas fa-eye me-1"></i>View</a>
        <a href="<?= e(APP_URL) ?>/admin/flowers/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="card-panel">
    <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="flower_name">Flower Name <span class="text-danger">*</span></label>
                <input type="text" name="flower_name" id="flower_name" class="form-control" required
                       value="<?= e($form['flower_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="category_id">Category <span class="text-danger">*</span></label>
                <select name="category_id" id="category_id" class="form-select" required>
                    <option value="">Select category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Description</label>
                <textarea name="description" id="description" class="form-control" rows="3"><?= e($form['description']) ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="image">Image</label>
                <?php if ($form['image']): ?>
                    <div class="mb-2">
                        <img src="<?= e(flowerImageUrl($form['image'])) ?>" alt="" class="flower-thumb" style="width:64px;height:64px;object-fit:cover;border-radius:8px;">
                        <span class="text-muted small ms-2">Leave empty to keep current image</span>
                    </div>
                <?php endif; ?>
                <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="shelf_life_days">Shelf Life (days) <span class="text-danger">*</span></label>
                <input type="number" name="shelf_life_days" id="shelf_life_days" class="form-control" min="1" required
                       value="<?= e((string) $form['shelf_life_days']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="recommended_temperature">Recommended Temp</label>
                <input type="text" name="recommended_temperature" id="recommended_temperature" class="form-control"
                       value="<?= e($form['recommended_temperature']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="minimum_stock">Minimum Stock <span class="text-danger">*</span></label>
                <input type="number" name="minimum_stock" id="minimum_stock" class="form-control" min="0" required
                       value="<?= e((string) $form['minimum_stock']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="maximum_stock">Maximum Stock <span class="text-danger">*</span></label>
                <input type="number" name="maximum_stock" id="maximum_stock" class="form-control" min="0" required
                       value="<?= e((string) $form['maximum_stock']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="purchase_price">Purchase Price <span class="text-danger">*</span></label>
                <input type="number" name="purchase_price" id="purchase_price" class="form-control" min="0" step="0.01" required
                       value="<?= e(number_format((float) $form['purchase_price'], 2, '.', '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="selling_price">Selling Price <span class="text-danger">*</span></label>
                <input type="number" name="selling_price" id="selling_price" class="form-control" min="0" step="0.01" required
                       value="<?= e(number_format((float) $form['selling_price'], 2, '.', '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="status">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Flower</button>
                <a href="<?= e(APP_URL) ?>/admin/flowers/index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
