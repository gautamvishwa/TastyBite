<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Customers';
$active    = 'customers';

$search = query_param('search');
$where  = ["u.role = 'customer'"];
$params = [];

if ($search !== '') {
    $where[]  = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$customers = db_all(
    'SELECT u.id, u.name, u.email, u.phone, u.address, u.created_at,
            COUNT(o.id) AS total_orders,
            COALESCE(SUM(CASE WHEN o.status <> ? THEN o.total_amount ELSE 0 END), 0) AS total_spent
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     WHERE ' . implode(' AND ', $where) . '
     GROUP BY u.id
     ORDER BY u.id DESC',
    array_merge([ORDER_STATUS_CANCELLED], $params)
);

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Registered Customers</h2><p>View customer accounts and their order history. Passwords are never displayed.</p></div>
    <span class="badge bg-primary-subtle text-primary-emphasis fs-6"><?= count($customers) ?> customer<?= count($customers) === 1 ? '' : 's' ?></span>
</div>

<div class="admin-card">
    <form class="filter-bar" method="get" action="<?= e(app_url('admin/customers.php')) ?>">
        <div class="form-group">
            <label class="form-label" for="search">Search Customers</label>
            <input type="search" name="search" id="search" class="form-control" value="<?= e($search) ?>" placeholder="Name, email or mobile number">
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search !== ''): ?><a href="<?= e(app_url('admin/customers.php')) ?>" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
    </form>

    <div class="table-responsive">
        <?php if (!$customers): ?>
            <div class="admin-empty"><i class="bi bi-people"></i>No customers found.</div>
        <?php else: ?>
            <table class="table align-middle" data-table-search="#customersTable">
                <thead><tr><th>Name</th><th>Email</th><th>Mobile</th><th>Orders</th><th>Total Spent</th><th>Registered</th><th class="text-end">Action</th></tr></thead>
                <tbody id="customersTable">
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="admin-user-avatar"><?= e(strtoupper(substr($customer['name'], 0, 1))) ?></span>
                                    <strong><?= e($customer['name']) ?></strong>
                                </div>
                            </td>
                            <td class="small text-muted"><?= e($customer['email']) ?></td>
                            <td class="small text-muted"><?= e($customer['phone'] ?: '—') ?></td>
                            <td><?= (int) $customer['total_orders'] ?></td>
                            <td><strong><?= e(format_money($customer['total_spent'])) ?></strong></td>
                            <td class="small text-muted"><?= e(date_label($customer['created_at'])) ?></td>
                            <td class="text-end"><a href="<?= e(app_url('admin/orders.php?customer=' . (int) $customer['id'])) ?>" class="btn btn-sm btn-outline-primary">Order History</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
