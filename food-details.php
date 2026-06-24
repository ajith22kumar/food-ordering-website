<?php
require_once __DIR__ . '/includes/bootstrap.php';

$db = getDB();
$foodId = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare(
    'SELECT f.*, c.name AS category_name
     FROM foods f JOIN categories c ON c.category_id = f.category_id
     WHERE f.food_id = :id AND f.is_active = 1 LIMIT 1'
);
$stmt->execute([':id' => $foodId]);
$food = $stmt->fetch();

if (!$food) {
    set_flash('error', 'Food item not found.');
    redirect(SITE_URL . '/menu.php');
}

$imgStmt = $db->prepare('SELECT image_path FROM food_images WHERE food_id = :id ORDER BY is_primary DESC, sort_order ASC');
$imgStmt->execute([':id' => $foodId]);
$images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($images)) {
    $images = ['placeholder.jpg'];
}

$reviewStmt = $db->prepare(
    'SELECT r.*, u.full_name FROM reviews r
     JOIN users u ON u.user_id = r.user_id
     WHERE r.food_id = :id AND r.is_approved = 1
     ORDER BY r.created_at DESC LIMIT 10'
);
$reviewStmt->execute([':id' => $foodId]);
$reviews = $reviewStmt->fetchAll();

$isWishlisted = false;
if (is_logged_in()) {
    $wStmt = $db->prepare('SELECT 1 FROM wishlist WHERE user_id = :uid AND food_id = :fid');
    $wStmt->execute([':uid' => current_user_id(), ':fid' => $foodId]);
    $isWishlisted = (bool) $wStmt->fetch();
}

$finalPrice = get_discounted_price((float) $food['price'], (float) $food['discount_percent']);
$pageTitle = $food['name'];
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-6" data-aos="fade-right">
                <img src="<?= UPLOAD_FOOD_URL . e($images[0]) ?>" class="img-fluid rounded-4 shadow-sm w-100"
                     style="max-height:450px;object-fit:cover;" alt="<?= e($food['name']) ?>"
                     onerror="this.src='<?= SITE_URL ?>/assets/images/food-placeholder.png'">
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <span class="badge <?= $food['food_type'] === 'veg' ? 'bg-success' : 'bg-danger' ?> mb-2">
                    <?= strtoupper(str_replace('_', '-', $food['food_type'])) ?>
                </span>
                <h2 class="fw-bold"><?= e($food['name']) ?></h2>
                <p class="text-muted"><?= e($food['category_name']) ?></p>
                <div class="mb-3">
                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-star"></i> <?= number_format((float) $food['rating_avg'], 1) ?></span>
                    <span class="text-muted small">(<?= (int) $food['rating_count'] ?> reviews)</span>
                </div>
                <h3 class="text-primary fw-bold">
                    <?= format_price($finalPrice) ?>
                    <?php if ($food['discount_percent'] > 0): ?>
                        <small class="text-muted text-decoration-line-through fs-6 ms-2"><?= format_price((float) $food['price']) ?></small>
                    <?php endif; ?>
                </h3>
                <p class="text-secondary mt-3"><?= e($food['description']) ?></p>

                <div class="row mt-4 g-3 text-center">
                    <div class="col-4">
                        <div class="border rounded-3 py-2">
                            <i class="fa-regular fa-clock text-primary"></i>
                            <p class="small mb-0 mt-1"><?= (int) $food['prep_time_minutes'] ?> min</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 py-2">
                            <i class="fa-solid fa-fire text-primary"></i>
                            <p class="small mb-0 mt-1"><?= (int) $food['calories'] ?> kcal</p>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded-3 py-2">
                            <i class="fa-solid fa-box text-primary"></i>
                            <p class="small mb-0 mt-1"><?= $food['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?></p>
                        </div>
                    </div>
                </div>

                <?php if ($food['ingredients']): ?>
                    <p class="mt-4 mb-1 fw-semibold">Ingredients</p>
                    <p class="text-secondary small"><?= e($food['ingredients']) ?></p>
                <?php endif; ?>

                <div class="d-flex gap-2 mt-4">
                    <div class="input-group" style="width:130px;">
                        <button class="btn btn-outline-secondary" type="button" id="qtyMinus">-</button>
                        <input type="number" id="qtyInput" class="form-control text-center" value="1" min="1" max="<?= max(1, (int) $food['stock_quantity']) ?>">
                        <button class="btn btn-outline-secondary" type="button" id="qtyPlus">+</button>
                    </div>
                    <button class="btn btn-primary flex-grow-1 rounded-pill" id="addToCartBtn"
                            data-food-id="<?= (int) $food['food_id'] ?>"
                            <?= $food['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-cart-plus"></i> Add to Cart
                    </button>
                    <button class="btn btn-outline-danger rounded-pill" id="wishlistBtn" data-food-id="<?= (int) $food['food_id'] ?>">
                        <i class="<?= $isWishlisted ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Reviews -->
        <div class="mt-5" data-aos="fade-up">
            <h4 class="fw-bold mb-4">Customer Reviews</h4>
            <?php if (empty($reviews)): ?>
                <p class="text-muted">No reviews yet for this item.</p>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <div class="border-bottom py-3">
                        <div class="d-flex justify-content-between">
                            <h6 class="fw-semibold mb-1"><?= e($rev['full_name']) ?></h6>
                            <span class="text-warning"><?= str_repeat('★', (int) $rev['rating']) . str_repeat('☆', 5 - (int) $rev['rating']) ?></span>
                        </div>
                        <p class="text-secondary small mb-0"><?= e($rev['comment']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.getElementById('qtyMinus').addEventListener('click', () => {
    const input = document.getElementById('qtyInput');
    input.value = Math.max(1, parseInt(input.value) - 1);
});
document.getElementById('qtyPlus').addEventListener('click', () => {
    const input = document.getElementById('qtyInput');
    const max = parseInt(input.getAttribute('max'));
    input.value = Math.min(max, parseInt(input.value) + 1);
});

document.getElementById('addToCartBtn').addEventListener('click', function () {
    <?php if (!is_logged_in()): ?>
        window.location.href = '<?= SITE_URL ?>/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>';
        return;
    <?php endif; ?>
    const foodId = this.dataset.foodId;
    const qty = document.getElementById('qtyInput').value;
    fetch('<?= SITE_URL ?>/ajax/cart_add.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `food_id=${foodId}&quantity=${qty}&csrf_token=<?= urlencode(csrf_token()) ?>`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            Swal.fire({ icon: 'success', title: 'Added to cart!', timer: 1200, showConfirmButton: false });
        } else {
            Swal.fire({ icon: 'error', title: 'Oops', text: data.message });
        }
    });
});

document.getElementById('wishlistBtn').addEventListener('click', function () {
    <?php if (!is_logged_in()): ?>
        window.location.href = '<?= SITE_URL ?>/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>';
        return;
    <?php endif; ?>
    const foodId = this.dataset.foodId;
    fetch('<?= SITE_URL ?>/ajax/wishlist_toggle.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `food_id=${foodId}&csrf_token=<?= urlencode(csrf_token()) ?>`
    })
    .then(r => r.json())
    .then(data => {
        const icon = this.querySelector('i');
        icon.className = data.wishlisted ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
    });
});
</script>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
