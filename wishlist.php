<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$db = getDB();
$stmt = $db->prepare(
    "SELECT f.*, c.name AS category_name,
            (SELECT image_path FROM food_images WHERE food_id = f.food_id AND is_primary = 1 LIMIT 1) AS image
     FROM wishlist w
     JOIN foods f ON f.food_id = w.food_id
     JOIN categories c ON c.category_id = f.category_id
     WHERE w.user_id = :uid
     ORDER BY w.created_at DESC"
);
$stmt->execute([':uid' => current_user_id()]);
$items = $stmt->fetchAll();

$pageTitle = 'My Wishlist';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <h2 class="fw-bold mb-4">My Wishlist</h2>
        <?php if (empty($items)): ?>
            <div class="text-center py-5">
                <i class="fa-regular fa-heart fs-1 text-muted mb-3"></i>
                <p class="text-muted mb-3">Your wishlist is empty.</p>
                <a href="<?= SITE_URL ?>/menu.php" class="btn btn-primary rounded-pill px-4">Browse Menu</a>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($items as $food): ?>
                <?php $finalPrice = get_discounted_price((float) $food['price'], (float) $food['discount_percent']); ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <img src="<?= UPLOAD_FOOD_URL . e($food['image'] ?? 'placeholder.jpg') ?>"
                             class="card-img-top rounded-top-4" style="height:180px;object-fit:cover;"
                             onerror="this.src='<?= SITE_URL ?>/assets/images/food-placeholder.png'">
                        <div class="card-body">
                            <h5 class="fw-bold"><?= e($food['name']) ?></h5>
                            <p class="text-muted small"><?= e($food['category_name']) ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary"><?= format_price($finalPrice) ?></span>
                                <a href="<?= SITE_URL ?>/food-details.php?id=<?= (int) $food['food_id'] ?>" class="btn btn-sm btn-primary rounded-pill">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
