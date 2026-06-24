<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = getDB();
$stmt = $db->prepare(
    'SELECT * FROM orders WHERE user_id = :uid ORDER BY placed_at DESC'
);
$stmt->execute([':uid' => current_user_id()]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
include __DIR__ . '/includes/templates/header.php';

$statusColors = [
    'pending'          => 'secondary',
    'confirmed'        => 'info',
    'preparing'        => 'warning',
    'out_for_delivery' => 'primary',
    'delivered'        => 'success',
    'cancelled'        => 'danger',
];
?>

<section class="py-5">
    <div class="container">
        <h2 class="fw-bold mb-4">My Orders</h2>

        <?php if (empty($orders)): ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-receipt fs-1 text-muted mb-3"></i>
                <p class="text-muted mb-3">You haven't placed any orders yet.</p>
                <a href="<?= SITE_URL ?>/menu.php" class="btn btn-primary rounded-pill px-4">Order Now</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="card border-0 shadow-sm rounded-4 mb-3 p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-1">#<?= e($order['order_number']) ?></h6>
                            <p class="text-muted small mb-0"><?= date('d M Y, h:i A', strtotime($order['placed_at'])) ?></p>
                        </div>
                        <span class="badge bg-<?= $statusColors[$order['order_status']] ?? 'secondary' ?> px-3 py-2">
                            <?= ucwords(str_replace('_', ' ', $order['order_status'])) ?>
                        </span>
                        <div class="text-end">
                            <p class="fw-bold mb-0"><?= format_price((float) $order['total_amount']) ?></p>
                            <p class="text-muted small mb-0"><?= strtoupper($order['payment_method']) ?> &middot; <?= ucfirst($order['payment_status']) ?></p>
                        </div>
                        <a href="<?= SITE_URL ?>/order-details.php?id=<?= (int) $order['order_id'] ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
