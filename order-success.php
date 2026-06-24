<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$orderNumber = clean_input($_GET['order'] ?? '');
$db = getDB();

$stmt = $db->prepare('SELECT * FROM orders WHERE order_number = :num AND user_id = :uid LIMIT 1');
$stmt->execute([':num' => $orderNumber, ':uid' => current_user_id()]);
$order = $stmt->fetch();

if (!$order) {
    redirect(SITE_URL . '/index.php');
}

$pageTitle = 'Order Confirmed';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container text-center" style="max-width:600px;">
        <i class="fa-solid fa-circle-check text-success" style="font-size:5rem;"></i>
        <h2 class="fw-bold mt-4">Order Confirmed!</h2>
        <p class="text-muted">Thank you for your order. We're getting it ready.</p>
        <div class="card border-0 shadow-sm rounded-4 p-4 mt-4 text-start">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Order Number</span>
                <span class="fw-bold"><?= e($order['order_number']) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Total Amount</span>
                <span class="fw-bold"><?= format_price((float) $order['total_amount']) ?></span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-muted">Payment Method</span>
                <span class="fw-bold"><?= strtoupper(e($order['payment_method'])) ?></span>
            </div>
        </div>
        <div class="d-flex gap-2 justify-content-center mt-4">
            <a href="<?= SITE_URL ?>/orders.php" class="btn btn-primary rounded-pill px-4">View My Orders</a>
            <a href="<?= SITE_URL ?>/menu.php" class="btn btn-outline-primary rounded-pill px-4">Order More</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
