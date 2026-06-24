<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(SITE_URL . '/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email    = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both email and password.';
    } else {
        $result = login_user($email, $password);
        if ($result['success']) {
            $redirectTo = $_GET['redirect'] ?? (SITE_URL . '/index.php');
            redirect($redirectTo);
        } else {
            $errors[] = $result['message'];
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm border-0 rounded-4 p-4" data-aos="fade-up">
                    <h3 class="fw-bold text-center mb-1">Welcome Back</h3>
                    <p class="text-muted text-center mb-4">Login to continue ordering</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2">Login</button>
                    </form>
                    <p class="text-center mt-4 mb-0">Don't have an account?
                        <a href="<?= SITE_URL ?>/register.php" class="text-primary fw-semibold">Sign Up</a>
                    </p>
                    <p class="text-center mt-2 mb-0 small text-muted">
                        Demo login: aisha@example.com / User@123
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
