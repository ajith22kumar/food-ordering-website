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
        $db->prepare('DELETE FROM coupons WHERE coupon_id = :id')->execute([':id' => (int) ($_POST['coupon_id'] ?? 0)]);
        set_flash('success', 'Coupon deleted.');
        redirect(ADMIN_URL . '/coupons/index.php');
    }

    if ($action === 'save') {
        $couponId    = (int) ($_POST['coupon_id'] ?? 0);
        $code        = strtoupper(clean_input($_POST['code'] ?? ''));
        $description = clean_input($_POST['description'] ?? '');
        $discType    = clean_input($_POST['discount_type'] ?? 'percent');
        $discValue   = (float) ($_POST['discount_value'] ?? 0);
        $minOrder    = (float) ($_POST['min_order_amount'] ?? 0);
        $maxDisc     = $_POST['max_discount_amount'] !== '' ? (float) $_POST['max_discount_amount'] : null;
        $usageLimit  = $_POST['usage_limit'] !== '' ? (int) $_POST['usage_limit'] : null;
        $validFrom   = clean_input($_POST['valid_from'] ?? '');
        $validUntil  = clean_input($_POST['valid_until'] ?? '');
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $discValue <= 0 || $validFrom === '' || $validUntil === '') {
            $errors[] = 'Code, discount value, and valid date range are required.';
        } else {
            if ($couponId > 0) {
                $db->prepare(
                    'UPDATE coupons SET code=:code, description=:desc, discount_type=:dtype, discount_value=:dval,
                                         min_order_amount=:minord, max_discount_amount=:maxdisc, usage_limit=:limit,
                                         valid_from=:vfrom, valid_until=:vuntil, is_active=:active
                     WHERE coupon_id=:id'
                )->execute([
                    ':code' => $code, ':desc' => $description, ':dtype' => $discType, ':dval' => $discValue,
                    ':minord' => $minOrder, ':maxdisc' => $maxDisc, ':limit' => $usageLimit,
                    ':vfrom' => $validFrom, ':vuntil' => $validUntil, ':active' => $isActive, ':id' => $couponId,
                ]);
                set_flash('success', 'Coupon updated.');
            } else {
                try {
                    $db->prepare(
                        'INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount,
                                               max_discount_amount, usage_limit, valid_from, valid_until, is_active)
                         VALUES (:code, :desc, :dtype, :dval, :minord, :maxdisc, :limit, :vfrom, :vuntil, :active)'
                    )->execute([
                        ':code' => $code, ':desc' => $description, ':dtype' => $discType, ':dval' => $discValue,
                        ':minord' => $minOrder, ':maxdisc' => $maxDisc, ':limit' => $usageLimit,
                        ':vfrom' => $validFrom, ':vuntil' => $validUntil, ':active' => $isActive,
                    ]);
                    set_flash('success', 'Coupon added.');
                } catch (PDOException $e) {
                    $errors[] = 'A coupon with this code already exists.';
                }
            }
            if (empty($errors)) {
                redirect(ADMIN_URL . '/coupons/index.php');
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $db->prepare('SELECT * FROM coupons WHERE coupon_id = :id');
    $stmt->execute([':id' => (int) $_GET['edit']]);
    $editing = $stmt->fetch();
}

$coupons = $db->query('SELECT * FROM coupons ORDER BY coupon_id DESC')->fetchAll();

$pageTitle = 'Manage Coupons';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card stat-card p-3">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Used</th><th>Valid Until</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($coupons as $c): ?>
                        <tr>
                            <td><strong><?= e($c['code']) ?></strong></td>
                            <td><?= $c['discount_type'] === 'flat' ? format_price((float) $c['discount_value']) : $c['discount_value'] . '%' ?></td>
                            <td><?= format_price((float) $c['min_order_amount']) ?></td>
                            <td><?= (int) $c['used_count'] ?><?= $c['usage_limit'] ? ' / ' . (int) $c['usage_limit'] : '' ?></td>
                            <td><?= date('d M Y', strtotime($c['valid_until'])) ?></td>
                            <td><span class="badge bg-<?= $c['is_active'] ? 'success' : 'secondary' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <a href="?edit=<?= (int) $c['coupon_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="coupon_id" value="<?= (int) $c['coupon_id'] ?>">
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
    <div class="col-lg-5">
        <div class="card stat-card p-4">
            <h6 class="fw-bold mb-3"><?= $editing ? 'Edit Coupon' : 'Add New Coupon' ?></h6>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
            <?php endif; ?>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="coupon_id" value="<?= $editing ? (int) $editing['coupon_id'] : 0 ?>">
                <div class="mb-2">
                    <label class="form-label small">Coupon Code</label>
                    <input type="text" name="code" class="form-control" required value="<?= e($editing['code'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Description</label>
                    <input type="text" name="description" class="form-control" value="<?= e($editing['description'] ?? '') ?>">
                </div>
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="form-label small">Type</label>
                        <select name="discount_type" class="form-select">
                            <option value="percent" <?= ($editing['discount_type'] ?? '') === 'percent' ? 'selected' : '' ?>>Percent</option>
                            <option value="flat" <?= ($editing['discount_type'] ?? '') === 'flat' ? 'selected' : '' ?>>Flat</option>
                        </select>
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label small">Value</label>
                        <input type="number" step="0.01" name="discount_value" class="form-control" required value="<?= e((string) ($editing['discount_value'] ?? '')) ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="form-label small">Min Order Amt</label>
                        <input type="number" step="0.01" name="min_order_amount" class="form-control" value="<?= e((string) ($editing['min_order_amount'] ?? 0)) ?>">
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label small">Max Discount</label>
                        <input type="number" step="0.01" name="max_discount_amount" class="form-control" value="<?= e((string) ($editing['max_discount_amount'] ?? '')) ?>">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Usage Limit (blank = unlimited)</label>
                    <input type="number" name="usage_limit" class="form-control" value="<?= e((string) ($editing['usage_limit'] ?? '')) ?>">
                </div>
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="form-label small">Valid From</label>
                        <input type="datetime-local" name="valid_from" class="form-control" required
                               value="<?= isset($editing['valid_from']) ? date('Y-m-d\TH:i', strtotime($editing['valid_from'])) : '' ?>">
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label small">Valid Until</label>
                        <input type="datetime-local" name="valid_until" class="form-control" required
                               value="<?= isset($editing['valid_until']) ? date('Y-m-d\TH:i', strtotime($editing['valid_until'])) : '' ?>">
                    </div>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="is_active" class="form-check-input" id="coupActive" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="coupActive">Active</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 rounded-pill"><?= $editing ? 'Update' : 'Add' ?> Coupon</button>
                <?php if ($editing): ?>
                    <a href="<?= ADMIN_URL ?>/coupons/index.php" class="btn btn-outline-secondary w-100 rounded-pill mt-2">Cancel Edit</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
