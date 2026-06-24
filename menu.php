<?php
require_once __DIR__ . '/includes/bootstrap.php';

$db = getDB();

$categories = $db->query('SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

$selectedCategory = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search           = clean_input($_GET['search'] ?? '');
$foodType         = clean_input($_GET['type'] ?? '');
$sort             = clean_input($_GET['sort'] ?? 'newest');

$where  = ['f.is_active = 1'];
$params = [];

if ($selectedCategory > 0) {
    $where[] = 'f.category_id = :category_id';
    $params[':category_id'] = $selectedCategory;
}
if ($search !== '') {
    $where[] = '(f.name LIKE :search OR f.description LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}
if (in_array($foodType, ['veg', 'non_veg', 'vegan', 'egg'], true)) {
    $where[] = 'f.food_type = :food_type';
    $params[':food_type'] = $foodType;
}

$orderBy = match ($sort) {
    'price_low'  => 'f.price ASC',
    'price_high' => 'f.price DESC',
    'rating'     => 'f.rating_avg DESC',
    default      => 'f.created_at DESC',
};

$sql = "SELECT f.*, c.name AS category_name,
               (SELECT image_path FROM food_images WHERE food_id = f.food_id AND is_primary = 1 LIMIT 1) AS image
        FROM foods f
        JOIN categories c ON c.category_id = f.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$foods = $stmt->fetchAll();

$pageTitle = 'Menu';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <h2 class="fw-bold mb-4" data-aos="fade-up">Our Menu</h2>

        <form method="GET" class="row g-3 mb-5 align-items-end" data-aos="fade-up">
            <div class="col-md-4">
                <label class="form-label small text-muted">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search dishes..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Category</label>
                <select name="category" class="form-select">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['category_id'] ?>" <?= $selectedCategory === (int) $cat['category_id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Type</label>
                <select name="type" class="form-select">
                    <option value="">All</option>
                    <option value="veg" <?= $foodType === 'veg' ? 'selected' : '' ?>>Veg</option>
                    <option value="non_veg" <?= $foodType === 'non_veg' ? 'selected' : '' ?>>Non-Veg</option>
                    <option value="vegan" <?= $foodType === 'vegan' ? 'selected' : '' ?>>Vegan</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Sort By</label>
                <select name="sort" class="form-select">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top Rated</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i></button>
            </div>
        </form>

        <?php if (empty($foods)): ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-utensils fs-1 text-muted mb-3"></i>
                <p class="text-muted">No dishes found matching your filters.</p>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($foods as $food): ?>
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
                            <p class="text-muted small mb-2"><?= e($food['category_name']) ?> &middot; <?= (int) $food['prep_time_minutes'] ?> min</p>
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
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
