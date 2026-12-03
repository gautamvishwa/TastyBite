<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Admin Login';
$error     = '';

if (current_admin()) {
    redirect('admin/dashboard.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $email    = post('email');
    $password = (string) ($_POST['password'] ?? '');
    set_old(['email' => $email]);

    if ($email === '' || $password === '') {
        $error = 'Please enter both admin email and password.';
    } else {
        $admin = authenticate_admin($email, $password);
        if (!$admin) {
            $error = 'Invalid admin credentials. Please try again.';
        } else {
            start_admin_session($admin);
            clear_old();
            set_flash('success', 'Welcome back, ' . $admin['name'] . '!');
            redirect('admin/dashboard.php');
        }
    }
}

$siteName = setting('site_name', 'TastyBite');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login | <?= e($siteName) ?></title>
    <link rel="icon" href="<?= e(asset_url('images/logo.png')) ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('css/admin.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('css/responsive.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="admin-login">
    <div class="admin-login-card">
        <a class="brand" href="<?= e(app_url()) ?>">
            <img src="<?= e(asset_url('images/logo.png')) ?>" alt="<?= e($siteName) ?> logo">
            <span><strong><?= e($siteName) ?></strong><small class="d-block text-muted" style="font-size:.75rem;font-weight:500">Admin Panel</small></span>
        </a>

        <h3>Administrator Login</h3>
        <p>Sign in to manage products, orders and website settings.</p>

        <?php render_flash_messages(); ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('admin/login.php')) ?>" novalidate>
            <?php csrf_field(); ?>
            <div class="mb-3">
                <label for="email" class="form-label">Admin Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" placeholder="admin@example.com" required autofocus>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Admin Password</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-right me-2"></i>Login</button>
        </form>

        <div class="text-center mt-4">
            <a href="<?= e(app_url()) ?>" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Back to Website</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset_url('js/script.js')) ?>"></script>
</body>
</html>
