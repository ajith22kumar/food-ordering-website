<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin_login();

$db = getDB();
$statusFilter = clean_input($_GET['status'] ?? '');

$sql = "SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON u.user_id = o.user_id";
$params = [];
if ($statusFilter !== '') {
    $sql .= " WHERE o.order_status = :status";
    $params[':status'] = $statusFilter;
}
$sql .= " ORDER BY o.placed_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusColors = [
    'pending' => 'secondary', 'confirmed' => 'info', 'preparing' => 'warning',
    'out_for_delivery' => 'primary', 'delivered' => 'success', 'cancelled' => 'danger',
];

$pageTitle = 'Manage Orders';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex gap-2 mb-3 flex-wrap">
    <a href="?" class="btn btn-sm <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill">All</a>
    <?php foreach (['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'] as $s): ?>
        <a href="?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter === $s ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill">
            <?= ucwords(str_replace('_',' ',$s)) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card stat-card p-3">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Order #</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['order_number']) ?></td>
                    <td><?= e($o['full_name']) ?><br><span class="text-muted small"><?= e($o['email']) ?></span></td>
                    <td><?= format_price((float) $o['total_amount']) ?></td>
                    <td><?= strtoupper($o['payment_method']) ?> / <?= ucfirst($o['payment_status']) ?></td>
                    <td><span class="badge bg-<?= $statusColors[$o['order_status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_',' ',$o['order_status'])) ?></span></td>
                    <td><?= date('d M, h:i A', strtotime($o['placed_at'])) ?></td>
                    <td><a href="<?= ADMIN_URL ?>/orders/view.php?id=<?= (int) $o['order_id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
