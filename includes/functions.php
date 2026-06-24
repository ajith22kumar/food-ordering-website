<?php
/**
 * includes/functions.php
 * Reusable helper functions shared across user-facing pages.
 */

/**
 * Get the effective (discounted) price of a food item.
 */
function get_discounted_price(float $price, float $discountPercent): float
{
    if ($discountPercent <= 0) {
        return $price;
    }
    return round($price - ($price * $discountPercent / 100), 2);
}

/**
 * Format a number as currency for display (INR by default).
 */
function format_price(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

/**
 * Get or create the cart row for a given user.
 */
function get_or_create_cart_id(int $userId): int
{
    $db = getDB();
    $stmt = $db->prepare('SELECT cart_id FROM carts WHERE user_id = :uid');
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();

    if ($row) {
        return (int) $row['cart_id'];
    }

    $db->prepare('INSERT INTO carts (user_id) VALUES (:uid)')->execute([':uid' => $userId]);
    return (int) $db->lastInsertId();
}

/**
 * Get number of distinct items in a user's cart (for the navbar badge).
 */
function get_cart_item_count(int $userId): int
{
    $db = getDB();
    $stmt = $db->prepare(
        'SELECT COALESCE(SUM(ci.quantity), 0) AS total_qty
         FROM cart_items ci
         JOIN carts c ON c.cart_id = ci.cart_id
         WHERE c.user_id = :uid'
    );
    $stmt->execute([':uid' => $userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Get all cart items (with food details) for a user, including line totals.
 */
function get_cart_items(int $userId): array
{
    $db = getDB();
    $stmt = $db->prepare(
        'SELECT ci.cart_item_id, ci.quantity, ci.unit_price, ci.special_request,
                f.food_id, f.name, f.discount_percent, f.stock_quantity,
                (SELECT image_path FROM food_images WHERE food_id = f.food_id AND is_primary = 1 LIMIT 1) AS image
         FROM cart_items ci
         JOIN carts c ON c.cart_id = ci.cart_id
         JOIN foods f ON f.food_id = ci.food_id
         WHERE c.user_id = :uid
         ORDER BY ci.cart_item_id DESC'
    );
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Calculate cart subtotal from cart items array (each item must have unit_price & quantity).
 */
function calculate_cart_subtotal(array $cartItems): float
{
    $subtotal = 0.0;
    foreach ($cartItems as $item) {
        $subtotal += $item['unit_price'] * $item['quantity'];
    }
    return round($subtotal, 2);
}

/**
 * Generate a unique, human-readable order number.
 */
function generate_order_number(): string
{
    return 'ORD' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

/**
 * Validate and fetch an active coupon by code. Returns null if invalid/expired.
 */
function get_valid_coupon(string $code, float $orderSubtotal): ?array
{
    $db = getDB();
    $stmt = $db->prepare(
        'SELECT * FROM coupons
         WHERE code = :code AND is_active = 1
           AND NOW() BETWEEN valid_from AND valid_until
         LIMIT 1'
    );
    $stmt->execute([':code' => $code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return null;
    }
    if ($orderSubtotal < (float) $coupon['min_order_amount']) {
        return null;
    }
    if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
        return null;
    }
    return $coupon;
}

/**
 * Calculate discount amount for a coupon against a subtotal.
 */
function calculate_coupon_discount(array $coupon, float $subtotal): float
{
    if ($coupon['discount_type'] === 'flat') {
        $discount = (float) $coupon['discount_value'];
    } else {
        $discount = round($subtotal * ((float) $coupon['discount_value'] / 100), 2);
    }
    if ($coupon['max_discount_amount'] !== null) {
        $discount = min($discount, (float) $coupon['max_discount_amount']);
    }
    return min($discount, $subtotal);
}

/**
 * Redirect helper.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Flash message helpers (stored in session, shown once).
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
