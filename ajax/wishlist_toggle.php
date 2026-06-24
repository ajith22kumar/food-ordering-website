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

$foodId = (int) ($_POST['food_id'] ?? 0);
$userId = current_user_id();
$db = getDB();

$stmt = $db->prepare('SELECT wishlist_id FROM wishlist WHERE user_id = :uid AND food_id = :fid');
$stmt->execute([':uid' => $userId, ':fid' => $foodId]);
$existing = $stmt->fetch();

if ($existing) {
    $db->prepare('DELETE FROM wishlist WHERE wishlist_id = :id')->execute([':id' => $existing['wishlist_id']]);
    echo json_encode(['success' => true, 'wishlisted' => false]);
} else {
    $db->prepare('INSERT INTO wishlist (user_id, food_id) VALUES (:uid, :fid)')
       ->execute([':uid' => $userId, ':fid' => $foodId]);
    echo json_encode(['success' => true, 'wishlisted' => true]);
}
