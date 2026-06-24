<?php
/**
 * includes/templates/header.php
 * Shared site header / navbar for all user-facing pages.
 * Expects bootstrap.php to already be included by the calling page.
 */
$cartCount = is_logged_in() ? get_cart_item_count(current_user_id()) : 0;
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' . SITE_NAME : SITE_NAME ?></title>

    <!-- Bootstrap 5 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- AOS Animation -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.1/aos.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Site CSS -->
    <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3 text-primary" href="<?= SITE_URL ?>/index.php">
            <i class="fa-solid fa-utensils"></i> <?= SITE_NAME ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto gap-2">
                <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/menu.php">Menu</a></li>
                <?php if (is_logged_in()): ?>
                <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/orders.php">My Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/wishlist.php">Wishlist</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= SITE_URL ?>/cart.php" class="text-dark position-relative fs-5">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle" style="font-size:.6rem;">
                            <?= $cartCount ?>
                        </span>
                    <?php endif; ?>
                </a>
                <?php if (is_logged_in()): ?>
                    <div class="dropdown">
                        <a href="#" class="text-dark dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-circle-user fs-5"></i> <?= e($_SESSION['user_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/profile.php">My Profile</a></li>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/orders.php">My Orders</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>/logout.php">Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= SITE_URL ?>/login.php" class="btn btn-outline-primary btn-sm">Login</a>
                    <a href="<?= SITE_URL ?>/register.php" class="btn btn-primary btn-sm">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main>
<?php if ($flash): ?>
    <script>
        window.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                icon: '<?= e($flash['type']) ?>',
                text: '<?= e($flash['message']) ?>',
                confirmButtonColor: '#fd5c63'
            });
        });
    </script>
<?php endif; ?>
