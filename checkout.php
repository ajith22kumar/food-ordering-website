<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId = current_user_id();
$db = getDB();

$cartItems = get_cart_items($userId);
if (empty($cartItems)) {
    set_flash('warning', 'Your cart is empty.');
    redirect(SITE_URL . '/menu.php');
}

$addrStmt = $db->prepare('SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC, address_id DESC');
$addrStmt->execute([':uid' => $userId]);
$addresses = $addrStmt->fetchAll();

if (empty($addresses)) {
    set_flash('warning', 'Please add a delivery address before checking out.');
    redirect(SITE_URL . '/addresses.php');
}

$subtotal       = calculate_cart_subtotal($cartItems);
$appliedCoupon  = null;
$couponDiscount = 0.0;
$errors         = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    // ---- Apply coupon (re-render page with discount, no order yet) ----
    if ($action === 'apply_coupon') {
        $code = clean_input($_POST['coupon_code'] ?? '');
        $coupon = get_valid_coupon($code, $subtotal);
        if ($coupon) {
            $appliedCoupon  = $coupon;
            $couponDiscount = calculate_coupon_discount($coupon, $subtotal);
            $_SESSION['checkout_coupon'] = $coupon['coupon_id'];
        } else {
            $errors[] = 'Invalid, expired, or non-applicable coupon code.';
            unset($_SESSION['checkout_coupon']);
        }
    }

    // ---- Place order ----
    if ($action === 'place_order') {
        $addressId     = (int) ($_POST['address_id'] ?? 0);
        $paymentMethod = clean_input($_POST['payment_method'] ?? 'cod');

        $validAddress = false;
        foreach ($addresses as $a) {
            if ((int) $a['address_id'] === $addressId) {
                $validAddress = true;
                break;
            }
        }
        if (!$validAddress) {
            $errors[] = 'Please select a valid delivery address.';
        }
        if (!in_array($paymentMethod, ['cod', 'razorpay', 'stripe'], true)) {
            $errors[] = 'Please select a valid payment method.';
        }

        // Re-validate coupon from session (prevents tampering with discount via hidden fields)
        if (!empty($_SESSION['checkout_coupon'])) {
            $couponRow = $db->prepare('SELECT * FROM coupons WHERE coupon_id = :id');
            $couponRow->execute([':id' => $_SESSION['checkout_coupon']]);
            $couponRow = $couponRow->fetch();
            if ($couponRow) {
                $appliedCoupon  = $couponRow;
                $couponDiscount = calculate_coupon_discount($couponRow, $subtotal);
            }
        }

        // Re-check stock for every item right before placing the order.
        foreach ($cartItems as $item) {
            if ($item['quantity'] > $item['stock_quantity']) {
                $errors[] = e($item['name']) . ' no longer has enough stock.';
            }
        }

        if (empty($errors)) {
            $deliveryFee = $subtotal >= FREE_DELIVERY_THRESHOLD ? 0.00 : DEFAULT_DELIVERY_FEE;
            $taxableAmt  = max(0, $subtotal - $couponDiscount);
            $taxAmount   = round($taxableAmt * (TAX_PERCENT / 100), 2);
            $totalAmount = round($taxableAmt + $deliveryFee + $taxAmount, 2);

            try {
                $db->beginTransaction();

                $orderNumber = generate_order_number();
                $paymentStatus = $paymentMethod === 'cod' ? 'pending' : 'paid'; // demo: non-COD treated as paid instantly

                $stmt = $db->prepare(
                    'INSERT INTO orders (order_number, user_id, address_id, coupon_id, subtotal, discount_amount,
                                          delivery_fee, tax_amount, total_amount, order_status, payment_method, payment_status)
                     VALUES (:num, :uid, :addr, :coupon, :sub, :disc, :fee, :tax, :total, "confirmed", :method, :pstatus)'
                );
                $stmt->execute([
                    ':num' => $orderNumber, ':uid' => $userId, ':addr' => $addressId,
                    ':coupon' => $appliedCoupon['coupon_id'] ?? null,
                    ':sub' => $subtotal, ':disc' => $couponDiscount, ':fee' => $deliveryFee,
                    ':tax' => $taxAmount, ':total' => $totalAmount, ':method' => $paymentMethod, ':pstatus' => $paymentStatus,
                ]);
                $orderId = (int) $db->lastInsertId();

                $itemStmt = $db->prepare(
                    'INSERT INTO order_items (order_id, food_id, food_name, quantity, unit_price, line_total)
                     VALUES (:oid, :fid, :name, :qty, :price, :total)'
                );
                $stockStmt = $db->prepare('UPDATE foods SET stock_quantity = stock_quantity - :qty WHERE food_id = :fid');

                foreach ($cartItems as $item) {
                    $lineTotal = $item['unit_price'] * $item['quantity'];
                    $itemStmt->execute([
                        ':oid' => $orderId, ':fid' => $item['food_id'], ':name' => $item['name'],
                        ':qty' => $item['quantity'], ':price' => $item['unit_price'], ':total' => $lineTotal,
                    ]);
                    $stockStmt->execute([':qty' => $item['quantity'], ':fid' => $item['food_id']]);
                }

                $db->prepare(
                    'INSERT INTO payments (order_id, gateway, transaction_ref, amount, currency, status)
                     VALUES (:oid, :gateway, :ref, :amount, "INR", :status)'
                )->execute([
                    ':oid' => $orderId,
                    ':gateway' => $paymentMethod,
                    ':ref' => strtoupper($paymentMethod) . '-' . $orderNumber,
                    ':amount' => $totalAmount,
                    ':status' => $paymentMethod === 'cod' ? 'initiated' : 'success',
                ]);

                if ($appliedCoupon) {
                    $db->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE coupon_id = :id')
                       ->execute([':id' => $appliedCoupon['coupon_id']]);
                }

                // Clear the cart now that the order is placed.
                $cartIdRow = $db->prepare('SELECT cart_id FROM carts WHERE user_id = :uid');
                $cartIdRow->execute([':uid' => $userId]);
                $cid = $cartIdRow->fetchColumn();
                $db->prepare('DELETE FROM cart_items WHERE cart_id = :cid')->execute([':cid' => $cid]);

                $db->prepare(
                    'INSERT INTO notifications (user_id, title, message, type)
                     VALUES (:uid, "Order Placed", :msg, "order")'
                )->execute([':uid' => $userId, ':msg' => "Your order $orderNumber has been placed successfully."]);

                $db->commit();
                unset($_SESSION['checkout_coupon']);

                redirect(SITE_URL . '/order-success.php?order=' . urlencode($orderNumber));
            } catch (Exception $e) {
                $db->rollBack();
                error_log('Order placement failed: ' . $e->getMessage());
                $errors[] = 'Something went wrong while placing your order. Please try again.';
            }
        }
    }
}

