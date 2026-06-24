<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();
$errors = [];
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        try {
            $db->prepare('DELETE FROM categories WHERE category_id = :id')->execute([':id' => $catId]);
            set_flash('success', 'Category deleted.');
        } catch (PDOException $e) {
            set_flash('error', 'Cannot delete: foods still belong to this category.');
        }
        redirect(ADMIN_URL . '/categories/index.php');
    }

    if ($action === 'save') {
        $catId       = (int) ($_POST['category_id'] ?? 0);
        $name        = clean_input($_POST['name'] ?? '');
        $description = clean_input($_POST['description'] ?? '');
        $sortOrder   = (int) ($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            $errors[] = 'Category name is required.';
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));

            if ($catId > 0) {
                $db->prepare(
                    'UPDATE categories SET name=:name, slug=:slug, description=:desc, sort_order=:sort, is_active=:active WHERE category_id=:id'
                )->execute([':name' => $name, ':slug' => $slug, ':desc' => $description, ':sort' => $sortOrder, ':active' => $isActive, ':id' => $catId]);
                set_flash('success', 'Category updated.');
            } else {
                $db->prepare(
                    'INSERT INTO categories (name, slug, description, sort_order, is_active) VALUES (:name, :slug, :desc, :sort, :active)'
                )->execute([':name' => $name, ':slug' => $slug, ':desc' => $description, ':sort' => $sortOrder, ':active' => $isActive]);
                set_flash('success', 'Category added.');
            }
            redirect(ADMIN_URL . '/categories/index.php');
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $db->prepare('SELECT * FROM categories WHERE category_id = :id');
    $stmt->execute([':id' => (int) $_GET['edit']]);
    $editing = $stmt->fetch();
}

$categories = $db->query(
    'SELECT c.*, (SELECT COUNT(*) FROM foods f WHERE f.category_id = c.category_id) AS food_count
     FROM categories c ORDER BY c.sort_order ASC'
)->fetchAll();

$pageTitle = 'Manage Categories';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card stat-card p-3">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Name</th><th>Foods</th><th>Sort</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= e($cat['name']) ?></td>
                            <td><?= (int) $cat['food_count'] ?></td>
                            <td><?= (int) $cat['sort_order'] ?></td>
                            <td><span class="badge bg-<?= $cat['is_active'] ? 'success' : 'secondary' ?>"><?= $cat['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <a href="?edit=<?= (int) $cat['category_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                    <button type="button" class="btn btn-sm btn-outline-danger delete-btn"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card stat-card p-4">
            <h6 class="fw-bold mb-3"><?= $editing ? 'Edit Category' : 'Add New Category' ?></h6>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
            <?php endif; ?>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="category_id" value="<?= $editing ? (int) $editing['category_id'] : 0 ?>">
                <div class="mb-2">
                    <label class="form-label small">Name</label>
                    <input type="text" name="name" class="form-control" required value="<?= e($editing['name'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Description</label>
                    <textarea name="description" class="form-control" rows="2"><?= e($editing['description'] ?? '') ?></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= e((string) ($editing['sort_order'] ?? 0)) ?>">
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="is_active" class="form-check-input" id="catActive" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="catActive">Active</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 rounded-pill"><?= $editing ? 'Update' : 'Add' ?> Category</button>
                <?php if ($editing): ?>
                    <a href="<?= ADMIN_URL ?>/categories/index.php" class="btn btn-outline-secondary w-100 rounded-pill mt-2">Cancel Edit</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
