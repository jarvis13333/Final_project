<?php
/**
 * Admin — Create flower
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Add Flower';
$pageSubtitle = 'Create a new flower in the catalog.';
$pdo = getDB();

$categories = $pdo->query("SELECT id, category_name FROM categories WHERE status = 'active' ORDER BY category_name")->fetchAll();
$errors = [];
$form = [
    'flower_name' => '',
    'category_id' => '',
    'description' => '',
    'shelf_life_days' => '7',
    'recommended_temperature' => '',
    'minimum_stock' => '20',
    'maximum_stock' => '200',
    'purchase_price' => '0.00',
    'selling_price' => '0.00',
    'status' => 'active',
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

        $imageName = null;
        if (empty($errors) && !empty($_FILES['image']['name'])) {
            $upload = uploadFlowerImage($_FILES['image']);
            if (!$upload['success']) {
                $errors[] = $upload['message'];
            } else {
                $imageName = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO flowers (category_id, flower_name, description, image, shelf_life_days,
                 recommended_temperature, minimum_stock, maximum_stock, purchase_price, selling_price, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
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
            ]);
            flash('success', 'Flower "' . $form['flower_name'] . '" created successfully.');
            header('Location: ' . APP_URL . '/admin/flowers/index.php');
            exit;
        }
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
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
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="flower_name">Flower Name <span class="text-danger">*</span></label>
                <input type="text" name="flower_name" id="flower_name" class="form-control" required
                       value="<?= e($form['flower_name']) ?>">
                <div class="invalid-feedback">Please enter a flower name.</div>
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
                <div class="invalid-feedback">Please select a category.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Description</label>
                <textarea name="description" id="description" class="form-control" rows="3"><?= e($form['description']) ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="image">Image</label>
                <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                <div class="form-text">JPG, PNG, WEBP or GIF · max 2MB</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="shelf_life_days">Shelf Life (days) <span class="text-danger">*</span></label>
                <input type="number" name="shelf_life_days" id="shelf_life_days" class="form-control" min="1" required
                       value="<?= e((string) $form['shelf_life_days']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="recommended_temperature">Recommended Temp</label>
                <input type="text" name="recommended_temperature" id="recommended_temperature" class="form-control"
                       placeholder="e.g. 2–5°C" value="<?= e($form['recommended_temperature']) ?>">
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
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Flower</button>
                <a href="<?= e(APP_URL) ?>/admin/flowers/index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
