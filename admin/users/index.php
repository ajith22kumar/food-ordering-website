<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    require_csrf();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $newStatus = clean_input($_POST['new_status'] ?? 'active');
    if (in_array($newStatus, ['active', 'blocked'], true)) {
        $db->prepare('UPDATE users SET status = :status WHERE user_id = :id')
           ->execute([':status' => $newStatus, ':id' => $userId]);
        set_flash('success', 'User status updated.');
    }
    redirect(ADMIN_URL . '/users/index.php');
}

$users = $db->query(
    "SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.user_id) AS order_count,
            (SELECT COALESCE(SUM(total_amount),0) FROM orders o WHERE o.user_id = u.user_id AND o.payment_status='paid') AS total_spent
     FROM users u ORDER BY u.created_at DESC"
)->fetchAll();

$pageTitle = 'Manage Users';
include __DIR__ . '/../includes/header.php';
?>

<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['phone']) ?></td>
                    <td><?= (int) $u['order_count'] ?></td>
                    <td><?= format_price((float) $u['total_spent']) ?></td>
                    <td><span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'danger' ?>"><?= ucfirst($u['status']) ?></span></td>
                    <td>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                            <input type="hidden" name="new_status" value="<?= $u['status'] === 'active' ? 'blocked' : 'active' ?>">
                            <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                <?= $u['status'] === 'active' ? 'Block' : 'Unblock' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
