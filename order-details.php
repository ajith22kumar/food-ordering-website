<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId  = current_user_id();
$orderId = (int) ($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare('SELECT * FROM orders WHERE order_id = :id AND user_id = :uid LIMIT 1');
$stmt->execute([':id' => $orderId, ':uid' => $userId]);
$order = $stmt->fetch();

if (!$order) {
    redirect(SITE_URL . '/orders.php');
}

$addrStmt = $db->prepare('SELECT * FROM addresses WHERE address_id = :id');
$addrStmt->execute([':id' => $order['address_id']]);
$address = $addrStmt->fetch();

$itemsStmt = $db->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute([':id' => $orderId]);
$items = $itemsStmt->fetchAll();

$reviewErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    require_csrf();
    $foodId  = (int) ($_POST['food_id'] ?? 0);
    $rating  = (int) ($_POST['rating'] ?? 0);
    $comment = clean_input($_POST['comment'] ?? '');

    if ($order['order_status'] !== 'delivered') {
        $reviewErrors[] = 'You can only review items from delivered orders.';
    } elseif ($rating < 1 || $rating > 5) {
        $reviewErrors[] = 'Please select a rating between 1 and 5.';
    } else {
        try {
            $db->prepare(
                'INSERT INTO reviews (food_id, user_id, order_id, rating, comment) VALUES (:fid, :uid, :oid, :rating, :comment)'
            )->execute([':fid' => $foodId, ':uid' => $userId, ':oid' => $orderId, ':rating' => $rating, ':comment' => $comment]);

            // Recalculate aggregate rating for the food item.
            $agg = $db->prepare('SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE food_id = :fid AND is_approved = 1');
            $agg->execute([':fid' => $foodId]);
            $aggRow = $agg->fetch();
            $db->prepare('UPDATE foods SET rating_avg = :avg, rating_count = :cnt WHERE food_id = :fid')
               ->execute([':avg' => round($aggRow['avg_r'], 2), ':cnt' => $aggRow['cnt'], ':fid' => $foodId]);

            set_flash('success', 'Thanks for your review!');
            redirect(SITE_URL . '/order-details.php?id=' . $orderId);
        } catch (PDOException $e) {
            $reviewErrors[] = 'You may have already reviewed this item for this order.';
        }
    }
}

$pageTitle = 'Order #' . $order['order_number'];
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container" style="max-width:800px;">
        <h2 class="fw-bold mb-1">Order #<?= e($order['order_number']) ?></h2>
        <p class="text-muted mb-4"><?= date('d M Y, h:i A', strtotime($order['placed_at'])) ?></p>

        <?php if (!empty($reviewErrors)): ?>
            <div class="alert alert-danger"><?php foreach ($reviewErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <h6 class="fw-bold mb-3">Items</h6>
            <?php foreach ($items as $item): ?>
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <p class="mb-0 fw-semibold"><?= e($item['food_name']) ?></p>
                        <p class="text-muted small mb-0">Qty: <?= (int) $item['quantity'] ?> &times; <?= format_price((float) $item['unit_price']) ?></p>
                    </div>
                    <div class="text-end">
                        <p class="fw-bold mb-1"><?= format_price((float) $item['line_total']) ?></p>
                        <?php if ($order['order_status'] === 'delivered'): ?>
                            <button class="btn btn-sm btn-outline-warning review-btn" data-food-id="<?= (int) $item['food_id'] ?>" data-bs-toggle="modal" data-bs-target="#reviewModal">
                                <i class="fa-regular fa-star"></i> Review
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="mt-3">
                <div class="d-flex justify-content-between small"><span>Subtotal</span><span><?= format_price((float) $order['subtotal']) ?></span></div>
                <div class="d-flex justify-content-between small text-success"><span>Discount</span><span>- <?= format_price((float) $order['discount_amount']) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Delivery Fee</span><span><?= format_price((float) $order['delivery_fee']) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Tax</span><span><?= format_price((float) $order['tax_amount']) ?></span></div>
                <hr>
                <div class="d-flex justify-content-between fw-bold"><span>Total</span><span><?= format_price((float) $order['total_amount']) ?></span></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h6 class="fw-bold mb-2">Delivery Address</h6>
            <p class="mb-0"><?= e($address['recipient_name']) ?> &middot; <?= e($address['phone']) ?></p>
            <p class="text-muted small mb-0">
                <?= e($address['address_line1']) ?>, <?= e($address['city']) ?>, <?= e($address['state']) ?> - <?= e($address['postal_code']) ?>
            </p>
        </div>
    </div>
</section>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4">
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit_review">
                <input type="hidden" name="food_id" id="modalFoodId">
                <div class="modal-header">
                    <h5 class="modal-title">Rate this dish</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 text-center fs-3" id="starRating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fa-regular fa-star star-icon" data-value="<?= $i ?>" style="cursor:pointer;color:#ffc107;"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="ratingInput" value="0">
                    <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.review-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('modalFoodId').value = this.dataset.foodId;
    });
});
document.querySelectorAll('.star-icon').forEach(star => {
    star.addEventListener('click', function () {
        const value = parseInt(this.dataset.value);
        document.getElementById('ratingInput').value = value;
        document.querySelectorAll('.star-icon').forEach(s => {
            s.className = parseInt(s.dataset.value) <= value ? 'fa-solid fa-star star-icon' : 'fa-regular fa-star star-icon';
        });
    });
});
</script>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
