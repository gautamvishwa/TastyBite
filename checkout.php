<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_customer();

$pageTitle = 'Checkout';
$activeNav = '';
$customer  = current_customer();
$errors    = [];

$items  = cart_items((int) $customer['id']);
$totals = cart_totals((int) $customer['id']);

if (!$items) {
    set_flash('warning', 'Your cart is empty. Add products before checkout.');
    redirect('cart.php');
}
if (!$totals['all_available']) {
    set_flash('error', 'Some cart items are unavailable. Please update your cart before checkout.');
    redirect('cart.php');
}

$delivery = (float) setting('delivery_charge', (string) DEFAULT_DELIVERY_CHARGE);
if ($delivery < 0) {
    $delivery = (float) DEFAULT_DELIVERY_CHARGE;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $fullName = post('full_name');
    $phone    = post('phone');
    $address  = post('address');
    $city     = post('city');
    $state    = post('state');
    $pincode  = post('pincode');

    set_old([
        'full_name' => $fullName,
        'phone'     => $phone,
        'address'   => $address,
        'city'      => $city,
        'state'     => $state,
        'pincode'   => $pincode,
    ]);

    if (strlen($fullName) < 2 || strlen($fullName) > 100) {
        $errors[] = 'Please enter your full name.';
    }
    if (!is_valid_phone($phone)) {
        $errors[] = 'Please enter a valid mobile number.';
    }
    if (strlen($address) < 5) {
        $errors[] = 'Please enter a complete delivery address.';
    }
    if (strlen($city) < 2 || strlen($city) > 100) {
        $errors[] = 'Please enter a valid city.';
    }
    if (strlen($state) < 2 || strlen($state) > 100) {
        $errors[] = 'Please enter a valid state.';
    }
    if (!preg_match('/^[0-9]{4,10}$/', $pincode)) {
        $errors[] = 'Please enter a valid PIN code (4 to 10 digits).';
    }

    if (!$errors) {
        $pdo->beginTransaction();

        try {
            // Lock cart and product rows so prices and availability cannot change mid-checkout.
            $locked = $pdo->prepare(
                'SELECT c.quantity, p.id AS product_id, p.name, p.price
                 FROM cart c
                 INNER JOIN products p ON p.id = c.product_id
                 INNER JOIN categories cat ON cat.id = p.category_id
                 WHERE c.user_id = ? AND p.status = ? AND cat.status = ?
                 FOR UPDATE'
            );
            $locked->execute([(int) $customer['id'], 'available', 'active']);
            $checkoutItems = $locked->fetchAll();

            $cartCountStatement = $pdo->prepare('SELECT COUNT(*) FROM cart WHERE user_id = ?');
            $cartCountStatement->execute([(int) $customer['id']]);
            $cartCount = (int) $cartCountStatement->fetchColumn();

            if (!$checkoutItems || $cartCount !== count($checkoutItems)) {
                throw new RuntimeException('Cart items are no longer available.');
            }

            $subtotal = 0.0;
            foreach ($checkoutItems as $checkoutItem) {
                $subtotal += ((float) $checkoutItem['price']) * ((int) $checkoutItem['quantity']);
            }
            $grandTotal = $subtotal + $delivery;

            $orderNumber = generate_order_number();

            $insertOrder = $pdo->prepare(
                'INSERT INTO orders
                    (order_number, user_id, subtotal, delivery_charge, total_amount,
                     full_name, phone, address, city, state, pincode, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
            );
            $insertOrder->execute([
                $orderNumber,
                (int) $customer['id'],
                number_format($subtotal, 2, '.', ''),
                number_format($delivery, 2, '.', ''),
                number_format($grandTotal, 2, '.', ''),
                $fullName,
                $phone,
                $address,
                $city,
                $state,
                $pincode,
                ORDER_STATUS_PENDING,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($checkoutItems as $checkoutItem) {
                $lineTotal = ((float) $checkoutItem['price']) * ((int) $checkoutItem['quantity']);
                $insertItem->execute([
                    $orderId,
                    (int) $checkoutItem['product_id'],
                    $checkoutItem['name'],
                    number_format((float) $checkoutItem['price'], 2, '.', ''),
                    (int) $checkoutItem['quantity'],
                    number_format($lineTotal, 2, '.', ''),
                ]);
            }

            $insertPayment = $pdo->prepare(
                'INSERT INTO payments (order_id, payment_method, payment_status, amount, created_at, updated_at)
                 VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
            );
            $insertPayment->execute([
                $orderId,
                'COD',
                'Pending',
                number_format($grandTotal, 2, '.', ''),
            ]);

            $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([(int) $customer['id']]);

            $pdo->commit();

            clear_old();
            set_flash('success', 'Your order has been placed successfully.');
            redirect('order-success.php?order_number=' . urlencode($orderNumber));
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Your order could not be placed because the cart changed. Please review your cart and try again.';
            $items  = cart_items((int) $customer['id']);
            $totals = cart_totals((int) $customer['id']);
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(app_url('cart.php')) ?>">Cart</a></li><li class="breadcrumb-item active" aria-current="page">Checkout</li></ol></nav>
        <h1 class="page-title">Checkout</h1>
        <p class="page-subtitle">Confirm your delivery details and place your Cash on Delivery order.</p>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <strong>Order not placed:</strong>
                <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('checkout.php')) ?>" novalidate>
            <?php csrf_field(); ?>
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card app-form-card mb-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4">
                            <h5 class="mb-0"><i class="bi bi-truck me-2"></i>Delivery Information</h5>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= old('full_name', $customer['name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Mobile Number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" value="<?= old('phone', $customer['phone']) ?>" required>
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">Delivery Address</label>
                                    <textarea id="address" name="address" rows="3" class="form-control" placeholder="House no., building, street, area" required><?= old('address', $customer['address'] ?: '') ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label for="city" class="form-label">City</label>
                                    <input type="text" id="city" name="city" class="form-control" value="<?= old('city') ?>" placeholder="Your city" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="state" class="form-label">State</label>
                                    <input type="text" id="state" name="state" class="form-control" value="<?= old('state') ?>" placeholder="Your state" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="pincode" class="form-label">PIN Code</label>
                                    <input type="text" id="pincode" name="pincode" class="form-control" value="<?= old('pincode') ?>" placeholder="560001" inputmode="numeric" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card app-form-card">
                        <div class="card-header bg-transparent border-0 pt-4 px-4">
                            <h5 class="mb-0"><i class="bi bi-cash-coin me-2"></i>Payment Method</h5>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="payment-option selected">
                                <input type="radio" id="cod" name="payment_method" value="COD" checked disabled>
                                <div>
                                    <strong>Cash on Delivery (COD)</strong>
                                    <p class="text-muted small mb-0">Pay in cash when your order arrives. No online payment is required.</p>
                                </div>
                                <i class="bi bi-cash"></i>
                            </div>
                            <input type="hidden" name="payment_method" value="COD">
                            <p class="text-muted small mt-3 mb-0">Payment status will be marked as Pending until our delivery team collects the payment.</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card summary-card app-form-card">
                        <div class="card-body">
                            <h5 class="mb-4"><i class="bi bi-bag-check me-2"></i>Order Summary</h5>
                            <div class="checkout-items">
                                <?php foreach ($items as $item): ?>
                                    <div class="checkout-item">
                                        <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="cart-thumb">
                                        <div class="flex-grow-1">
                                            <strong><?= e($item['name']) ?></strong>
                                            <div class="text-muted small"><?= e(format_money($item['price'])) ?> × <?= (int) $item['quantity'] ?></div>
                                        </div>
                                        <strong><?= e(format_money($item['line_total'])) ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <hr>
                            <div class="summary-row"><span>Subtotal</span><strong><?= e(format_money($totals['subtotal'])) ?></strong></div>
                            <div class="summary-row"><span>Delivery Charge</span><strong><?= e(format_money($totals['delivery_charge'])) ?></strong></div>
                            <div class="summary-row total"><span>Grand Total</span><strong><?= e(format_money($totals['total'])) ?></strong></div>
                            <button type="submit" class="btn btn-primary w-100 btn-lg mt-4" data-confirm="Place this Cash on Delivery order?"><i class="bi bi-check2-circle me-2"></i>Place Order</button>
                            <a href="<?= e(app_url('cart.php')) ?>" class="btn btn-outline-secondary w-100 mt-2">Back to Cart</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
