<?php
require_once __DIR__ . '/includes/bootstrap.php';

$db = getDB();

$categories = $db->query('SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

$featuredFoods = $db->query(
    "SELECT f.*, c.name AS category_name,
            (SELECT image_path FROM food_images WHERE food_id = f.food_id AND is_primary = 1 LIMIT 1) AS image
     FROM foods f
     JOIN categories c ON c.category_id = f.category_id
     WHERE f.is_active = 1 AND f.is_featured = 1
     ORDER BY f.created_at DESC
     LIMIT 6"
)->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/templates/header.php';
?>

<!-- Hero -->
<section class="hero-section d-flex align-items-center" style="min-height:80vh; background: linear-gradient(135deg,#fff5f2,#ffe8e0);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right">
                <h1 class="fw-bold display-4 mb-3">Delicious Food, <span class="text-primary">Delivered Fast</span></h1>
                <p class="lead text-muted mb-4">Order from a curated menu of pizzas, burgers, curries and more — fresh, hot, and at your door in minutes.</p>
                <a href="<?= SITE_URL ?>/menu.php" class="btn btn-primary btn-lg rounded-pill px-4">
                    <i class="fa-solid fa-utensils"></i> Order Now
                </a>
            </div>
            <div class="col-lg-6 text-center" data-aos="fade-left">
                <img src="<?= SITE_URL ?>/assets/images/hero-food.png" alt="Delicious food" class="img-fluid rounded-4" style="max-height:420px;" onerror="this.style.display='none'">
            </div>
        </div>
    </div>
</section>

<!-- Categories -->
<section class="py-5">
    <div class="container">
        <h2 class="fw-bold text-center mb-5" data-aos="fade-up">Browse by Category</h2>
        <div class="row g-4">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg-2" data-aos="zoom-in">
                    <a href="<?= SITE_URL ?>/menu.php?category=<?= (int) $cat['category_id'] ?>" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-4 text-center py-4 h-100 category-card">
                            <i class="fa-solid fa-bowl-food fs-1 text-primary mb-2"></i>
                            <h6 class="fw-semibold text-dark mb-0"><?= e($cat['name']) ?></h6>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Foods -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="fw-bold text-center mb-5" data-aos="fade-up">Popular Picks</h2>
        <div class="row g-4">
            <?php foreach ($featuredFoods as $food): ?>
                <?php $finalPrice = get_discounted_price((float) $food['price'], (float) $food['discount_percent']); ?>
                <div class="col-md-6 col-lg-4" data-aos="fade-up">
                    <div class="card border-0 shadow-sm rounded-4 h-100 food-card">
                        <div class="position-relative">
                            <img src="<?= UPLOAD_FOOD_URL . e($food['image'] ?? 'placeholder.jpg') ?>"
                                 class="card-img-top rounded-top-4" style="height:200px;object-fit:cover;"
                                 alt="<?= e($food['name']) ?>" onerror="this.src='<?= SITE_URL ?>/assets/images/food-placeholder.png'">
                            <?php if ($food['discount_percent'] > 0): ?>
                                <span class="badge bg-danger position-absolute top-0 end-0 m-2"><?= (int) $food['discount_percent'] ?>% OFF</span>
                            <?php endif; ?>
                            <span class="badge <?= $food['food_type'] === 'veg' ? 'bg-success' : 'bg-danger' ?> position-absolute top-0 start-0 m-2">
                                <?= $food['food_type'] === 'veg' ? 'VEG' : 'NON-VEG' ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <h5 class="card-title fw-bold mb-1"><?= e($food['name']) ?></h5>
                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-star"></i> <?= number_format((float) $food['rating_avg'], 1) ?></span>
                            </div>
                            <p class="text-muted small mb-2"><?= e($food['category_name']) ?></p>
                            <p class="card-text text-truncate-2 small text-secondary"><?= e($food['description']) ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <span class="fw-bold text-primary fs-5"><?= format_price($finalPrice) ?></span>
                                    <?php if ($food['discount_percent'] > 0): ?>
                                        <span class="text-muted text-decoration-line-through small ms-1"><?= format_price((float) $food['price']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <a href="<?= SITE_URL ?>/food-details.php?id=<?= (int) $food['food_id'] ?>" class="btn btn-sm btn-primary rounded-pill">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="<?= SITE_URL ?>/menu.php" class="btn btn-outline-primary rounded-pill px-4">View Full Menu</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
