<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please log in first.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$cartItemId = (int) ($_POST['cart_item_id'] ?? 0);
$quantity   = (int) ($_POST['quantity'] ?? 1);
$userId     = current_user_id();
$db = getDB();

// Ensure the cart item actually belongs to this user (prevent tampering with other carts).
$stmt = $db->prepare(
    'SELECT ci.cart_item_id, ci.food_id, f.stock_quantity
     FROM cart_items ci
     JOIN carts c ON c.cart_id = ci.cart_id
     JOIN foods f ON f.food_id = ci.food_id
     WHERE ci.cart_item_id = :id AND c.user_id = :uid'
);
$stmt->execute([':id' => $cartItemId, ':uid' => $userId]);
$item = $stmt->fetch();

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
    exit;
}

if ($quantity <= 0) {
    $db->prepare('DELETE FROM cart_items WHERE cart_item_id = :id')->execute([':id' => $cartItemId]);
    echo json_encode(['success' => true, 'removed' => true]);
    exit;
}

if ($quantity > $item['stock_quantity']) {
    echo json_encode(['success' => false, 'message' => 'Only ' . $item['stock_quantity'] . ' left in stock.']);
    exit;
}

$db->prepare('UPDATE cart_items SET quantity = :qty WHERE cart_item_id = :id')
   ->execute([':qty' => $quantity, ':id' => $cartItemId]);

echo json_encode(['success' => true, 'removed' => false]);
