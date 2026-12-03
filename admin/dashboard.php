<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Dashboard';
$active    = 'dashboard';

$totalOrders     = (int) db_value('SELECT COUNT(*) FROM orders');
$totalProducts   = (int) db_value('SELECT COUNT(*) FROM products');
$totalCategories = (int) db_value('SELECT COUNT(*) FROM categories');
$totalCustomers  = (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$pendingOrders   = (int) db_value("SELECT COUNT(*) FROM orders WHERE status = 'Pending'");
$deliveredOrders = (int) db_value("SELECT COUNT(*) FROM orders WHERE status = 'Delivered'");
$totalRevenue    = (float) db_value("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'Cancelled'");

$recentOrders = db_all(
    'SELECT o.*, u.name AS customer_name, p.payment_status
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     LEFT JOIN payments p ON p.order_id = o.id
     ORDER BY o.id DESC LIMIT 8'
);

$latestCustomers = db_all(
    "SELECT id, name, email, phone, created_at FROM users WHERE role = 'customer' ORDER BY id DESC LIMIT 5"
);

$statusSummary = db_all(
    'SELECT status, COUNT(*) AS total FROM orders GROUP BY status ORDER BY FIELD(status,
        "Pending", "Confirmed", "Preparing", "Out for Delivery", "Delivered", "Cancelled")'
);

$salesRows = db_all(
    "SELECT DATE(created_at) AS sale_day, COALESCE(SUM(total_amount), 0) AS total
     FROM orders
     WHERE status <> 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at)"
);
$salesMap = [];
foreach ($salesRows as $row) {
    $salesMap[$row['sale_day']] = (float) $row['total'];
}

$salesSummary = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime('-' . $i . ' days'));
    $salesSummary[] = ['day' => $day, 'total' => $salesMap[$day] ?? 0.0];
}
$maxSale = max(1.0, ...array_column($salesSummary, 'total'));

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div>
        <h2>Dashboard</h2>
        <p>Welcome back, <?= e(current_admin()['name']) ?>. Here is what is happening with <?= e(setting('site_name', 'TastyBite')) ?> today.</p>
    </div>
    <a href="<?= e(app_url('admin/add-product.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Product</a>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div><div class="stat-label">Total Orders</div><div class="stat-value"><?= $totalOrders ?></div><div class="stat-trend">All recorded orders</div></div>
        <span class="stat-icon orange"><i class="bi bi-bag"></i></span>
    </div>
    <div class="stat-card">
        <div><div class="stat-label">Total Products</div><div class="stat-value"><?= $totalProducts ?></div><div class="stat-trend">Catalog items</div></div>
        <span class="stat-icon blue"><i class="bi bi-basket"></i></span>
    </div>
    <div class="stat-card">
        <div><div class="stat-label">Categories</div><div class="stat-value"><?= $totalCategories ?></div><div class="stat-trend">Food groups</div></div>
        <span class="stat-icon orange"><i class="bi bi-grid"></i></span>
    </div>
    <div class="stat-card">
        <div><div class="stat-label">Total Customers</div><div class="stat-value"><?= $totalCustomers ?></div><div class="stat-trend">Registered users</div></div>
        <span class="stat-icon blue"><i class="bi bi-people"></i></span>
    </div>
    <div class="stat-card">
        <div><div class="stat-label">Pending Orders</div><div class="stat-value"><?= $pendingOrders ?></div><div class="stat-trend">Need attention</div></div>
        <span class="stat-icon red"><i class="bi bi-hourglass-split"></i></span>
    </div>
    <div class="stat-card">
        <div><div class="stat-label">Delivered Orders</div><div class="stat-value"><?= $deliveredOrders ?></div><div class="stat-trend">Successfully completed</div></div>
        <span class="stat-icon green"><i class="bi bi-check2-circle"></i></span>
    </div>
    <div class="stat-card">
        <div><div class="stat-label">Total Revenue</div><div class="stat-value"><?= e(format_money($totalRevenue)) ?></div><div class="stat-trend">Cancelled orders excluded</div></div>
        <span class="stat-icon green"><i class="bi bi-currency-rupee"></i></span>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5><i class="bi bi-clock-history me-2"></i>Recent Orders</h5>
                <a href="<?= e(app_url('admin/orders.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <?php if (!$recentOrders): ?>
                    <div class="admin-empty"><i class="bi bi-inbox"></i>No orders have been placed yet.</div>
                <?php else: ?>
                    <table class="table align-middle" data-table-search="#recentOrdersTable">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Order Status</th><th>Payment</th><th></th></tr></thead>
                        <tbody id="recentOrdersTable">
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><strong><?= e($order['order_number']) ?></strong></td>
                                    <td><?= e($order['customer_name']) ?></td>
                                    <td><?= e(date_label($order['created_at'])) ?></td>
                                    <td><strong><?= e(format_money($order['total_amount'])) ?></strong></td>
                                    <td><?= status_badge($order['status']) ?></td>
                                    <td><?= status_badge($order['payment_status'] ?? 'Pending') ?></td>
                                    <td><a href="<?= e(app_url('admin/order-details.php?id=' . (int) $order['id'])) ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="admin-card">
            <div class="admin-card-header"><h5><i class="bi bi-pie-chart me-2"></i>Order Status Summary</h5></div>
            <div class="admin-card-body">
                <?php if (!$statusSummary): ?>
                    <p class="text-muted mb-0">No order data available yet.</p>
                <?php else: ?>
                    <div class="status-summary-list">
                        <?php foreach ($statusSummary as $row): ?>
                            <div class="summary-row"><span><?= status_badge($row['status']) ?></span><strong><?= (int) $row['total'] ?></strong></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="admin-card">
            <div class="admin-card-header"><h5><i class="bi bi-graph-up me-2"></i>Sales Summary (Last 7 Days)</h5></div>
            <div class="admin-card-body">
                <div class="sales-bars">
                    <?php foreach ($salesSummary as $sale): ?>
                        <div class="sales-bar-item" title="<?= e(format_money($sale['total'])) ?> on <?= e(date_label($sale['day'])) ?>">
                            <div class="sales-bar-track">
                                <div class="sales-bar-fill" style="height: <?= max(4, (int) round(($sale['total'] / $maxSale) * 100)) ?>%"></div>
                            </div>
                            <small><?= e(date('D', strtotime($sale['day']))) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-muted small mt-3 mb-0">Only non-cancelled orders are included in revenue.</p>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5><i class="bi bi-person-plus me-2"></i>Latest Customers</h5>
                <a href="<?= e(app_url('admin/customers.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <?php if (!$latestCustomers): ?>
                    <div class="admin-empty"><i class="bi bi-people"></i>No customers registered yet.</div>
                <?php else: ?>
                    <table class="table align-middle">
                        <thead><tr><th>Name</th><th>Email</th><th>Joined</th></tr></thead>
                        <tbody>
                            <?php foreach ($latestCustomers as $customer): ?>
                                <tr>
                                    <td><strong><?= e($customer['name']) ?></strong></td>
                                    <td class="small text-muted"><?= e($customer['email']) ?></td>
                                    <td class="small text-muted"><?= e(date_label($customer['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
