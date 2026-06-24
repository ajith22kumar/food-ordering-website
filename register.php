<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(SITE_URL . '/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $fullName = clean_input($_POST['full_name'] ?? '');
    $email    = clean_input($_POST['email'] ?? '');
    $phone    = clean_input($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || strlen($fullName) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($phone === '' || !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Please enter a valid 10-digit phone number.';
    }
    if (!is_strong_password($password)) {
        $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $result = register_user($fullName, $email, $phone, $password);
        if ($result['success']) {
            set_flash('success', $result['message'] . ' Please log in.');
            redirect(SITE_URL . '/login.php');
        } else {
            $errors[] = $result['message'];
        }
    }
}

$pageTitle = 'Create Account';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm border-0 rounded-4 p-4" data-aos="fade-up">
                    <h3 class="fw-bold text-center mb-1">Create Your Account</h3>
                    <p class="text-muted text-center mb-4">Join <?= SITE_NAME ?> and start ordering</p>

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
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" required
                                   value="<?= e($_POST['full_name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" maxlength="10" required
                                   value="<?= e($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                            <small class="text-muted">Min 8 characters, 1 letter, 1 number.</small>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2">Sign Up</button>
                    </form>
                    <p class="text-center mt-4 mb-0">Already have an account?
                        <a href="<?= SITE_URL ?>/login.php" class="text-primary fw-semibold">Login</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
