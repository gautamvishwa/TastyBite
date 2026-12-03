<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_customer();

$pageTitle  = 'Order Details';
$activeNav  = '';
$customerId = (int) current_customer()['id'];
$id         = safe_int(query_param('id'), 0);

$order = ($id > 0)
    ? db_one('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1', [$id, $customerId])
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
            <p>This order does not exist or does not belong to your account.</p>
            <a href="<?= e(app_url('my-orders.php')) ?>" class="btn btn-primary btn-sm">Back to My Orders</a>
        </div>
    </div></section>
<?php else:
    $items   = order_items((int) $order['id']);
    $payment = payment_for_order((int) $order['id']);
    ?>
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(app_url('my-orders.php')) ?>">My Orders</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($order['order_number']) ?></li>
                </ol>
            </nav>
            <h1 class="page-title">Order Details</h1>
            <p class="page-subtitle">Order <strong><?= e($order['order_number']) ?></strong> placed on <?= e(date_label($order['created_at'], true)) ?>.</p>
        </div>
    </section>

    <section class="section-block">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card app-form-card mb-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-bag me-2"></i>Products</h5>
                            <?= status_badge($order['status']) ?>
                        </div>
                        <div class="table-responsive px-4 pb-4">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Product</th><th class="text-center">Price at order time</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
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

                    <div class="card app-form-card">
                        <div class="card-header bg-transparent border-0 pt-4 px-4"><h5 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Delivery Address</h5></div>
                        <div class="card-body px-4 pb-4">
                            <p class="mb-1"><strong><?= e($order['full_name']) ?></strong></p>
                            <p class="mb-1 text-muted"><?= e($order['phone']) ?></p>
                            <p class="mb-0 text-muted"><?= e($order['address']) ?>, <?= e($order['city']) ?>, <?= e($order['state']) ?> - <?= e($order['pincode']) ?></p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card summary-card app-form-card">
                        <div class="card-body">
                            <h5 class="mb-4">Order Summary</h5>
                            <div class="summary-row"><span>Subtotal</span><strong><?= e(format_money($order['subtotal'])) ?></strong></div>
                            <div class="summary-row"><span>Delivery Charge</span><strong><?= e(format_money($order['delivery_charge'])) ?></strong></div>
                            <div class="summary-row total"><span>Grand Total</span><strong><?= e(format_money($order['total_amount'])) ?></strong></div>
                            <hr>
                            <div class="summary-row"><span>Payment Method</span><strong><?= e(payment_method_label($payment['payment_method'] ?? null)) ?></strong></div>
                            <div class="summary-row"><span>Payment Status</span><?= status_badge($payment['payment_status'] ?? 'Pending') ?></div>
                            <div class="summary-row"><span>Order Status</span><?= status_badge($order['status']) ?></div>
                            <div class="summary-row"><span>Last Updated</span><strong><?= e(date_label($order['updated_at'], true)) ?></strong></div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-4">
                        <i class="bi bi-info-circle me-2"></i>Order status changes made by the administrator appear here automatically.
                    </div>
                    <a href="<?= e(app_url('my-orders.php')) ?>" class="btn btn-outline-primary w-100">Back to My Orders</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
