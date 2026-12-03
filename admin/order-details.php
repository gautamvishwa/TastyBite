<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Order Details';
$active    = 'orders';

$id = safe_int(query_param('id'), 0);
$order = $id > 0
    ? db_one(
        'SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
         FROM orders o INNER JOIN users u ON u.id = o.user_id
         WHERE o.id = ? LIMIT 1',
        [$id]
    )
    : null;

if (!$order) {
    http_response_code(404);
}

if ($order && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $action = post('action');

    if ($action === 'update_status') {
        $newStatus = post('status');
        $allowed   = allowed_order_statuses($order['status']);

        if (!in_array($newStatus, $allowed, true)) {
            set_flash('error', 'That status change is not allowed from the current status.');
        } else {
            db_exec('UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$newStatus, $id]);
            set_flash('success', 'Order status changed to ' . $newStatus . '. The customer can now see this update.');
        }
    } elseif ($action === 'mark_paid') {
        $payment = payment_for_order($id);
        if (!$payment || $payment['payment_status'] === 'Paid') {
            set_flash('warning', 'This payment has already been marked as Paid.');
        } elseif ($order['status'] === ORDER_STATUS_CANCELLED) {
            set_flash('error', 'Cancelled orders cannot be marked as paid.');
        } elseif (!in_array($order['status'], [ORDER_STATUS_OUT_FOR_DELIVERY, ORDER_STATUS_DELIVERED], true)) {
            set_flash('error', 'Payment can only be collected when the order is Out for Delivery or Delivered.');
        } else {
            db_exec('UPDATE payments SET payment_status = ?, updated_at = CURRENT_TIMESTAMP WHERE order_id = ?', ['Paid', $id]);
            set_flash('success', 'Payment marked as Paid.');
        }
    } else {
        set_flash('error', 'Invalid order action.');
    }

    redirect('admin/order-details.php?id=' . $id);
}

require_once __DIR__ . '/includes/header.php';

if (!$order): ?>
    <div class="admin-empty"><i class="bi bi-exclamation-triangle"></i>Order not found. <a href="<?= e(app_url('admin/orders.php')) ?>">Back to orders</a></div>
<?php else:
    $items   = order_items($id);
    $payment = payment_for_order($id);
    $allowed = allowed_order_statuses($order['status']);
    ?>
    <div class="admin-page-head">
        <div>
            <h2>Order <?= e($order['order_number']) ?></h2>
            <p>Placed on <?= e(date_label($order['created_at'], true)) ?> by <?= e($order['customer_name']) ?>.</p>
        </div>
        <a href="<?= e(app_url('admin/orders.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Orders</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="admin-card">
                <div class="admin-card-header"><h5><i class="bi bi-basket me-2"></i>Ordered Products</h5></div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Product</th><th class="text-center">Price</th><th class="text-center">Quantity</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><div class="d-flex align-items-center gap-3"><img src="<?= e(image_url($item['current_image'])) ?>" alt="<?= e($item['product_name']) ?>" class="admin-table-img"><strong><?= e($item['product_name']) ?></strong></div></td>
                                    <td class="text-center"><?= e(format_money($item['price'])) ?></td>
                                    <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                    <td class="text-end"><?= e(format_money($item['subtotal'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-header"><h5><i class="bi bi-geo-alt me-2"></i>Delivery Details</h5></div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><span class="text-muted small d-block">Full Name</span><strong><?= e($order['full_name']) ?></strong></div>
                        <div class="col-md-6"><span class="text-muted small d-block">Mobile Number</span><strong><?= e($order['phone']) ?></strong></div>
                        <div class="col-12"><span class="text-muted small d-block">Address</span><strong><?= e($order['address']) ?>, <?= e($order['city']) ?>, <?= e($order['state']) ?> - <?= e($order['pincode']) ?></strong></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-card">
                <div class="admin-card-header"><h5><i class="bi bi-sliders2 me-2"></i>Order Controls</h5></div>
                <div class="admin-card-body">
                    <div class="summary-row"><span>Current Status</span><?= status_badge($order['status']) ?></div>
                    <div class="summary-row"><span>Payment</span><?= status_badge($payment['payment_status'] ?? 'Pending') ?></div>
                    <hr>

                    <?php if ($allowed): ?>
                        <form method="post" action="<?= e(app_url('admin/order-details.php?id=' . $id)) ?>">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="update_status">
                            <label for="status" class="form-label small">Update Order Status</label>
                            <select name="status" id="status" class="form-select status-select mb-3" data-status-confirm="Change order status?" required>
                                <?php foreach ($allowed as $option): ?>
                                    <option value="<?= e($option) ?>"><?= e($option) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary w-100">Update Status</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-secondary small mb-0">This order is in a final state. No further status changes are allowed.</div>
                    <?php endif; ?>

                    <?php if ($payment && $payment['payment_status'] === 'Pending' && !in_array($order['status'], [ORDER_STATUS_CANCELLED], true)): ?>
                        <form method="post" action="<?= e(app_url('admin/order-details.php?id=' . $id)) ?>" class="mt-3">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="mark_paid">
                            <button type="submit" class="btn btn-outline-success w-100" data-mark-paid="Confirm cash collection and mark payment as Paid?">
                                <i class="bi bi-cash-coin me-1"></i>Mark Payment as Paid
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-header"><h5><i class="bi bi-receipt me-2"></i>Payment Summary</h5></div>
                <div class="admin-card-body">
                    <div class="summary-row"><span>Subtotal</span><strong><?= e(format_money($order['subtotal'])) ?></strong></div>
                    <div class="summary-row"><span>Delivery Charge</span><strong><?= e(format_money($order['delivery_charge'])) ?></strong></div>
                    <div class="summary-row total"><span>Grand Total</span><strong><?= e(format_money($order['total_amount'])) ?></strong></div>
                    <hr>
                    <div class="summary-row"><span>Method</span><strong><?= e(payment_method_label($payment['payment_method'] ?? null)) ?></strong></div>
                    <div class="summary-row"><span>Last Updated</span><strong class="small"><?= e(date_label($order['updated_at'], true)) ?></strong></div>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-header"><h5><i class="bi bi-person me-2"></i>Customer</h5></div>
                <div class="admin-card-body">
                    <p class="mb-1"><strong><?= e($order['customer_name']) ?></strong></p>
                    <p class="mb-1 small text-muted"><?= e($order['customer_email']) ?></p>
                    <p class="mb-0 small text-muted"><?= e($order['customer_phone']) ?></p>
                    <a href="<?= e(app_url('admin/orders.php?customer=' . (int) $order['user_id'])) ?>" class="btn btn-sm btn-outline-primary mt-3">View Customer Orders</a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
