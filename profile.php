<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_customer();

$pageTitle = 'My Profile';
$activeNav = '';
$errors    = [];
$success   = '';
$customer  = current_customer();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $action = post('action', 'details');
    $userRow = db_one('SELECT * FROM users WHERE id = ? LIMIT 1', [(int) $customer['id']]);

    if (!$userRow) {
        $errors[] = 'Your account could not be found. Please log in again.';
    } elseif ($action === 'password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, $userRow['password'])) {
            $errors[] = 'Your current password is incorrect.';
        }
        if (!is_strong_password($newPassword)) {
            $errors[] = 'New password must be at least 8 characters and include uppercase, lowercase and a number.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New password and confirm password do not match.';
        }

        if (!$errors) {
            db_exec('UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [
                password_hash($newPassword, PASSWORD_DEFAULT),
                (int) $customer['id'],
            ]);
            set_flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    } else {
        $name    = post('name');
        $email   = post('email');
        $phone   = post('phone');
        $address = post('address');

        set_old(['name' => $name, 'email' => $email, 'phone' => $phone, 'address' => $address]);

        if ($name === '' || strlen($name) < 2 || strlen($name) > 100) {
            $errors[] = 'Please enter a valid full name.';
        }
        if (!is_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!is_valid_phone($phone)) {
            $errors[] = 'Please enter a valid mobile number.';
        }

        $emailOwner = db_one('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1', [$email, (int) $customer['id']]);
        if ($emailOwner) {
            $errors[] = 'This email address is already used by another account.';
        }

        if (!$errors) {
            db_exec(
                'UPDATE users SET name = ?, email = ?, phone = ?, address = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
                [$name, $email, $phone, $address, (int) $customer['id']]
            );
            clear_old();
            set_flash('success', 'Profile updated successfully.');
            redirect('profile.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">My Profile</li></ol></nav>
        <h1 class="page-title">My Profile</h1>
        <p class="page-subtitle">Manage your personal details and delivery information.</p>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <strong>Please fix the following:</strong>
                <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <?php if ($success !== ''): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card profile-summary app-form-card text-center">
                    <div class="profile-avatar"><i class="bi bi-person-circle"></i></div>
                    <h4 class="mt-3 mb-1"><?= e($customer['name']) ?></h4>
                    <p class="text-muted small mb-2"><?= e($customer['email']) ?></p>
                    <span class="badge bg-primary-subtle text-primary-emphasis">Customer</span>
                    <hr>
                    <p class="text-muted small mb-1"><i class="bi bi-telephone me-2"></i><?= e($customer['phone'] ?: 'Not provided') ?></p>
                    <p class="text-muted small mb-1"><i class="bi bi-geo-alt me-2"></i><?= e($customer['address'] ?: 'No address saved') ?></p>
                    <p class="text-muted small mb-0 mt-3">Member since <?= e(date_label($customer['created_at'])) ?></p>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card app-form-card mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4">
                        <h5 class="mb-0"><i class="bi bi-person-lines-fill me-2"></i>Personal Details</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form method="post" action="<?= e(app_url('profile.php')) ?>" novalidate>
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="details">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?= old('name', $customer['name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= old('email', $customer['email']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Mobile Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="<?= old('phone', $customer['phone']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="address" class="form-label">Delivery Address</label>
                                    <textarea class="form-control" id="address" name="address" rows="2" placeholder="House no., street, area"><?= old('address', $customer['address'] ?: '') ?></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-4"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
                        </form>
                    </div>
                </div>

                <div class="card app-form-card">
                    <div class="card-header bg-transparent border-0 pt-4 px-4">
                        <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Change Password</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form method="post" action="<?= e(app_url('profile.php')) ?>" novalidate>
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="password">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-primary mt-4">Update Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
