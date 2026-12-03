<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Orders';
$active    = 'orders';

$search    = query_param('search');
$status    = query_param('status');
$date      = query_param('date');
$customerId= safe_int(query_param('customer'), 0);

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if (in_array($status, all_order_statuses(), true)) {
    $where[]  = 'o.status = ?';
    $params[] = $status;
}
if ($customerId > 0) {
    $where[]  = 'o.user_id = ?';
    $params[] = $customerId;
}
if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $where[]  = 'DATE(o.created_at) = ?';
    $params[] = $date;
}

$orders = db_all(
    'SELECT o.*, u.name AS customer_name, u.email AS customer_email, p.payment_status, p.payment_method
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY o.id DESC',
    $params
);

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Order Management</h2><p>View all orders, filter by status and update delivery progress.</p></div>
    <span class="badge bg-primary-subtle text-primary-emphasis fs-6"><?= count($orders) ?> result<?= count($orders) === 1 ? '' : 's' ?></span>
</div>

<div class="admin-card">
    <form class="filter-bar" method="get" action="<?= e(app_url('admin/orders.php')) ?>">
        <div class="form-group">
            <label class="form-label" for="search">Order / Customer</label>
            <input type="text" name="search" id="search" class="form-control" value="<?= e($search) ?>" placeholder="Order number, name, email or phone">
        </div>
        <div class="form-group">
            <label class="form-label" for="status">Order Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">All statuses</option>
                <?php foreach (all_order_statuses() as $option): ?>
                    <option value="<?= e($option) ?>" <?= ($status === $option) ? 'selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="date">Order Date</label>
            <input type="date" name="date" id="date" class="form-control" value="<?= e($date) ?>">
        </div>
        <?php if ($customerId > 0): ?><input type="hidden" name="customer" value="<?= $customerId ?>"><?php endif; ?>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($search !== '' || $status !== '' || $date !== '' || $customerId > 0): ?>
            <a href="<?= e(app_url('admin/orders.php')) ?>" class="btn btn-outline-secondary">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <?php if (!$orders): ?>
            <div class="admin-empty"><i class="bi bi-bag-x"></i>No orders match your filters.</div>
        <?php else: ?>
            <table class="table align-middle">
                <thead><tr><th>Order Number</th><th>Customer</th><th>Date</th><th>Total</th><th>Order Status</th><th>Payment</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_number']) ?></strong></td>
                            <td>
                                <div><?= e($order['customer_name']) ?></div>
                                <div class="small text-muted"><?= e($order['customer_email']) ?></div>
                            </td>
                            <td class="small text-muted"><?= e(date_label($order['created_at'], true)) ?></td>
                            <td><strong><?= e(format_money($order['total_amount'])) ?></strong></td>
                            <td><?= status_badge($order['status']) ?></td>
                            <td><?= status_badge($order['payment_status'] ?? 'Pending') ?></td>
                            <td class="text-end"><a href="<?= e(app_url('admin/order-details.php?id=' . (int) $order['id'])) ?>" class="btn btn-sm btn-outline-primary">View Details</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
