<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$userId = current_user_id();
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $label     = clean_input($_POST['label'] ?? 'Home');
    $name      = clean_input($_POST['recipient_name'] ?? '');
    $phone     = clean_input($_POST['phone'] ?? '');
    $line1     = clean_input($_POST['address_line1'] ?? '');
    $line2     = clean_input($_POST['address_line2'] ?? '');
    $city      = clean_input($_POST['city'] ?? '');
    $state     = clean_input($_POST['state'] ?? '');
    $postal    = clean_input($_POST['postal_code'] ?? '');
    $isDefault = isset($_POST['is_default']) ? 1 : 0;

    if ($name === '' || $line1 === '' || $city === '' || $state === '' || $postal === '') {
        $errors[] = 'Please fill in all required address fields.';
    }
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Please enter a valid 10-digit phone number.';
    }

    if (empty($errors)) {
        if ($isDefault) {
            $db->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = :uid')->execute([':uid' => $userId]);
        }
        $stmt = $db->prepare(
            'INSERT INTO addresses (user_id, label, recipient_name, phone, address_line1, address_line2, city, state, postal_code, is_default)
             VALUES (:uid, :label, :name, :phone, :line1, :line2, :city, :state, :postal, :is_default)'
        );
        $stmt->execute([
            ':uid' => $userId, ':label' => $label, ':name' => $name, ':phone' => $phone,
            ':line1' => $line1, ':line2' => $line2 ?: null, ':city' => $city,
            ':state' => $state, ':postal' => $postal, ':is_default' => $isDefault,
        ]);
        set_flash('success', 'Address added successfully.');
        redirect(SITE_URL . '/addresses.php');
    }
}

$addresses = $db->prepare('SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC, address_id DESC');
$addresses->execute([':uid' => $userId]);
$addresses = $addresses->fetchAll();

$pageTitle = 'My Addresses';
include __DIR__ . '/includes/templates/header.php';
?>

<section class="py-5">
    <div class="container">
        <h2 class="fw-bold mb-4">My Addresses</h2>
        <div class="row g-4">
            <div class="col-lg-7">
                <?php if (empty($addresses)): ?>
                    <p class="text-muted">No saved addresses yet. Add one using the form.</p>
                <?php endif; ?>
                <?php foreach ($addresses as $addr): ?>
                    <div class="card border-0 shadow-sm rounded-4 mb-3 p-3">
                        <div class="d-flex justify-content-between">
                            <h6 class="fw-bold"><?= e($addr['label']) ?> <?= $addr['is_default'] ? '<span class="badge bg-primary ms-2">Default</span>' : '' ?></h6>
                        </div>
                        <p class="mb-1"><?= e($addr['recipient_name']) ?> &middot; <?= e($addr['phone']) ?></p>
                        <p class="text-muted small mb-0">
                            <?= e($addr['address_line1']) ?><?= $addr['address_line2'] ? ', ' . e($addr['address_line2']) : '' ?>,
                            <?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <?= e($addr['postal_code']) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h5 class="fw-bold mb-3">Add New Address</h5>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger"><?php foreach ($errors as $e2): ?><div><?= e($e2) ?></div><?php endforeach; ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-2">
                            <label class="form-label small">Label</label>
                            <input type="text" name="label" class="form-control" value="Home" placeholder="Home / Office">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Recipient Name</label>
                            <input type="text" name="recipient_name" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Phone</label>
                            <input type="text" name="phone" class="form-control" maxlength="10" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Address Line 1</label>
                            <input type="text" name="address_line1" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Address Line 2</label>
                            <input type="text" name="address_line2" class="form-control">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small">City</label>
                                <input type="text" name="city" class="form-control" required>
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small">State</label>
                                <input type="text" name="state" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Postal Code</label>
                            <input type="text" name="postal_code" class="form-control" required>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_default" id="isDefault">
                            <label class="form-check-label small" for="isDefault">Set as default address</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">Save Address</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/templates/footer.php'; ?>