// Recompute discount on normal page load if coupon already in session
if (!$appliedCoupon && !empty($_SESSION['checkout_coupon'])) {
    $couponRow = $db->prepare('SELECT * FROM coupons WHERE coupon_id = :id');
    $couponRow->execute([':id' => $_SESSION['checkout_coupon']]);
    $couponRow = $couponRow->fetch();
    if ($couponRow) {
        $appliedCoupon  = $couponRow;
        $couponDiscount = calculate_coupon_discount($couponRow, $subtotal);
    }
}

$deliveryFee = $subtotal >= FREE_DELIVERY_THRESHOLD ? 0.00 : DEFAULT_DELIVERY_FEE;
$taxableAmt  = max(0, $subtotal - $couponDiscount);
$taxAmount   = round($taxableAmt * (TAX_PERCENT / 100), 2);
$totalAmount = round($taxableAmt + $deliveryFee + $taxAmount, 2);

$pageTitle = 'Checkout';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <h2 class="fw-bold mb-4">Checkout</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="checkoutForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="place_order">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <h5 class="fw-bold mb-3">Delivery Address</h5>
                        <?php foreach ($addresses as $addr): ?>
                            <div class="form-check border rounded-3 p-3 mb-2">
                                <input class="form-check-input" type="radio" name="address_id" value="<?= (int) $addr['address_id'] ?>"
                                       id="addr<?= (int) $addr['address_id'] ?>" <?= $addr['is_default'] ? 'checked' : '' ?> required>
                                <label class="form-check-label w-100" for="addr<?= (int) $addr['address_id'] ?>">
                                    <strong><?= e($addr['label']) ?></strong> &middot; <?= e($addr['recipient_name']) ?> &middot; <?= e($addr['phone']) ?><br>
                                    <span class="text-muted small">
                                        <?= e($addr['address_line1']) ?>, <?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <?= e($addr['postal_code']) ?>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        <a href="<?= SITE_URL ?>/addresses.php" class="small text-primary">+ Add new address</a>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h5 class="fw-bold mb-3">Payment Method</h5>
                        <div class="form-check border rounded-3 p-3 mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" value="cod" id="payCod" checked>
                            <label class="form-check-label" for="payCod"><i class="fa-solid fa-money-bill-wave"></i> Cash on Delivery</label>
                        </div>
                        <div class="form-check border rounded-3 p-3 mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" value="razorpay" id="payRazorpay">
                            <label class="form-check-label" for="payRazorpay"><i class="fa-solid fa-credit-card"></i> Razorpay (Demo)</label>
                        </div>
                        <div class="form-check border rounded-3 p-3">
                            <input class="form-check-input" type="radio" name="payment_method" value="stripe" id="payStripe">
                            <label class="form-check-label" for="payStripe"><i class="fa-brands fa-stripe"></i> Stripe (Demo)</label>
                        </div>
                        <p class="text-muted small mt-3 mb-0">
                            <i class="fa-solid fa-circle-info"></i> Razorpay/Stripe are wired up in demo/test mode — no real charge occurs.
                        </p>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top:100px;">
                        <h5 class="fw-bold mb-3">Order Summary</h5>
                        <?php foreach ($cartItems as $item): ?>
                            <div class="d-flex justify-content-between small mb-2">
                                <span><?= e($item['name']) ?> x<?= (int) $item['quantity'] ?></span>
                                <span><?= format_price((float) $item['unit_price'] * (int) $item['quantity']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <hr>

                        <div class="input-group mb-3">
                            <input type="text" id="couponInput" class="form-control" placeholder="Coupon code"
                                   value="<?= $appliedCoupon ? e($appliedCoupon['code']) : '' ?>">
                            <button type="button" id="applyCouponBtn" class="btn btn-outline-primary">Apply</button>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span><?= format_price($subtotal) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Coupon Discount</span>
                            <span>- <?= format_price($couponDiscount) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Delivery Fee</span>
                            <span><?= $deliveryFee == 0 ? 'FREE' : format_price($deliveryFee) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Tax (<?= TAX_PERCENT ?>%)</span>
                            <span><?= format_price($taxAmount) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold fs-5">Total</span>
                            <span class="fw-bold fs-5 text-primary"><?= format_price($totalAmount) ?></span>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2">Place Order</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
document.getElementById('applyCouponBtn').addEventListener('click', function () {
    const code = document.getElementById('couponInput').value;
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="apply_coupon">
        <input type="hidden" name="coupon_code" value="${code.replace(/"/g, '&quot;')}">
    `;
    document.body.appendChild(form);
    form.submit();
});
</script>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
