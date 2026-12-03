<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Register';
$activeNav = '';
$errors    = [];

if (current_customer()) {
    redirect('profile.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $name     = post('name');
    $email    = post('email');
    $phone    = post('phone');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    set_old(['name' => $name, 'email' => $email, 'phone' => $phone]);

    if ($name === '' || strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Please enter your full name (2 to 100 characters).';
    }
    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!is_valid_phone($phone)) {
        $errors[] = 'Please enter a valid mobile number.';
    }
    if (!is_strong_password($password)) {
        $errors[] = 'Password must be at least 8 characters and include uppercase, lowercase and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and confirm password do not match.';
    }

    if (!$errors) {
        $existing = db_one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
        if ($existing) {
            $errors[] = 'This email address is already registered. Please log in or use another email.';
        }
    }

    if (!$errors) {
        try {
            db_exec(
                'INSERT INTO users (name, email, phone, password, role, address, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
                [$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), 'customer', '']
            );
            clear_old();
            set_flash('success', 'Registration successful. Please log in to continue.');
            redirect('login.php');
        } catch (Throwable $exception) {
            $errors[] = 'We could not create your account right now. Please try again.';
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
                        <span class="auth-icon"><i class="bi bi-person-plus"></i></span>
                        <h1>Create your account</h1>
                        <p class="text-muted mb-0">Join <?= e(setting('site_name', 'TastyBite')) ?> and order in minutes.</p>
                    </div>
                    <div class="card-body p-4 p-lg-4">
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <strong>Please fix the following:</strong>
                                <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= e(app_url('register.php')) ?>" novalidate>
                            <?php csrf_field(); ?>
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?= old('name') ?>" placeholder="Your full name" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" placeholder="you@example.com" required>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Mobile Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="6352819459" required>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="At least 8 characters" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>
                                </div>
                            </div>
                            <div class="form-text mb-3">Use uppercase, lowercase and a number for a stronger password.</div>
                            <button type="submit" class="btn btn-primary w-100 btn-lg">Create Account</button>
                        </form>

                        <p class="text-center text-muted mt-4 mb-0">Already have an account? <a href="<?= e(app_url('login.php')) ?>">Log in</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
