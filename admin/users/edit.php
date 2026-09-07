<?php
/**
 * Admin — Edit user
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pdo = getDB();
$me = currentUser();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    flash('error', 'User not found.');
    header('Location: ' . APP_URL . '/admin/users/index.php');
    exit;
}

$pageTitle = 'Edit User';
$pageSubtitle = 'Update ' . $user['name'];
$errors = [];
$form = [
    'name' => $user['name'],
    'email' => $user['email'],
    'password' => '',
    'role' => $user['role'],
    'status' => $user['status'],
];
$isSelf = (int) $user['id'] === (int) $me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token.';
    } else {
        $form['name'] = trim($_POST['name'] ?? '');
        $form['email'] = trim($_POST['email'] ?? '');
        $form['password'] = $_POST['password'] ?? '';
        $form['role'] = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';
        $form['status'] = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($form['name'] === '') {
            $errors[] = 'Name is required.';
        }
        if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email is required.';
        }
        if ($form['password'] !== '' && strlen($form['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($isSelf && $form['status'] === 'inactive') {
            $errors[] = 'You cannot deactivate your own account.';
            $form['status'] = 'active';
        }
        if ($isSelf && $form['role'] !== 'admin') {
            $errors[] = 'You cannot remove your own admin role.';
            $form['role'] = 'admin';
        }

        if (empty($errors)) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $chk->execute([$form['email'], $id]);
            if ($chk->fetch()) {
                $errors[] = 'This email is already registered.';
            }
        }

        if (empty($errors)) {
            if ($form['password'] !== '') {
                $hash = password_hash($form['password'], PASSWORD_DEFAULT);
                $upd = $pdo->prepare(
                    'UPDATE users SET name=?, email=?, password=?, role=?, status=?, updated_at=NOW() WHERE id=?'
                );
                $upd->execute([$form['name'], $form['email'], $hash, $form['role'], $form['status'], $id]);
            } else {
                $upd = $pdo->prepare(
                    'UPDATE users SET name=?, email=?, role=?, status=?, updated_at=NOW() WHERE id=?'
                );
                $upd->execute([$form['name'], $form['email'], $form['role'], $form['status'], $id]);
            }

            // Refresh session if editing self
            if ($isSelf) {
                $_SESSION['user_name'] = $form['name'];
                $_SESSION['user_email'] = $form['email'];
                $_SESSION['user_role'] = $form['role'];
            }

            flash('success', 'User updated successfully.');
            header('Location: ' . APP_URL . '/admin/users/index.php');
            exit;
        }
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left"></div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/users/index.php" class="btn btn-ghost"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card-panel">
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name" class="form-control" required value="<?= e($form['name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" id="email" class="form-control" required value="<?= e($form['email']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" minlength="6" autocomplete="new-password" placeholder="Leave blank to keep current">
                <div class="form-text">Leave blank to keep the current password.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="role">Role</label>
                <select name="role" id="role" class="form-select" <?= $isSelf ? 'disabled' : '' ?>>
                    <option value="staff" <?= $form['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                    <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
                <?php if ($isSelf): ?><input type="hidden" name="role" value="admin"><?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="status">Status</label>
                <select name="status" id="status" class="form-select" <?= $isSelf ? 'disabled' : '' ?>>
                    <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
                <?php if ($isSelf): ?><input type="hidden" name="status" value="active"><?php endif; ?>
            </div>
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Changes</button>
                <a href="<?= e(APP_URL) ?>/admin/users/index.php" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
