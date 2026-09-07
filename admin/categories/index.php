<?php
/**
 * Admin — Categories CRUD
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Categories';
$pageSubtitle = 'Organize flowers by category.';
$pdo = getDB();
$errors = [];

// Handle create / update / toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        flash('error', 'Invalid security token.');
        header('Location: ' . APP_URL . '/admin/categories/index.php');
        exit;
    }

    $action = $_POST['action'] ?? 'create';

    if ($action === 'create') {
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '') {
            flash('error', 'Category name is required.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO categories (category_name, description, status, created_at) VALUES (?, ?, ?, NOW())'
            );
            $stmt->execute([$name, $desc ?: null, $status]);
            flash('success', 'Category created successfully.');
        }
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($id <= 0 || $name === '') {
            flash('error', 'Invalid category data.');
        } else {
            $stmt = $pdo->prepare(
                'UPDATE categories SET category_name = ?, description = ?, status = ? WHERE id = ?'
            );
            $stmt->execute([$name, $desc ?: null, $status, $id]);
            flash('success', 'Category updated successfully.');
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT status FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $cur = $stmt->fetchColumn();
        if ($cur) {
            $new = $cur === 'active' ? 'inactive' : 'active';
            $pdo->prepare('UPDATE categories SET status = ? WHERE id = ?')->execute([$new, $id]);
            flash('success', 'Category status updated.');
        }
    }

    header('Location: ' . APP_URL . '/admin/categories/index.php');
    exit;
}

$categories = $pdo->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM flowers f WHERE f.category_id = c.id) AS flower_count
     FROM categories c
     ORDER BY c.category_name ASC"
)->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/flowers/index.php" class="btn btn-ghost"><i class="fas fa-spa me-1"></i>Flowers</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="fas fa-plus me-1"></i>Add Category
        </button>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($categories)): ?>
        <?= emptyState('No categories', 'Create your first category to organize flowers.') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Flowers</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td class="fw-semibold"><?= e($cat['category_name']) ?></td>
                    <td><?= e($cat['description'] ?? '—') ?></td>
                    <td><?= (int) $cat['flower_count'] ?></td>
                    <td>
                        <?php if ($cat['status'] === 'active'): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns">
                            <button type="button" class="btn-icon" title="Edit"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editCategoryModal"
                                    data-id="<?= (int) $cat['id'] ?>"
                                    data-name="<?= e($cat['category_name']) ?>"
                                    data-description="<?= e($cat['description'] ?? '') ?>"
                                    data-status="<?= e($cat['status']) ?>">
                                <i class="fas fa-pen"></i>
                            </button>
                            <form method="post" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                <button type="submit" class="btn-icon" title="Toggle status"
                                        data-confirm="Toggle status for <?= e($cat['category_name']) ?>?">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title">Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="category_name">Category Name <span class="text-danger">*</span></label>
                    <input type="text" name="category_name" id="category_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="description">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Category</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="edit_category_name">Category Name <span class="text-danger">*</span></label>
                    <input type="text" name="category_name" id="edit_category_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="edit_description">Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label" for="edit_status">Status</label>
                    <select name="status" id="edit_status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('editCategoryModal')?.addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    if (!btn) return;
    document.getElementById('edit_id').value = btn.getAttribute('data-id') || '';
    document.getElementById('edit_category_name').value = btn.getAttribute('data-name') || '';
    document.getElementById('edit_description').value = btn.getAttribute('data-description') || '';
    document.getElementById('edit_status').value = btn.getAttribute('data-status') || 'active';
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
