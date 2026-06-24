<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId    = current_user_id();
$cartItems = get_cart_items($userId);
$subtotal  = calculate_cart_subtotal($cartItems);

$pageTitle = 'Your Cart';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <h2 class="fw-bold mb-4" data-aos="fade-up">Your Cart</h2>

        <?php if (empty($cartItems)): ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-cart-shopping fs-1 text-muted mb-3"></i>
                <p class="text-muted mb-3">Your cart is empty.</p>
                <a href="<?= SITE_URL ?>/menu.php" class="btn btn-primary rounded-pill px-4">Browse Menu</a>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div id="cartItemsContainer">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="card border-0 shadow-sm rounded-4 mb-3 cart-item-row" data-cart-item-id="<?= (int) $item['cart_item_id'] ?>">
                            <div class="card-body d-flex align-items-center gap-3">
                                <img src="<?= UPLOAD_FOOD_URL . e($item['image'] ?? 'placeholder.jpg') ?>"
                                     style="width:80px;height:80px;object-fit:cover;border-radius:12px;"
                                     onerror="this.src='<?= SITE_URL ?>/assets/images/food-placeholder.png'">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-1"><?= e($item['name']) ?></h6>
                                    <p class="text-primary fw-semibold mb-0"><?= format_price((float) $item['unit_price']) ?></p>
                                </div>
                                <div class="input-group" style="width:120px;">
                                    <button class="btn btn-outline-secondary btn-sm qty-minus" type="button">-</button>
                                    <input type="number" class="form-control form-control-sm text-center qty-input" value="<?= (int) $item['quantity'] ?>" min="1">
                                    <button class="btn btn-outline-secondary btn-sm qty-plus" type="button">+</button>
                                </div>
                                <span class="fw-bold line-total" style="width:90px;text-align:right;">
                                    <?= format_price((float) $item['unit_price'] * (int) $item['quantity']) ?>
                                </span>
                                <button class="btn btn-sm btn-outline-danger remove-item-btn"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top:100px;">
                    <h5 class="fw-bold mb-3">Order Summary</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span id="cartSubtotal" class="fw-semibold"><?= format_price($subtotal) ?></span>
                    </div>
                    <p class="text-muted small mb-3">Delivery fee and taxes calculated at checkout.</p>
                    <a href="<?= SITE_URL ?>/checkout.php" class="btn btn-primary w-100 rounded-pill py-2">
                        Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
const csrfToken = '<?= csrf_token() ?>';

function recalcRowTotal(row) {
    const price = parseFloat(row.querySelector('.line-total').dataset.unitPrice || 0);
}

document.querySelectorAll('.cart-item-row').forEach(row => {
    const cartItemId = row.dataset.cartItemId;
    const qtyInput = row.querySelector('.qty-input');
    const lineTotalEl = row.querySelector('.line-total');
    const unitPrice = parseFloat(<?= json_encode(array_column($cartItems, 'unit_price', 'cart_item_id')) ?>[cartItemId] || 0);

    function updateQty(newQty) {
        if (newQty < 1) newQty = 1;
        fetch('<?= SITE_URL ?>/ajax/cart_update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `cart_item_id=${cartItemId}&quantity=${newQty}&csrf_token=${encodeURIComponent(csrfToken)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                qtyInput.value = newQty;
                lineTotalEl.textContent = '₹' + (unitPrice * newQty).toFixed(2);
                recalcSubtotal();
            } else {
                Swal.fire({ icon: 'warning', text: data.message });
            }
        });
    }

    row.querySelector('.qty-plus').addEventListener('click', () => updateQty(parseInt(qtyInput.value) + 1));
    row.querySelector('.qty-minus').addEventListener('click', () => updateQty(parseInt(qtyInput.value) - 1));
    qtyInput.addEventListener('change', () => updateQty(parseInt(qtyInput.value) || 1));

    row.querySelector('.remove-item-btn').addEventListener('click', () => {
        fetch('<?= SITE_URL ?>/ajax/cart_remove.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `cart_item_id=${cartItemId}&csrf_token=${encodeURIComponent(csrfToken)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                row.remove();
                recalcSubtotal();
            }
        });
    });
});

function recalcSubtotal() {
    let total = 0;
    document.querySelectorAll('.cart-item-row').forEach(row => {
        const text = row.querySelector('.line-total').textContent.replace('₹', '');
        total += parseFloat(text);
    });
    document.getElementById('cartSubtotal').textContent = '₹' + total.toFixed(2);
    if (document.querySelectorAll('.cart-item-row').length === 0) {
        location.reload();
    }
}
</script>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
