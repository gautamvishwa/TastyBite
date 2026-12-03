<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'About Us';
$activeNav = 'about';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">About Us</li></ol></nav>
        <h1 class="page-title">About <?= e(setting('site_name', 'TastyBite')) ?></h1>
        <p class="page-subtitle"><?= e(setting('tagline', 'Fresh Food. Fast Delivery.')) ?></p>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="section-kicker">Who we are</span>
                <h2 class="section-title">Good food should be simple, fresh and close to home.</h2>
                <p class="about-copy">
                    <?= e(setting('site_name', 'TastyBite')) ?> is an online food ordering and delivery website built around one idea:
                    make it easy for people to enjoy freshly prepared meals without unnecessary complexity.
                    From browsing the menu to placing a Cash on Delivery order, every step is designed to be clear and quick.
                </p>
                <p class="about-copy">
                    We work with a focused menu of pizzas, burgers, sandwiches, pasta, Chinese dishes, desserts and beverages,
                    so every item can be prepared with care and delivered while it is still hot.
                </p>
            </div>
            <div class="col-lg-6">
                <div class="about-image-wrap">
                    <img src="<?= e(asset_url('images/banners/hero-banner.svg')) ?>" alt="Freshly prepared food at TastyBite" class="img-fluid">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-block section-soft">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card app-form-card h-100">
                    <div class="card-body">
                        <span class="feature-icon"><i class="bi bi-book"></i></span>
                        <h4 class="mt-3">Our Story</h4>
                        <p class="text-muted mb-0">TastyBite began as a small local kitchen with a simple promise: honest food, fair prices and dependable delivery. As demand grew, we brought the entire experience online so customers could order from anywhere with just a few clicks.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card app-form-card h-100">
                    <div class="card-body">
                        <span class="feature-icon"><i class="bi bi-bullseye"></i></span>
                        <h4 class="mt-3">Our Mission</h4>
                        <p class="text-muted mb-0">Our mission is to make everyday food ordering reliable and enjoyable. We focus on consistent quality, transparent pricing, safe packaging and a smooth Cash on Delivery experience for every customer.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="section-heading text-center">
            <span class="section-kicker">Our standards</span>
            <h2 class="section-title">Why choose <?= e(setting('site_name', 'TastyBite')) ?>?</h2>
        </div>
        <div class="row g-4 mt-2">
            <?php
            $points = [
                ['bi-flower1', 'Fresh Preparation', 'Meals are prepared after your order, not kept ready for hours.'],
                ['bi-shield-check', 'Quality Ingredients', 'We choose ingredients carefully and maintain clean preparation practices.'],
                ['bi-currency-exchange', 'Clear Pricing', 'Prices and delivery charges are shown before you confirm your order.'],
                ['bi-truck', 'Fast Delivery', 'Our delivery process is built to get hot food to you quickly.'],
            ];
            foreach ($points as $point):
            ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="feature-box h-100 text-center">
                        <span class="feature-icon"><i class="bi <?= e($point[0]) ?>"></i></span>
                        <h5><?= e($point[1]) ?></h5>
                        <p class="text-muted mb-0"><?= e($point[2]) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-block section-soft">
    <div class="container">
        <div class="section-heading text-center">
            <span class="section-kicker">Food quality</span>
            <h2 class="section-title">Made with care, packed with care</h2>
            <p class="section-subtitle mb-0">Quality is not a feature we add at the end. It is part of how we work every day.</p>
        </div>
        <div class="quality-list row g-4 mt-2 justify-content-center">
            <div class="col-md-4"><div class="quality-item"><i class="bi bi-check2-circle"></i><div><strong>Fresh ingredients</strong><p class="text-muted mb-0">Selected daily for taste and freshness.</p></div></div></div>
            <div class="col-md-4"><div class="quality-item"><i class="bi bi-check2-circle"></i><div><strong>Hygienic preparation</strong><p class="text-muted mb-0">Clean processes at every preparation step.</p></div></div></div>
            <div class="col-md-4"><div class="quality-item"><i class="bi bi-check2-circle"></i><div><strong>Secure packaging</strong><p class="text-muted mb-0">Packed to keep food warm and protected.</p></div></div></div>
        </div>
        <div class="text-center mt-4"><a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary">Explore the Menu</a></div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
