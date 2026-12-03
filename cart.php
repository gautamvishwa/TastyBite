<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Shopping Cart';
$activeNav = '';
$customer  = current_customer();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$customer) {
        set_flash('error', 'Please log in to manage your cart.');
        redirect('login.php?redirect=' . urlencode('cart.php'));
    }

    require_csrf();

    $userId     = (int) $customer['id'];
    $action     = post('action');
    $productId  = safe_int(post('product_id'), 0);

    if ($action === 'add') {
        $product = db_one(
            'SELECT p.id, p.status, c.status AS category_status
             FROM products p INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? LIMIT 1',
            [$productId]
        );

        $quantity = safe_int(post('quantity'), 1, 10);
        if ($quantity < 1) {
            $quantity = 1;
        }

        if (!$product || $product['status'] !== 'available' || $product['category_status'] !== 'active') {
            set_flash('error', 'This product is currently unavailable.');
        } else {
            db_exec(
                'INSERT INTO cart (user_id, product_id, quantity, created_at)
                 VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                 ON DUPLICATE KEY UPDATE quantity = LEAST(cart.quantity + ?, 10)',
                [$userId, $productId, $quantity, $quantity]
            );
            set_flash('success', 'Product added to your cart.');
        }
    } elseif ($action === 'clear') {
        db_exec('DELETE FROM cart WHERE user_id = ?', [$userId]);
        set_flash('success', 'Your cart has been cleared.');
    } elseif ($productId > 0) {
        $requested = safe_int(post('quantity'), 0, 10);

        if ($action === 'remove') {
            db_exec('DELETE FROM cart WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
            set_flash('success', 'Product removed from your cart.');
        } elseif (in_array($action, ['update', 'inc', 'dec'], true)) {
            $newQty = $requested;
            if ($action === 'inc') {
                $newQty = min(10, $requested + 1);
            } elseif ($action === 'dec') {
                $newQty = $requested - 1;
            }

            if ($newQty <= 0) {
                db_exec('DELETE FROM cart WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
                set_flash('success', 'Product removed from your cart.');
            } else {
                db_exec('UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?', [
                    min(10, $newQty),
                    $userId,
                    $productId,
                ]);
                set_flash('success', 'Cart quantity updated.');
            }
        } else {
            set_flash('error', 'Invalid cart action.');
        }
    } else {
        set_flash('error', 'Invalid cart request.');
    }

    redirect('cart.php');
}

$items  = $customer ? cart_items((int) $customer['id']) : [];
$totals = $customer ? cart_totals((int) $customer['id']) : [
    'items' => 0, 'subtotal' => 0, 'delivery_charge' => (float) setting('delivery_charge', DEFAULT_DELIVERY_CHARGE),
    'total' => 0, 'all_available' => true,
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">Shopping Cart</li></ol></nav>
        <h1 class="page-title">Your Shopping Cart</h1>
        <p class="page-subtitle">Review your items before placing a Cash on Delivery order.</p>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <?php if (!$customer): ?>
            <div class="empty-state">
                <i class="bi bi-cart"></i>
                <h4>Please log in to view your cart</h4>
                <p>Your cart is saved to your account, so you can continue shopping from any device.</p>
                <div class="d-flex justify-content-center gap-2 mt-3">
                    <a href="<?= e(app_url('login.php?redirect=cart.php')) ?>" class="btn btn-primary">Login</a>
                    <a href="<?= e(app_url('register.php')) ?>" class="btn btn-outline-primary">Register</a>
                </div>
            </div>
        <?php elseif (!$items): ?>
            <div class="empty-state">
                <i class="bi bi-cart-x"></i>
                <h4>Your cart is empty</h4>
                <p>Browse our menu and add something delicious.</p>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary mt-2">Explore Menu</a>
            </div>
        <?php else: ?>
            <?php if (!$totals['all_available']): ?>
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Some items in your cart are currently unavailable. Remove them before checkout.</div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="cart-table-wrap">
                        <table class="table cart-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Price</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="cart-product d-flex align-items-center gap-3">
                                                <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="cart-thumb">
                                                <div>
                                                    <strong><?= e($item['name']) ?></strong>
                                                    <div class="text-muted small"><?= e($item['category_name'] ?: 'Food') ?></div>
                                                    <?php if (!$item['available']): ?><span class="badge bg-danger mt-1">Unavailable</span><?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center"><?= e(format_money($item['price'])) ?></td>
                                        <td class="text-center">
                                            <form method="post" action="<?= e(app_url('cart.php')) ?>" class="d-inline-flex">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                                <div class="quantity-control" data-quantity>
                                                    <button type="submit" name="action" value="dec" class="qty-btn" aria-label="Decrease quantity"><i class="bi bi-dash"></i></button>
                                                    <input type="number" name="quantity" min="1" max="10" value="<?= (int) $item['quantity'] ?>" class="qty-input" data-qty-input>
                                                    <button type="submit" name="action" value="inc" class="qty-btn" aria-label="Increase quantity"><i class="bi bi-plus"></i></button>
                                                </div>
                                                <button type="submit" name="action" value="update" class="btn btn-link btn-sm text-primary ms-1" title="Update quantity"><i class="bi bi-arrow-clockwise"></i></button>
                                            </form>
                                        </td>
                                        <td class="text-end"><strong><?= e(format_money($item['line_total'])) ?></strong></td>
                                        <td class="text-end">
                                            <form method="post" action="<?= e(app_url('cart.php')) ?>" data-confirm="Remove this item from your cart?">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove item" aria-label="Remove item"><i class="bi bi-trash3"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Continue Shopping</a>
                        <form method="post" action="<?= e(app_url('cart.php')) ?>" data-confirm="Clear all items from your cart?">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Clear Cart</button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card summary-card app-form-card">
                        <div class="card-body">
                            <h5 class="mb-4"><i class="bi bi-receipt me-2"></i>Order Summary</h5>
                            <div class="summary-row"><span>Items (<?= (int) $totals['items'] ?>)</span><strong><?= e(format_money($totals['subtotal'])) ?></strong></div>
                            <div class="summary-row"><span>Delivery Charge</span><strong><?= e(format_money($totals['delivery_charge'])) ?></strong></div>
                            <hr>
                            <div class="summary-row total"><span>Grand Total</span><strong><?= e(format_money($totals['total'])) ?></strong></div>
                            <?php if ($totals['all_available']): ?>
                                <a href="<?= e(app_url('checkout.php')) ?>" class="btn btn-primary w-100 btn-lg mt-4">Proceed to Checkout</a>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary w-100 btn-lg mt-4" disabled>Checkout Unavailable</button>
                            <?php endif; ?>
                            <div class="cod-note mt-3"><i class="bi bi-cash-coin me-1"></i> Cash on Delivery available</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
