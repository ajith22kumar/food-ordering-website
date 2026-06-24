<?php
/**
 * admin/includes/header.php
 * Shared admin layout: sidebar + topbar. Expects bootstrap.php already loaded
 * and require_admin_login() already called by the page.
 */
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - Admin' : 'Admin' ?> | <?= SITE_NAME ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="<?= ADMIN_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <!-- Sidebar -->
    <nav class="admin-sidebar bg-dark text-light vh-100 position-fixed" style="width:250px;">
        <div class="p-3 border-bottom border-secondary">
            <h5 class="fw-bold mb-0 text-white"><i class="fa-solid fa-utensils text-primary"></i> <?= SITE_NAME ?></h5>
            <small class="text-secondary">Admin Panel</small>
        </div>
        <ul class="nav flex-column p-2">
            <li class="nav-item"><a class="nav-link text-light <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/index.php"><i class="fa-solid fa-gauge-high me-2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link text-light <?= str_contains($_SERVER['SCRIPT_NAME'], '/foods/') ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/foods/index.php"><i class="fa-solid fa-burger me-2"></i> Foods</a></li>
            <li class="nav-item"><a class="nav-link text-light <?= str_contains($_SERVER['SCRIPT_NAME'], '/categories/') ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/categories/index.php"><i class="fa-solid fa-list me-2"></i> Categories</a></li>
            <li class="nav-item"><a class="nav-link text-light <?= str_contains($_SERVER['SCRIPT_NAME'], '/orders/') ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/orders/index.php"><i class="fa-solid fa-receipt me-2"></i> Orders</a></li>
            <li class="nav-item"><a class="nav-link text-light <?= str_contains($_SERVER['SCRIPT_NAME'], '/users/') ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/users/index.php"><i class="fa-solid fa-users me-2"></i> Users</a></li>
            <li class="nav-item"><a class="nav-link text-light <?= str_contains($_SERVER['SCRIPT_NAME'], '/coupons/') ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/coupons/index.php"><i class="fa-solid fa-tags me-2"></i> Coupons</a></li>
            <li class="nav-item"><a class="nav-link text-light <?= str_contains($_SERVER['SCRIPT_NAME'], '/reviews/') ? 'active' : '' ?>" href="<?= ADMIN_URL ?>/reviews/index.php"><i class="fa-solid fa-star me-2"></i> Reviews</a></li>
            <li class="nav-item mt-3 border-top border-secondary pt-3">
                <a class="nav-link text-light" href="<?= SITE_URL ?>/index.php" target="_blank"><i class="fa-solid fa-globe me-2"></i> View Site</a>
                <a class="nav-link text-danger" href="<?= ADMIN_URL ?>/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
            </li>
        </ul>
    </nav>

    <!-- Main content -->
    <div class="flex-grow-1" style="margin-left:250px;">
        <div class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center sticky-top">
            <h5 class="fw-bold mb-0"><?= isset($pageTitle) ? e($pageTitle) : 'Dashboard' ?></h5>
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-circle-user fs-5"></i>
                <span><?= e($_SESSION['admin_name'] ?? 'Admin') ?></span>
            </div>
        </div>
        <div class="p-4">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
