<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_csrf();
    $foodId = (int) ($_POST['food_id'] ?? 0);
    try {
        $db->prepare('DELETE FROM foods WHERE food_id = :id')->execute([':id' => $foodId]);
        set_flash('success', 'Food item deleted.');
    } catch (PDOException $e) {
        set_flash('error', 'Cannot delete: this item has existing orders linked to it.');
    }
    redirect(ADMIN_URL . '/foods/index.php');
}

$foods = $db->query(
    "SELECT f.*, c.name AS category_name,
            (SELECT image_path FROM food_images WHERE food_id=f.food_id AND is_primary=1 LIMIT 1) AS image
     FROM foods f JOIN categories c ON c.category_id = f.category_id
     ORDER BY f.food_id DESC"
)->fetchAll();

$pageTitle = 'Manage Foods';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
    <p class="text-muted">Total: <?= count($foods) ?> items</p>
    <a href="<?= ADMIN_URL ?>/foods/add.php" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-plus"></i> Add Food</a>
</div>

<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($foods as $food): ?>
                <tr>
                    <td><img src="<?= UPLOAD_FOOD_URL . e($food['image'] ?? 'placeholder.jpg') ?>" style="width:50px;height:50px;object-fit:cover;border-radius:8px;" onerror="this.src='<?= SITE_URL ?>/assets/images/food-placeholder.png'"></td>
                    <td><?= e($food['name']) ?></td>
                    <td><?= e($food['category_name']) ?></td>
                    <td><?= format_price((float) $food['price']) ?></td>
                    <td><?= (int) $food['stock_quantity'] ?></td>
                    <td><span class="badge bg-<?= $food['is_active'] ? 'success' : 'secondary' ?>"><?= $food['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <a href="<?= ADMIN_URL ?>/foods/edit.php?id=<?= (int) $food['food_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                        <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="food_id" value="<?= (int) $food['food_id'] ?>">
                            <button type="button" class="btn btn-sm btn-outline-danger delete-btn"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
