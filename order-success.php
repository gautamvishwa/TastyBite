<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_customer();

$pageTitle = 'Order Confirmation';
$activeNav = '';
$orderNumber = query_param('order_number');
$customerId  = (int) current_customer()['id'];

$order = ($orderNumber !== '')
    ? db_one('SELECT * FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1', [$orderNumber, $customerId])
    : null;

if (!$order) {
    http_response_code(404);
}

require_once __DIR__ . '/includes/header.php';

if (!$order): ?>
    <section class="section-block"><div class="container">
        <div class="empty-state">
            <i class="bi bi-exclamation-triangle"></i>
            <h4>Order not found</h4>
            <p>We could not find this order in your account.</p>
            <a href="<?= e(app_url('my-orders.php')) ?>" class="btn btn-primary btn-sm">View My Orders</a>
        </div>
    </div></section>
<?php else:
    $items   = order_items((int) $order['id']);
    $payment = payment_for_order((int) $order['id']);
    ?>
    <section class="success-section">
        <div class="container">
            <div class="success-card">
                <span class="success-icon"><i class="bi bi-check-lg"></i></span>
                <h1>Order Placed Successfully!</h1>
                <p class="text-muted">Thank you, <?= e($order['full_name']) ?>. Your order is confirmed and will be prepared shortly.</p>
                <div class="success-order-number">Order Number: <strong><?= e($order['order_number']) ?></strong></div>
            </div>
        </div>
    </section>

    <section class="section-block">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card app-form-card">
                        <div class="card-header bg-transparent border-0 pt-4 px-4"><h5 class="mb-0"><i class="bi bi-bag me-2"></i>Ordered Products</h5></div>
                        <div class="table-responsive px-4 pb-4">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Product</th><th class="text-center">Price</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td><div class="d-flex align-items-center gap-3"><img src="<?= e(image_url($item['current_image'])) ?>" alt="<?= e($item['product_name']) ?>" class="cart-thumb"><strong><?= e($item['product_name']) ?></strong></div></td>
                                            <td class="text-center"><?= e(format_money($item['price'])) ?></td>
                                            <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                            <td class="text-end"><?= e(format_money($item['subtotal'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card app-form-card mb-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4"><h5 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Delivery Details</h5></div>
                        <div class="card-body px-4 pb-4">
                            <p class="mb-1"><strong><?= e($order['full_name']) ?></strong></p>
                            <p class="mb-1 text-muted"><?= e($order['phone']) ?></p>
                            <p class="mb-0 text-muted"><?= e($order['address']) ?>, <?= e($order['city']) ?>, <?= e($order['state']) ?> - <?= e($order['pincode']) ?></p>
                        </div>
                    </div>

                    <div class="card summary-card app-form-card">
                        <div class="card-body">
                            <h5 class="mb-4">Payment &amp; Totals</h5>
                            <div class="summary-row"><span>Subtotal</span><strong><?= e(format_money($order['subtotal'])) ?></strong></div>
                            <div class="summary-row"><span>Delivery Charge</span><strong><?= e(format_money($order['delivery_charge'])) ?></strong></div>
                            <div class="summary-row total"><span>Total Amount</span><strong><?= e(format_money($order['total_amount'])) ?></strong></div>
                            <hr>
                            <div class="summary-row"><span>Payment Method</span><strong>Cash on Delivery</strong></div>
                            <div class="summary-row"><span>Payment Status</span><?= status_badge($payment['payment_status'] ?? 'Pending') ?></div>
                            <div class="summary-row"><span>Order Status</span><?= status_badge($order['status']) ?></div>
                            <div class="summary-row"><span>Order Date</span><strong><?= e(date_label($order['created_at'], true)) ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
                <a href="<?= e(app_url('my-orders.php')) ?>" class="btn btn-primary btn-lg"><i class="bi bi-bag-check me-2"></i>View My Orders</a>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline-dark btn-lg">Continue Shopping</a>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
