<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect(ADMIN_URL . '/index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email    = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both email and password.';
    } else {
        $result = login_admin($email, $password);
        if ($result['success']) {
            redirect(ADMIN_URL . '/index.php');
        } else {
            $errors[] = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?= SITE_NAME ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg,#2c2c54,#1f1f3a); min-height:100vh; display:flex; align-items:center; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-lg rounded-4 p-4">
                <div class="text-center mb-4">
                    <i class="fa-solid fa-user-shield fs-1 text-primary"></i>
                    <h3 class="fw-bold mt-2">Admin Login</h3>
                    <p class="text-muted small"><?= SITE_NAME ?> Control Panel</p>
                </div>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-pill py-2">Login</button>
                </form>
                <p class="text-center mt-3 mb-0 small text-muted">Demo: admin@foodordering.com / Admin@123</p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
