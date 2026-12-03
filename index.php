<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Home';
$activeNav = 'home';

$categories = active_categories();
$products   = featured_products(8);
$offerOn    = setting('offer_enabled', '0') === '1';
$siteName   = setting('site_name', 'TastyBite');

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="section-kicker"><i class="bi bi-stars"></i> <?= e($siteName) ?> — <?= e(setting('tagline', 'Fresh Food. Fast Delivery.')) ?></span>
                <h1 class="hero-title">Delicious Food Delivered To Your Doorstep</h1>
                <p class="hero-copy">Freshly prepared meals, quality ingredients and fast delivery. Explore our menu and order your favourites in just a few clicks.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary btn-lg"><i class="bi bi-cart3 me-2"></i>Order Now</a>
                    <a href="#food-menu" class="btn btn-outline-dark btn-lg">Explore Menu</a>
                </div>
                <div class="hero-highlights d-flex flex-wrap gap-4 mt-5">
                    <span><i class="bi bi-patch-check-fill"></i> Quality ingredients</span>
                    <span><i class="bi bi-truck"></i> Fast delivery</span>
                    <span><i class="bi bi-cash-coin"></i> Cash on Delivery</span>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image-wrap">
                    <img src="<?= e(asset_url('images/banners/hero-foods.jpg')) ?>" alt="Fresh food ready for delivery" class="img-fluid hero-image">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-block" id="categories">
    <div class="container">
        <div class="section-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <span class="section-kicker">Browse by category</span>
                <h2 class="section-title">What are you craving today?</h2>
                <p class="section-subtitle mb-0">Pick a category and find your next favourite meal.</p>
            </div>
            <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline-primary btn-sm">View All Products <i class="bi bi-arrow-right ms-1"></i></a>
        </div>

        <?php if (!$categories): ?>
            <div class="empty-state mt-4">No categories are available right now. Please check back soon.</div>
        <?php else: ?>
            <div class="row g-4 mt-2">
                <?php foreach ($categories as $category): ?>
                    <div class="col-6 col-lg-4 col-xl-3">
                        <a class="category-card" href="<?= e(app_url('menu.php?category=' . (int) $category['id'])) ?>">
                            <div class="category-image-wrap">
                                <img src="<?= e(image_url($category['image'])) ?>" alt="<?= e($category['category_name']) ?>" class="img-fluid" loading="lazy">
                            </div>
                            <div class="category-body">
                                <h5><?= e($category['category_name']) ?></h5>
                                <span><?= (int) $category['product_count'] ?> products <i class="bi bi-arrow-right ms-1"></i></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section-block section-soft" id="food-menu">
    <div class="container">
        <div class="section-heading text-center">
            <span class="section-kicker">Most loved</span>
            <h2 class="section-title">Popular food near you</h2>
            <p class="section-subtitle mb-0">Hand-picked favourites, prepared fresh and delivered hot.</p>
        </div>

        <?php if (!$products): ?>
            <div class="empty-state mt-4">No featured products are configured yet. Browse the full menu to see everything available.</div>
        <?php else: ?>
            <div class="row g-4 mt-2">
                <?php foreach ($products as $product): ?>
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <?php include __DIR__ . '/includes/product-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary">See Full Menu</a>
        </div>
    </div>
</section>

<?php if ($offerOn): ?>
    <section class="section-block">
        <div class="container">
            <div class="offer-banner">
                <div class="offer-copy">
                    <span class="offer-badge"><i class="bi bi-tag-fill me-1"></i><?= e(setting('offer_badge', 'Special Offer')) ?></span>
                    <h2><?= e(setting('offer_title', 'Special Offer')) ?></h2>
                    <p><?= e(setting('offer_description', '')) ?></p>
                    <a href="<?= e(app_url(safe_redirect_target(setting('offer_link', 'menu.php'), 'menu.php'))) ?>" class="btn btn-light btn-lg mt-2">Explore Offers</a>
                </div>
                <div class="offer-image-wrap">
                    <img src="<?= e(image_url(setting('offer_image', 'assets/images/banners/offer-banner.svg'))) ?>" alt="Special food offer" class="img-fluid" loading="lazy">
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="section-block">
    <div class="container">
        <div class="section-heading text-center">
            <span class="section-kicker">Why choose us</span>
            <h2 class="section-title">Good food, made simple</h2>
            <p class="section-subtitle mb-0">Everything you want from a neighbourhood food delivery service.</p>
        </div>
        <div class="row g-4 mt-2">
            <?php
            $reasons = [
                ['bi-flower1', 'Fresh Food', 'Prepared after you order, never reheated.'],
                ['bi-shield-check', 'Quality Ingredients', 'Carefully sourced, clean and delicious.'],
                ['bi-cart-check', 'Easy Ordering', 'A simple cart and quick checkout experience.'],
                ['bi-truck', 'Fast Delivery', 'Hot food delivered to your doorstep on time.'],
            ];
            foreach ($reasons as $reason):
            ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="feature-box h-100 text-center">
                        <span class="feature-icon"><i class="bi <?= e($reason[0]) ?>"></i></span>
                        <h5><?= e($reason[1]) ?></h5>
                        <p class="text-muted mb-0"><?= e($reason[2]) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-block section-soft">
    <div class="container">
        <div class="section-heading text-center">
            <span class="section-kicker">Customer reviews</span>
            <h2 class="section-title">What our customers say</h2>
        </div>
        <div class="row g-4 mt-2">
            <?php
            $reviews = [
                ['Aarav S.', 5, 'The pizza arrived hot and fresh. Ordering was quick and delivery was faster than expected.'],
                ['Priya M.', 5, 'Great quality ingredients and generous portions. The burger is now our family favourite.'],
                ['Rohan K.', 4, 'Easy checkout with cash on delivery. The pasta was delicious and nicely packed.'],
            ];
            foreach ($reviews as $review):
            ?>
                <div class="col-md-4">
                    <div class="review-card h-100">
                        <div class="stars" data-rating="<?= (int) $review[1] ?>"></div>
                        <p class="review-text">“<?= e($review[2]) ?>”</p>
                        <div class="review-author"><span class="avatar-circle"><?= e(strtoupper(substr($review[0], 0, 1))) ?></span><strong><?= e($review[0]) ?></strong></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
