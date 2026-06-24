<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();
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

    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-')) . '-' . substr(bin2hex(random_bytes(3)), 0, 4);

    $imageFilename = null;
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            $errors[] = 'Image must be JPG, PNG, or WEBP.';
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Image must be smaller than 3MB.';
        } else {
            $imageFilename = $slug . '-' . time() . '.' . $ext;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_FOOD_DIR . $imageFilename)) {
                $errors[] = 'Failed to upload image. Check that uploads/foods/ is writable.';
                $imageFilename = null;
            }
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare(
            'INSERT INTO foods (category_id, name, slug, description, price, discount_percent, stock_quantity,
                                 prep_time_minutes, calories, ingredients, food_type, is_active, is_featured)
             VALUES (:cat, :name, :slug, :desc, :price, :disc, :stock, :prep, :cal, :ing, :type, :active, :featured)'
        );
        $stmt->execute([
            ':cat' => $categoryId, ':name' => $name, ':slug' => $slug, ':desc' => $description,
            ':price' => $price, ':disc' => $discount, ':stock' => $stock, ':prep' => $prepTime,
            ':cal' => $calories, ':ing' => $ingredients, ':type' => $foodType,
            ':active' => $isActive, ':featured' => $isFeatured,
        ]);
        $foodId = (int) $db->lastInsertId();

        if ($imageFilename) {
            $db->prepare('INSERT INTO food_images (food_id, image_path, is_primary) VALUES (:fid, :path, 1)')
               ->execute([':fid' => $foodId, ':path' => $imageFilename]);
        }

        set_flash('success', 'Food item added successfully.');
        redirect(ADMIN_URL . '/foods/index.php');
    }
}

$pageTitle = 'Add Food';
include __DIR__ . '/../includes/header.php';
?>

<div class="card stat-card p-4">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Food Name</label>
                <input type="text" name="name" class="form-control" required value="<?= e($_POST['name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['category_id'] ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"><?= e($_POST['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label">Price (₹)</label>
                <input type="number" step="0.01" name="price" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Discount (%)</label>
                <input type="number" step="0.01" name="discount_percent" class="form-control" value="0">
            </div>
            <div class="col-md-3">
                <label class="form-label">Stock Quantity</label>
                <input type="number" name="stock_quantity" class="form-control" value="0">
            </div>
            <div class="col-md-3">
                <label class="form-label">Prep Time (min)</label>
                <input type="number" name="prep_time_minutes" class="form-control" value="15">
            </div>
            <div class="col-md-4">
                <label class="form-label">Calories</label>
                <input type="number" name="calories" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Food Type</label>
                <select name="food_type" class="form-select">
                    <option value="veg">Veg</option>
                    <option value="non_veg">Non-Veg</option>
                    <option value="vegan">Vegan</option>
                    <option value="egg">Egg</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Food Image</label>
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div class="col-12">
                <label class="form-label">Ingredients (comma separated)</label>
                <input type="text" name="ingredients" class="form-control">
            </div>
            <div class="col-md-6 form-check ms-2">
                <input type="checkbox" name="is_active" class="form-check-input" id="isActive" checked>
                <label class="form-check-label" for="isActive">Active (visible on site)</label>
            </div>
            <div class="col-md-6 form-check ms-2">
                <input type="checkbox" name="is_featured" class="form-check-input" id="isFeatured">
                <label class="form-check-label" for="isFeatured">Featured (show on homepage)</label>
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-primary rounded-pill px-4">Save Food Item</button>
            <a href="<?= ADMIN_URL ?>/foods/index.php" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
