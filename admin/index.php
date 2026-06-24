<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();

$db = getDB();

$totalOrders   = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue  = (float) $db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$totalUsers    = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalFoods    = (int) $db->query('SELECT COUNT(*) FROM foods')->fetchColumn();
$pendingOrders = (int) $db->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending','confirmed','preparing')")->fetchColumn();

$recentOrders = $db->query(
    "SELECT o.*, u.full_name FROM orders o JOIN users u ON u.user_id = o.user_id ORDER BY o.placed_at DESC LIMIT 8"
)->fetchAll();

// Last 7 days revenue for chart
$revenueByDay = $db->query(
    "SELECT DATE(placed_at) AS day, SUM(total_amount) AS revenue
     FROM orders
     WHERE placed_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(placed_at)
     ORDER BY day ASC"
)->fetchAll();

$chartLabels = [];
$chartData   = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d M', strtotime($date));
    $found = 0;
    foreach ($revenueByDay as $row) {
        if ($row['day'] === $date) {
            $found = (float) $row['revenue'];
            break;
        }
    }
    $chartData[] = $found;
}

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-3 d-flex flex-row align-items-center gap-3">
            <div class="stat-icon bg-primary text-white"><i class="fa-solid fa-receipt"></i></div>
            <div>
                <p class="text-muted small mb-0">Total Orders</p>
                <h4 class="fw-bold mb-0"><?= $totalOrders ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 d-flex flex-row align-items-center gap-3">
            <div class="stat-icon bg-success text-white"><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <div>
                <p class="text-muted small mb-0">Total Revenue</p>
                <h4 class="fw-bold mb-0"><?= format_price($totalRevenue) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 d-flex flex-row align-items-center gap-3">
            <div class="stat-icon bg-info text-white"><i class="fa-solid fa-users"></i></div>
            <div>
                <p class="text-muted small mb-0">Total Users</p>
                <h4 class="fw-bold mb-0"><?= $totalUsers ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3 d-flex flex-row align-items-center gap-3">
            <div class="stat-icon bg-warning text-white"><i class="fa-solid fa-burger"></i></div>
            <div>
                <p class="text-muted small mb-0">Menu Items</p>
                <h4 class="fw-bold mb-0"><?= $totalFoods ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card stat-card p-4">
            <h6 class="fw-bold mb-3">Revenue - Last 7 Days</h6>
            <canvas id="revenueChart" height="100"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card stat-card p-4 h-100">
            <h6 class="fw-bold mb-3">Pending Orders</h6>
            <div class="d-flex align-items-center justify-content-center flex-column h-100">
                <h1 class="fw-bold text-warning"><?= $pendingOrders ?></h1>
                <p class="text-muted">orders need attention</p>
                <a href="<?= ADMIN_URL ?>/orders/index.php" class="btn btn-outline-primary btn-sm rounded-pill">View Orders</a>
            </div>
        </div>
    </div>
</div>

<div class="card stat-card p-4">
    <h6 class="fw-bold mb-3">Recent Orders</h6>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Order #</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td><a href="<?= ADMIN_URL ?>/orders/view.php?id=<?= (int) $o['order_id'] ?>"><?= e($o['order_number']) ?></a></td>
                    <td><?= e($o['full_name']) ?></td>
                    <td><?= format_price((float) $o['total_amount']) ?></td>
                    <td><span class="badge bg-secondary"><?= ucwords(str_replace('_',' ',$o['order_status'])) ?></span></td>
                    <td><?= date('d M, h:i A', strtotime($o['placed_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?= json_encode($chartData) ?>,
            borderColor: '#fd5c63',
            backgroundColor: 'rgba(253,92,99,0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: { plugins: { legend: { display: false } } }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
