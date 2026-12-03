<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_customer();

$pageTitle = 'My Orders';
$activeNav = '';
$customerId = (int) current_customer()['id'];

$orders = db_all(
    'SELECT o.*, p.payment_method, p.payment_status
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.id DESC',
    [$customerId]
);

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">My Orders</li></ol></nav>
        <h1 class="page-title">My Orders</h1>
        <p class="page-subtitle">Track your orders and check the latest delivery status.</p>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <?php if (!$orders): ?>
            <div class="empty-state">
                <i class="bi bi-bag-x"></i>
                <h4>No orders yet</h4>
                <p>Your previous orders will appear here after you place your first order.</p>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary mt-2">Order Food Now</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="card order-card app-form-card mb-3">
                        <div class="card-body">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-3">
                                    <span class="text-muted small d-block">Order Number</span>
                                    <strong><?= e($order['order_number']) ?></strong>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted small d-block">Order Date</span>
                                    <strong><?= e(date_label($order['created_at'])) ?></strong>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted small d-block">Total Amount</span>
                                    <strong class="text-primary"><?= e(format_money($order['total_amount'])) ?></strong>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted small d-block">Payment</span>
                                    <div class="d-flex flex-wrap gap-1"><?= status_badge($order['payment_method'] ?: 'COD') ?> <?= status_badge($order['payment_status'] ?: 'Pending') ?></div>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted small d-block">Order Status</span>
                                    <?= status_badge($order['status']) ?>
                                </div>
                                <div class="col-md-1 text-md-end">
                                    <a href="<?= e(app_url('order-details.php?id=' . (int) $order['id'])) ?>" class="btn btn-outline-primary btn-sm">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
