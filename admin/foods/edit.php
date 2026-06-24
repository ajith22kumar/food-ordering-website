<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();
$foodId = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM foods WHERE food_id = :id');
$stmt->execute([':id' => $foodId]);
$food = $stmt->fetch();

if (!$food) {
    set_flash('error', 'Food item not found.');
    redirect(ADMIN_URL . '/foods/index.php');
}

$imgStmt = $db->prepare('SELECT * FROM food_images WHERE food_id = :id AND is_primary = 1 LIMIT 1');
$imgStmt->execute([':id' => $foodId]);
$currentImage = $imgStmt->fetch();

$categories = $db->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $name        = clean_input($_POST['name'] ?? '');
    $categoryId  = (int) ($_POST['category_id'] ?? 0);
    $description = clean_input($_POST['description'] ?? '');
    $price       = (float) ($_POST['price'] ?? 0);
    $discount    = (float) ($_POST['discount_percent'] ?? 0);
    $stock       = (int) ($_POST['stock_quantity'] ?? 0);
    $prepTime    = (int) ($_POST['prep_time_minutes'] ?? 15);
    $calories    = (int) ($_POST['calories'] ?? 0);
    $ingredients = clean_input($_POST['ingredients'] ?? '');
    $foodType    = clean_input($_POST['food_type'] ?? 'veg');
    $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '' || $categoryId <= 0 || $price <= 0) {
        $errors[] = 'Name, category, and a valid price are required.';
    }

    $newImageFilename = null;
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            $errors[] = 'Image must be JPG, PNG, or WEBP.';
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Image must be smaller than 3MB.';
        } else {
            $newImageFilename = $food['slug'] . '-' . time() . '.' . $ext;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_FOOD_DIR . $newImageFilename)) {
                $errors[] = 'Failed to upload image.';
                $newImageFilename = null;
            }
        }
    }

    if (empty($errors)) {
        $db->prepare(
            'UPDATE foods SET category_id=:cat, name=:name, description=:desc, price=:price,
                               discount_percent=:disc, stock_quantity=:stock, prep_time_minutes=:prep,
                               calories=:cal, ingredients=:ing, food_type=:type, is_active=:active, is_featured=:featured
             WHERE food_id = :id'
        )->execute([
            ':cat' => $categoryId, ':name' => $name, ':desc' => $description, ':price' => $price,
            ':disc' => $discount, ':stock' => $stock, ':prep' => $prepTime, ':cal' => $calories,
            ':ing' => $ingredients, ':type' => $foodType, ':active' => $isActive, ':featured' => $isFeatured,
            ':id' => $foodId,
        ]);

        if ($newImageFilename) {
            if ($currentImage) {
                $db->prepare('UPDATE food_images SET image_path = :path WHERE image_id = :id')
                   ->execute([':path' => $newImageFilename, ':id' => $currentImage['image_id']]);
            } else {
                $db->prepare('INSERT INTO food_images (food_id, image_path, is_primary) VALUES (:fid, :path, 1)')
                   ->execute([':fid' => $foodId, ':path' => $newImageFilename]);
            }
        }

        set_flash('success', 'Food item updated successfully.');
        redirect(ADMIN_URL . '/foods/index.php');
    }
}

$pageTitle = 'Edit Food';
include __DIR__ . '/../includes/header.php';
?>

<div class="card stat-card p-4">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Current Image</label><br>
                <img src="<?= UPLOAD_FOOD_URL . e($currentImage['image_path'] ?? 'placeholder.jpg') ?>" style="width:100%;border-radius:10px;" onerror="this.src='<?= SITE_URL ?>/assets/images/food-placeholder.png'">
            </div>
            <div class="col-md-9">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Food Name</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($food['name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['category_id'] ?>" <?= $cat['category_id'] == $food['category_id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= e($food['description']) ?></textarea>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Price (₹)</label>
                <input type="number" step="0.01" name="price" class="form-control" required value="<?= e((string) $food['price']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Discount (%)</label>
                <input type="number" step="0.01" name="discount_percent" class="form-control" value="<?= e((string) $food['discount_percent']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Stock Quantity</label>
                <input type="number" name="stock_quantity" class="form-control" value="<?= e((string) $food['stock_quantity']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Prep Time (min)</label>
                <input type="number" name="prep_time_minutes" class="form-control" value="<?= e((string) $food['prep_time_minutes']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Calories</label>
                <input type="number" name="calories" class="form-control" value="<?= e((string) $food['calories']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Food Type</label>
                <select name="food_type" class="form-select">
                    <?php foreach (['veg' => 'Veg', 'non_veg' => 'Non-Veg', 'vegan' => 'Vegan', 'egg' => 'Egg'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $food['food_type'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Replace Image</label>
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div class="col-12">
                <label class="form-label">Ingredients</label>
                <input type="text" name="ingredients" class="form-control" value="<?= e($food['ingredients']) ?>">
            </div>
            <div class="col-md-6 form-check ms-2">
                <input type="checkbox" name="is_active" class="form-check-input" id="isActive" <?= $food['is_active'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="isActive">Active (visible on site)</label>
            </div>
            <div class="col-md-6 form-check ms-2">
                <input type="checkbox" name="is_featured" class="form-check-input" id="isFeatured" <?= $food['is_featured'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="isFeatured">Featured (show on homepage)</label>
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-primary rounded-pill px-4">Update Food Item</button>
            <a href="<?= ADMIN_URL ?>/foods/index.php" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
