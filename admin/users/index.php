<?php
/**
 * Admin — Users list
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Users';
$pageSubtitle = 'Manage admin and staff accounts.';
$pdo = getDB();
$me = currentUser();

// Toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        flash('error', 'Invalid security token.');
    } else {
        $toggleId = (int) $_POST['toggle_id'];
        if ($toggleId === (int) $me['id']) {
            flash('error', 'You cannot deactivate your own account.');
        } else {
            $stmt = $pdo->prepare('SELECT id, status FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$toggleId]);
            $u = $stmt->fetch();
            if (!$u) {
                flash('error', 'User not found.');
            } else {
                $newStatus = $u['status'] === 'active' ? 'inactive' : 'active';
                $pdo->prepare('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$newStatus, $toggleId]);
                flash('success', 'User status updated to ' . $newStatus . '.');
            }
        }
    }
    header('Location: ' . APP_URL . '/admin/users/index.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
if (in_array($role, ['admin', 'staff'], true)) {
    $where[] = 'role = ?';
    $params[] = $role;
}
if (in_array($status, ['active', 'inactive'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page, 15);

$stmt = $pdo->prepare(
    "SELECT u.*,
        (SELECT COUNT(*) FROM inventory_transactions t WHERE t.created_by = u.id) AS tx_count,
        (SELECT COUNT(*) FROM wastage w WHERE w.recorded_by = u.id) AS waste_count,
        (SELECT COUNT(*) FROM purchase_orders po WHERE po.created_by = u.id) AS po_count
     FROM users u
     WHERE {$whereSql}
     ORDER BY u.name ASC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$queryParams = array_filter([
    'q' => $q !== '' ? $q : null,
    'role' => $role !== '' ? $role : null,
    'status' => $status !== '' ? $status : null,
]);
$baseUrl = APP_URL . '/admin/users/index.php' . ($queryParams ? '?' . http_build_query($queryParams) : '');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-toolbar">
    <div class="left">
        <form method="get" class="filter-bar">
            <input type="text" name="q" class="form-control" placeholder="Search name or email…" value="<?= e($q) ?>">
            <select name="role" class="form-select">
                <option value="">All Roles</option>
                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="staff" <?= $role === 'staff' ? 'selected' : '' ?>>Staff</option>
            </select>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="btn btn-ghost"><i class="fas fa-filter me-1"></i>Filter</button>
        </form>
    </div>
    <div class="right">
        <a href="<?= e(APP_URL) ?>/admin/users/create.php" class="btn btn-primary"><i class="fas fa-user-plus me-1"></i>Add User</a>
    </div>
</div>

<div class="table-panel">
    <?php if (empty($users)): ?>
        <?= emptyState('No users found', 'Create an account to get started.', APP_URL . '/admin/users/create.php', 'Add User') ?>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table-app">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Activity</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u):
                $hasHistory = ((int)$u['tx_count'] + (int)$u['waste_count'] + (int)$u['po_count']) > 0;
                $isSelf = (int)$u['id'] === (int)$me['id'];
            ?>
                <tr>
                    <td class="fw-semibold">
                        <?= e($u['name']) ?>
                        <?php if ($isSelf): ?><span class="badge badge-info ms-1">You</span><?php endif; ?>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge badge-<?= $u['role'] === 'admin' ? 'success' : 'secondary' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td>
                        <?php if ($u['status'] === 'active'): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted small">
                        <?= (int)$u['tx_count'] ?> tx · <?= (int)$u['waste_count'] ?> waste
                        <?php if ($hasHistory): ?><br><span class="text-muted">Has history — deactivate only</span><?php endif; ?>
                    </td>
                    <td><?= formatDate($u['created_at']) ?></td>
                    <td>
                        <a href="<?= e(APP_URL) ?>/admin/users/edit.php?id=<?= (int)$u['id'] ?>" class="btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
                        <?php if (!$isSelf): ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?> this user?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="toggle_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn-icon" title="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                <i class="fas fa-<?= $u['status'] === 'active' ? 'user-slash' : 'user-check' ?>"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= renderPagination($pager, $baseUrl) ?>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
