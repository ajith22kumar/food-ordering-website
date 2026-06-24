<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action   = $_POST['action'] ?? '';
    $reviewId = (int) ($_POST['review_id'] ?? 0);

    if ($action === 'toggle_approval') {
        $stmt = $db->prepare('SELECT food_id, is_approved FROM reviews WHERE review_id = :id');
        $stmt->execute([':id' => $reviewId]);
        $review = $stmt->fetch();
        if ($review) {
            $newApproval = $review['is_approved'] ? 0 : 1;
            $db->prepare('UPDATE reviews SET is_approved = :a WHERE review_id = :id')
               ->execute([':a' => $newApproval, ':id' => $reviewId]);

            // Recalculate food rating aggregate based on approved reviews only.
            $agg = $db->prepare('SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE food_id = :fid AND is_approved = 1');
            $agg->execute([':fid' => $review['food_id']]);
            $aggRow = $agg->fetch();
            $db->prepare('UPDATE foods SET rating_avg = :avg, rating_count = :cnt WHERE food_id = :fid')
               ->execute([':avg' => round($aggRow['avg_r'] ?? 0, 2), ':cnt' => $aggRow['cnt'] ?? 0, ':fid' => $review['food_id']]);

            set_flash('success', 'Review status updated.');
        }
    }

    if ($action === 'delete') {
        $stmt = $db->prepare('SELECT food_id FROM reviews WHERE review_id = :id');
        $stmt->execute([':id' => $reviewId]);
        $review = $stmt->fetch();
        $db->prepare('DELETE FROM reviews WHERE review_id = :id')->execute([':id' => $reviewId]);

        if ($review) {
            $agg = $db->prepare('SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE food_id = :fid AND is_approved = 1');
            $agg->execute([':fid' => $review['food_id']]);
            $aggRow = $agg->fetch();
            $db->prepare('UPDATE foods SET rating_avg = :avg, rating_count = :cnt WHERE food_id = :fid')
               ->execute([':avg' => round($aggRow['avg_r'] ?? 0, 2), ':cnt' => $aggRow['cnt'] ?? 0, ':fid' => $review['food_id']]);
        }
        set_flash('success', 'Review deleted.');
    }

    redirect(ADMIN_URL . '/reviews/index.php');
}

$reviews = $db->query(
    'SELECT r.*, u.full_name, f.name AS food_name
     FROM reviews r
     JOIN users u ON u.user_id = r.user_id
     JOIN foods f ON f.food_id = r.food_id
     ORDER BY r.created_at DESC'
)->fetchAll();

$pageTitle = 'Manage Reviews';
include __DIR__ . '/../includes/header.php';
?>

<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Food</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><?= e($r['food_name']) ?></td>
                    <td><?= e($r['full_name']) ?></td>
                    <td class="text-warning"><?= str_repeat('★', (int) $r['rating']) . str_repeat('☆', 5 - (int) $r['rating']) ?></td>
                    <td class="small"><?= e($r['comment']) ?></td>
                    <td><span class="badge bg-<?= $r['is_approved'] ? 'success' : 'secondary' ?>"><?= $r['is_approved'] ? 'Approved' : 'Hidden' ?></span></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_approval">
                            <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                            <button type="submit" class="btn btn-sm <?= $r['is_approved'] ? 'btn-outline-secondary' : 'btn-outline-success' ?>">
                                <?= $r['is_approved'] ? 'Hide' : 'Approve' ?>
                            </button>
                        </form>
                        <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                            <button type="button" class="btn btn-sm btn-outline-danger delete-btn"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($reviews)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No reviews yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
