<?php
$siteName   = setting('site_name', 'TastyBite');
$siteTagline= setting('tagline', 'Fresh Food. Fast Delivery.');
$pageTitle  = $pageTitle ?? 'Home';
$activeNav  = $activeNav ?? '';
$customer   = current_customer();
$cartQty    = $customer ? cart_count((int) $customer['id']) : 0;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($siteName) ?> - <?= e($siteTagline) ?>">
    <title><?= e($pageTitle) ?> | <?= e($siteName) ?></title>

    <link rel="icon" href="<?= e(asset_url('images/logo.png')) ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('css/responsive.css')) ?>" rel="stylesheet">
</head>
<body>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-light app-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(app_url()) ?>">
                <img src="<?= e(asset_url('images/logo.png')) ?>" alt="<?= e($siteName) ?> logo" class="brand-logo" width="40" height="40">
                <span class="brand-name"><?= e($siteName) ?></span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto align-items-lg-center">
                    <li class="nav-item"><a class="nav-link <?= e(is_active_nav('home', $activeNav)) ?>" href="<?= e(app_url()) ?>">Home</a></li>
                    <li class="nav-item"><a class="nav-link <?= e(is_active_nav('menu', $activeNav)) ?>" href="<?= e(app_url('menu.php')) ?>">Menu</a></li>
                    <li class="nav-item"><a class="nav-link <?= e(is_active_nav('about', $activeNav)) ?>" href="<?= e(app_url('about.php')) ?>">About Us</a></li>
                    <li class="nav-item"><a class="nav-link <?= e(is_active_nav('contact', $activeNav)) ?>" href="<?= e(app_url('contact.php')) ?>">Contact Us</a></li>
                </ul>

                <div class="nav-actions d-flex align-items-center gap-2">
                    <form class="nav-search d-none d-lg-flex" method="get" action="<?= e(app_url('menu.php')) ?>" role="search">
                        <i class="bi bi-search"></i>
                        <input type="search" name="search" class="form-control form-control-sm" placeholder="Search food..." aria-label="Search food" value="<?= e(query_param('search')) ?>">
                    </form>

                    <a class="cart-link position-relative" href="<?= e(app_url('cart.php')) ?>" aria-label="Shopping cart">
                        <i class="bi bi-cart3"></i>
                        <span class="cart-count" id="cartCount"><?= (int) $cartQty ?></span>
                    </a>

                    <?php if ($customer): ?>
                        <div class="dropdown">
                            <button class="btn btn-profile dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1"></i><span class="d-none d-sm-inline"><?= e($customer['name']) ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end app-dropdown">
                                <li><span class="dropdown-header">Hi, <?= e($customer['name']) ?></span></li>
                                <li><a class="dropdown-item" href="<?= e(app_url('profile.php')) ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                                <li><a class="dropdown-item" href="<?= e(app_url('my-orders.php')) ?>"><i class="bi bi-bag-check me-2"></i>My Orders</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= e(app_url('logout.php')) ?>" class="px-3 py-1">
                                        <?php csrf_field(); ?>
                                        <button type="submit" class="dropdown-item text-danger p-0"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= e(app_url('login.php')) ?>" class="btn btn-outline-dark btn-sm">Login</a>
                        <a href="<?= e(app_url('register.php')) ?>" class="btn btn-primary btn-sm">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="mobile-search d-lg-none">
        <form method="get" action="<?= e(app_url('menu.php')) ?>" role="search">
            <i class="bi bi-search"></i>
            <input type="search" name="search" class="form-control form-control-sm" placeholder="Search for pizza, burger, pasta..." aria-label="Search food">
        </form>
    </div>
</header>

<main class="app-main">
    <div class="container flash-container">
        <?php render_flash_messages(); ?>
    </div>
