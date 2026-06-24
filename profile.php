<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId = current_user_id();
$db = getDB();
$errors = [];

$stmt = $db->prepare('SELECT * FROM users WHERE user_id = :id');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = clean_input($_POST['full_name'] ?? '');
        $phone    = clean_input($_POST['phone'] ?? '');

        if ($fullName === '' || strlen($fullName) < 2) {
            $errors[] = 'Please enter a valid name.';
        }
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            $errors[] = 'Please enter a valid 10-digit phone number.';
        }

        if (empty($errors)) {
            $db->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE user_id = :id')
               ->execute([':name' => $fullName, ':phone' => $phone, ':id' => $userId]);
            $_SESSION['user_name'] = $fullName;
            set_flash('success', 'Profile updated successfully.');
            redirect(SITE_URL . '/profile.php');
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (!is_strong_password($new)) {
            $errors[] = 'New password must be at least 8 characters with a letter and a number.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } else {
            $newHash = password_hash($new, PASSWORD_BCRYPT);
            $db->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :id')
               ->execute([':hash' => $newHash, ':id' => $userId]);
            set_flash('success', 'Password changed successfully.');
            redirect(SITE_URL . '/profile.php');
        }
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container" style="max-width:700px;">
        <h2 class="fw-bold mb-4">My Profile</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <h5 class="fw-bold mb-3">Profile Details</h5>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="mb-3">
                    <label class="form-label small">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Email (cannot be changed)</label>
                    <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Phone</label>
                    <input type="text" name="phone" class="form-control" maxlength="10" value="<?= e($user['phone']) ?>" required>
                </div>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Save Changes</button>
            </form>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h5 class="fw-bold mb-3">Change Password</h5>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                    <label class="form-label small">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Update Password</button>
            </form>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
