<?php
$siteName    = setting('site_name', 'TastyBite');
$siteTagline = setting('tagline', 'Fresh Food. Fast Delivery.');
$email       = setting('contact_email', 'hello@tastybite.local');
$phone       = setting('contact_phone', '+91 63528 19459');
$address     = setting('contact_address', '');
$footerText  = setting('footer_text', 'Fresh food, fast delivery, made with care.');
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <a class="footer-brand d-flex align-items-center gap-2" href="<?= e(app_url()) ?>">
                    <img src="<?= e(asset_url('images/logo.png')) ?>" alt="<?= e($siteName) ?> logo" width="42" height="42">
                    <span><?= e($siteName) ?></span>
                </a>
                <p class="footer-tagline mt-3"><?= e($siteTagline) ?></p>
                <p class="footer-text"><?= e($footerText) ?></p>
                <div class="social-links d-flex gap-2">
                    <a href="https://www.facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="https://www.instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://www.twitter.com" target="_blank" rel="noopener noreferrer" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                    <a href="https://www.youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="footer-heading">Quick Links</h6>
                <ul class="footer-links list-unstyled mb-0">
                    <li><a href="<?= e(app_url()) ?>">Home</a></li>
                    <li><a href="<?= e(app_url('menu.php')) ?>">Food Menu</a></li>
                    <li><a href="<?= e(app_url('about.php')) ?>">About Us</a></li>
                    <li><a href="<?= e(app_url('contact.php')) ?>">Contact Us</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="footer-heading">My Account</h6>
                <ul class="footer-links list-unstyled mb-0">
                    <li><a href="<?= e(app_url('profile.php')) ?>">My Profile</a></li>
                    <li><a href="<?= e(app_url('my-orders.php')) ?>">My Orders</a></li>
                    <li><a href="<?= e(app_url('cart.php')) ?>">Shopping Cart</a></li>
                    <li><a href="<?= e(app_url('admin/login.php')) ?>">Admin Login</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="footer-heading">Get In Touch</h6>
                <ul class="footer-contact list-unstyled mb-0">
                    <?php if ($address !== ''): ?>
                        <li><i class="bi bi-geo-alt me-2"></i><?= e($address) ?></li>
                    <?php endif; ?>
                    <li><i class="bi bi-envelope me-2"></i><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
                    <li><i class="bi bi-telephone me-2"></i><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom d-flex flex-column flex-sm-row justify-content-between align-items-center">
            <p class="mb-0">&copy; <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</p>
            <p class="mb-0">Made with care for food lovers.</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset_url('js/script.js')) ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/script.js') ?>"></script>
</body>
</html>
