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

$foodId   = (int) ($_POST['food_id'] ?? 0);
$quantity = max(1, (int) ($_POST['quantity'] ?? 1));
$userId   = current_user_id();

$db = getDB();

$stmt = $db->prepare('SELECT price, discount_percent, stock_quantity FROM foods WHERE food_id = :id AND is_active = 1');
$stmt->execute([':id' => $foodId]);
$food = $stmt->fetch();

if (!$food) {
    echo json_encode(['success' => false, 'message' => 'Food item not found.']);
    exit;
}
if ($food['stock_quantity'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Not enough stock available.']);
    exit;
}

$unitPrice = get_discounted_price((float) $food['price'], (float) $food['discount_percent']);
$cartId    = get_or_create_cart_id($userId);

// Upsert: if the item is already in the cart, increase quantity instead of duplicating.
$stmt = $db->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = :cid AND food_id = :fid');
$stmt->execute([':cid' => $cartId, ':fid' => $foodId]);
$existing = $stmt->fetch();

if ($existing) {
    $newQty = $existing['quantity'] + $quantity;
    $db->prepare('UPDATE cart_items SET quantity = :qty, unit_price = :price WHERE cart_item_id = :id')
       ->execute([':qty' => $newQty, ':price' => $unitPrice, ':id' => $existing['cart_item_id']]);
} else {
    $db->prepare(
        'INSERT INTO cart_items (cart_id, food_id, quantity, unit_price) VALUES (:cid, :fid, :qty, :price)'
    )->execute([':cid' => $cartId, ':fid' => $foodId, ':qty' => $quantity, ':price' => $unitPrice]);
}

echo json_encode(['success' => true, 'message' => 'Added to cart.', 'cart_count' => get_cart_item_count($userId)]);
