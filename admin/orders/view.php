<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();
$orderId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $newStatus = clean_input($_POST['order_status'] ?? '');
    $validStatuses = ['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'];
    if (in_array($newStatus, $validStatuses, true)) {
        $deliveredAt = $newStatus === 'delivered' ? ', delivered_at = NOW()' : '';
        $db->prepare("UPDATE orders SET order_status = :status $deliveredAt WHERE order_id = :id")
           ->execute([':status' => $newStatus, ':id' => $orderId]);
        set_flash('success', 'Order status updated.');
    }
    redirect(ADMIN_URL . '/orders/view.php?id=' . $orderId);
}

$stmt = $db->prepare(
    'SELECT o.*, u.full_name, u.email, u.phone AS user_phone
     FROM orders o JOIN users u ON u.user_id = o.user_id WHERE o.order_id = :id'
);
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    redirect(ADMIN_URL . '/orders/index.php');
}

$addrStmt = $db->prepare('SELECT * FROM addresses WHERE address_id = :id');
$addrStmt->execute([':id' => $order['address_id']]);
$address = $addrStmt->fetch();

$itemsStmt = $db->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute([':id' => $orderId]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order #' . $order['order_number'];
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card stat-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Items</h6>
            <table class="table">
                <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['food_name']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= format_price((float) $item['unit_price']) ?></td>
                        <td><?= format_price((float) $item['line_total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="text-end">
                <p class="mb-1">Subtotal: <?= format_price((float) $order['subtotal']) ?></p>
                <p class="mb-1 text-success">Discount: -<?= format_price((float) $order['discount_amount']) ?></p>
                <p class="mb-1">Delivery: <?= format_price((float) $order['delivery_fee']) ?></p>
                <p class="mb-1">Tax: <?= format_price((float) $order['tax_amount']) ?></p>
                <h5 class="fw-bold">Total: <?= format_price((float) $order['total_amount']) ?></h5>
            </div>
        </div>

        <div class="card stat-card p-4">
            <h6 class="fw-bold mb-3">Customer & Delivery</h6>
            <p class="mb-1"><strong><?= e($order['full_name']) ?></strong> &middot; <?= e($order['email']) ?> &middot; <?= e($order['user_phone']) ?></p>
            <p class="text-muted small mb-0">
                <?= e($address['address_line1']) ?>, <?= e($address['city']) ?>, <?= e($address['state']) ?> - <?= e($address['postal_code']) ?>
            </p>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card stat-card p-4">
            <h6 class="fw-bold mb-3">Update Status</h6>
            <form method="POST">
                <?= csrf_field() ?>
                <select name="order_status" class="form-select mb-3">
                    <?php foreach (['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary w-100 rounded-pill">Update Status</button>
            </form>
            <hr>
            <p class="small text-muted mb-1">Payment Method: <strong><?= strtoupper($order['payment_method']) ?></strong></p>
            <p class="small text-muted mb-0">Payment Status: <strong><?= ucfirst($order['payment_status']) ?></strong></p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
