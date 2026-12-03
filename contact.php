<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Contact Us';
$activeNav = 'contact';
$errors    = [];
$customer  = current_customer();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $name    = post('name');
    $email   = post('email');
    $subject = post('subject');
    $message = post('message');

    set_old(['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message]);

    if ($name === '' || strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Please enter your name.';
    }
    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($subject === '' || strlen($subject) < 3 || strlen($subject) > 200) {
        $errors[] = 'Please enter a subject (3 to 200 characters).';
    }
    if (strlen($message) < 10) {
        $errors[] = 'Please write a message of at least 10 characters.';
    }

    if (!$errors) {
        try {
            db_exec(
                'INSERT INTO contact_messages (name, email, subject, message, status, created_at)
                 VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)',
                [$name, $email, $subject, $message, 'unread']
            );
            clear_old();
            set_flash('success', 'Thank you! Your message has been sent. We will get back to you soon.');
            redirect('contact.php');
        } catch (Throwable $exception) {
            $errors[] = 'Your message could not be sent right now. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">Contact Us</li></ol></nav>
        <h1 class="page-title">Contact Us</h1>
        <p class="page-subtitle">Have a question or feedback? Send us a message and we will reply shortly.</p>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card app-form-card">
                    <div class="card-header bg-transparent border-0 pt-4 px-4"><h5 class="mb-0"><i class="bi bi-envelope-paper me-2"></i>Send a Message</h5></div>
                    <div class="card-body px-4 pb-4">
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <strong>Please fix the following:</strong>
                                <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= e(app_url('contact.php')) ?>" novalidate>
                            <?php csrf_field(); ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Your Name</label>
                                    <input type="text" id="name" name="name" class="form-control" value="<?= old('name', $customer['name'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?= old('email', $customer['email'] ?? '') ?>" required>
                                </div>
                                <div class="col-12">
                                    <label for="subject" class="form-label">Subject</label>
                                    <input type="text" id="subject" name="subject" class="form-control" value="<?= old('subject') ?>" placeholder="How can we help?" required>
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label">Message</label>
                                    <textarea id="message" name="message" class="form-control" rows="6" placeholder="Write your message here..." required><?= old('message') ?></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-4"><i class="bi bi-send me-1"></i>Send Message</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card app-form-card mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 px-4"><h5 class="mb-0">Contact Information</h5></div>
                    <div class="card-body px-4 pb-4">
                        <div class="contact-info-item"><i class="bi bi-envelope"></i><div><strong>Email</strong><p class="text-muted mb-0"><a href="mailto:<?= e(setting('contact_email', 'hello@tastybite.local')) ?>"><?= e(setting('contact_email', 'hello@tastybite.local')) ?></a></p></div></div>
                        <div class="contact-info-item"><i class="bi bi-telephone"></i><div><strong>Phone</strong><p class="text-muted mb-0"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('contact_phone', '+91 63528 19459'))) ?>"><?= e(setting('contact_phone', '+91 63528 19459')) ?></a></p></div></div>
                        <?php if (setting('contact_address', '') !== ''): ?>
                            <div class="contact-info-item"><i class="bi bi-geo-alt"></i><div><strong>Address</strong><p class="text-muted mb-0"><?= e(setting('contact_address')) ?></p></div></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card app-form-card">
                    <div class="card-body">
                        <h5 class="mb-3">Ordering Support</h5>
                        <p class="text-muted mb-2">For questions about an existing order, include your order number in the message so we can help faster.</p>
                        <p class="text-muted small mb-0"><i class="bi bi-cash-coin me-1"></i>We currently accept Cash on Delivery only.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
