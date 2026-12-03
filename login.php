<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Login';
$activeNav = '';
$error     = '';

if (current_customer()) {
    redirect('profile.php');
}

$redirectTarget = safe_redirect_target(query_param('redirect'), 'index.php');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $email      = post('email');
    $password   = (string) ($_POST['password'] ?? '');
    $redirectTarget = safe_redirect_target(post('redirect'), 'index.php');
    set_old(['email' => $email, 'redirect' => $redirectTarget]);

    if ($email === '' || $password === '') {
        $error = 'Please enter both email address and password.';
    } else {
        $user = authenticate_customer($email, $password);
        if (!$user) {
            $error = 'Invalid email or password. Please try again.';
        } else {
            start_customer_session($user);
            clear_old();
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect($redirectTarget);
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="card auth-card">
                    <div class="auth-card-header text-center">
                        <span class="auth-icon"><i class="bi bi-box-arrow-in-right"></i></span>
                        <h1>Welcome back</h1>
                        <p class="text-muted mb-0">Log in to order your favourites and track your orders.</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
                        <?php endif; ?>

                        <form method="post" action="<?= e(app_url('login.php')) ?>" novalidate>
                            <?php csrf_field(); ?>
                            <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" placeholder="you@example.com" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 btn-lg">Login</button>
                        </form>

                        <p class="text-center text-muted mt-4 mb-0">New here? <a href="<?= e(app_url('register.php')) ?>">Create an account</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
