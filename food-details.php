<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Food Details';
$activeNav = 'menu';

$id       = safe_int(query_param('id'), 0);
$product  = $id > 0 ? find_product($id) : null;
$available = $product && $product['status'] === 'available' && $product['category_status'] === 'active';

if (!$product) {
    http_response_code(404);
}

require_once __DIR__ . '/includes/header.php';

if (!$product): ?>
    <section class="section-block">
        <div class="container">
            <div class="empty-state">
                <i class="bi bi-exclamation-triangle"></i>
                <h4>Product not found</h4>
                <p>The food item you are looking for is unavailable or has been removed.</p>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary btn-sm">Back to Menu</a>
            </div>
        </div>
    </section>
<?php else:
    $related = db_all(
        'SELECT p.*, c.category_name FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.category_id = ? AND p.id <> ? AND p.status = ? AND c.status = ?
         ORDER BY p.id DESC LIMIT 4',
        [(int) $product['category_id'], (int) $product['id'], 'available', 'active']
    );
    ?>
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= e(app_url('menu.php')) ?>">Menu</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="section-block">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-6">
                    <div class="detail-image-card">
                        <img src="<?= e(image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>" class="img-fluid w-100">
                        <?php if ((int) $product['is_featured'] === 1): ?>
                            <span class="product-flag"><i class="bi bi-stars"></i> Popular</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-6">
                    <span class="category-pill"><?= e($product['category_name']) ?></span>
                    <h1 class="detail-title mt-3"><?= e($product['name']) ?></h1>
                    <?= status_badge($available ? 'Available' : 'Unavailable') ?>
                    <p class="detail-description mt-3"><?= e($product['description']) ?></p>

                    <div class="detail-price-box">
                        <span>Price</span>
                        <strong><?= e(format_money($product['price'])) ?></strong>
                    </div>

                    <?php if (!$available): ?>
                        <div class="alert alert-warning mt-4"><i class="bi bi-exclamation-circle me-2"></i>This item is currently unavailable. Please choose another product.</div>
                        <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline-primary mt-2">Browse Menu</a>
                    <?php else: ?>
                        <form method="post" action="<?= e(app_url('add-to-cart.php')) ?>" class="detail-cart-form mt-4" data-add-to-cart>
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="redirect" value="<?= e(current_request_path()) ?>">
                            <label class="form-label small text-muted" for="quantity">Quantity</label>
                            <div class="quantity-control" data-quantity>
                                <button type="button" class="qty-btn" data-action="dec" aria-label="Decrease quantity"><i class="bi bi-dash"></i></button>
                                <input type="number" id="quantity" name="quantity" class="qty-input" value="1" min="1" max="10" data-qty-input>
                                <button type="button" class="qty-btn" data-action="inc" aria-label="Increase quantity"><i class="bi bi-plus"></i></button>
                            </div>
                            <div class="d-flex flex-wrap gap-3 mt-4">
                                <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-cart-plus me-2"></i>Add to Cart</button>
                                <a href="<?= e(app_url('cart.php')) ?>" class="btn btn-outline-dark btn-lg">Go to Cart</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($related): ?>
                <div class="mt-5 pt-4">
                    <div class="section-heading">
                        <span class="section-kicker">More from this category</span>
                        <h2 class="section-title">You may also like</h2>
                    </div>
                    <div class="row g-4 mt-2">
                        <?php foreach ($related as $relatedProduct): ?>
                            <div class="col-sm-6 col-lg-4 col-xl-3">
                                <?php include __DIR__ . '/includes/product-card.php'; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
