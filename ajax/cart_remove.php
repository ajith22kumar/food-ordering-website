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
$userId     = current_user_id();
$db = getDB();

$stmt = $db->prepare(
    'DELETE ci FROM cart_items ci
     JOIN carts c ON c.cart_id = ci.cart_id
     WHERE ci.cart_item_id = :id AND c.user_id = :uid'
);
$stmt->execute([':id' => $cartItemId, ':uid' => $userId]);

echo json_encode(['success' => true, 'cart_count' => get_cart_item_count($userId)]);
