<?php
/** Reusable product card. Expects $product with keys: id, name, description, price, image, status, is_featured, category_name. */
$productId    = (int) ($product['id'] ?? 0);
$productName  = (string) ($product['name'] ?? '');
$productPrice = (float) ($product['price'] ?? 0);
$productImage = image_url($product['image'] ?? '');
$available    = (($product['status'] ?? 'available') === 'available');
$featured     = (int) ($product['is_featured'] ?? 0) === 1;
$description  = (string) ($product['description'] ?? '');
if (function_exists('mb_strlen') && mb_strlen($description) > 88) {
    $description = mb_substr($description, 0, 85) . '...';
}
?>
<div class="card product-card h-100">
    <div class="product-image-wrap">
        <img src="<?= e($productImage) ?>" class="card-img-top product-image" alt="<?= e($productName) ?>" loading="lazy">
        <?php if ($featured): ?>
            <span class="product-flag"><i class="bi bi-stars"></i> Popular</span>
        <?php endif; ?>
    </div>
    <div class="card-body d-flex flex-column">
        <?php if (!empty($product['category_name'])): ?>
            <span class="category-pill"><?= e($product['category_name']) ?></span>
        <?php endif; ?>
        <h5 class="card-title mt-2"><?= e($productName) ?></h5>
        <p class="card-text text-muted small flex-grow-1"><?= e($description) ?></p>
        <div class="product-meta">
            <span class="product-price"><?= e(format_money($productPrice)) ?></span>
            <?= status_badge($available ? 'Available' : 'Unavailable') ?>
        </div>
        <div class="d-grid gap-2 mt-3">
            <form method="post" action="<?= e(app_url('add-to-cart.php')) ?>" data-add-to-cart>
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $productId ?>">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="redirect" value="<?= e(current_request_path()) ?>">
                <button type="submit" class="btn btn-primary btn-sm w-100" <?= $available ? '' : 'disabled' ?>>
                    <i class="bi bi-cart-plus me-1"></i><?= $available ? 'Add to Cart' : 'Not Available' ?>
                </button>
            </form>
            <a href="<?= e(app_url('food-details.php?id=' . $productId)) ?>" class="btn btn-outline-secondary btn-sm w-100">
                View Details
            </a>
        </div>
    </div>
</div>
