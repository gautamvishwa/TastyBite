<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Website Settings';
$active    = 'settings';
$errors    = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $siteName       = post('site_name');
    $tagline        = post('tagline');
    $contactEmail   = post('contact_email');
    $contactPhone   = post('contact_phone');
    $contactAddress = post('contact_address');
    $deliveryCharge = post('delivery_charge');
    $footerText     = post('footer_text');
    $offerEnabled   = post('offer_enabled', '0') === '1' ? '1' : '0';
    $offerBadge     = post('offer_badge');
    $offerTitle     = post('offer_title');
    $offerDescription = post('offer_description');
    $offerLink      = post('offer_link', 'menu.php');

    set_old([
        'site_name' => $siteName,
        'tagline' => $tagline,
        'contact_email' => $contactEmail,
        'contact_phone' => $contactPhone,
        'contact_address' => $contactAddress,
        'delivery_charge' => $deliveryCharge,
        'footer_text' => $footerText,
        'offer_enabled' => $offerEnabled,
        'offer_badge' => $offerBadge,
        'offer_title' => $offerTitle,
        'offer_description' => $offerDescription,
        'offer_link' => $offerLink,
    ]);

    if ($siteName === '' || strlen($siteName) > 100) {
        $errors[] = 'Please enter a valid website name.';
    }
    if (!is_valid_email($contactEmail)) {
        $errors[] = 'Please enter a valid contact email.';
    }
    if (!is_valid_phone($contactPhone)) {
        $errors[] = 'Please enter a valid contact number.';
    }
    if (!is_numeric($deliveryCharge) || (float) $deliveryCharge < 0) {
        $errors[] = 'Please enter a valid delivery charge (zero or greater).';
    }

    $hasNewImage = isset($_FILES['offer_image']) && is_array($_FILES['offer_image'])
        && ($_FILES['offer_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    $oldOfferImage = setting('offer_image', 'assets/images/banners/offer-banner.svg');
    $newImagePath = null;
    if ($hasNewImage) {
        [$uploaded, $uploadError, $newImagePath] = handle_image_upload('offer_image', 'categories', 'offer');
        if (!$uploaded) {
            $errors[] = $uploadError;
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $values = [
                'site_name' => $siteName,
                'tagline' => $tagline,
                'contact_email' => $contactEmail,
                'contact_phone' => $contactPhone,
                'contact_address' => $contactAddress,
                'delivery_charge' => number_format((float) $deliveryCharge, 2, '.', ''),
                'footer_text' => $footerText,
                'offer_enabled' => $offerEnabled,
                'offer_badge' => $offerBadge,
                'offer_title' => $offerTitle,
                'offer_description' => $offerDescription,
                'offer_link' => safe_redirect_target($offerLink, 'menu.php'),
            ];
            if ($newImagePath) {
                $values['offer_image'] = $newImagePath;
            }

            foreach ($values as $key => $value) {
                save_setting($key, (string) $value);
            }

            $pdo->commit();

            if ($newImagePath) {
                delete_image($oldOfferImage);
            }

            clear_old();
            set_flash('success', 'Website settings saved. Customer pages now use the updated information.');
            redirect('admin/settings.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Settings could not be saved right now. Please try again.';
        }
    }
}

$value = static function (string $key, string $default = '') {
    return old($key, setting($key, $default));
};

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Website Settings</h2><p>Control brand information, contact details, delivery charge and homepage offers.</p></div>
    <a href="<?= e(app_url()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-up-right me-1"></i>View Website</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong>Please fix the following:</strong>
        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(app_url('admin/settings.php')) ?>" enctype="multipart/form-data" class="admin-form" novalidate>
    <?php csrf_field(); ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="admin-card">
                <div class="admin-card-header"><h5><i class="bi bi-brush me-2"></i>Brand &amp; Contact</h5></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label for="site_name" class="form-label">Website Name</label>
                        <input type="text" name="site_name" id="site_name" class="form-control" value="<?= $value('site_name', 'TastyBite') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="tagline" class="form-label">Website Tagline</label>
                        <input type="text" name="tagline" id="tagline" class="form-control" value="<?= $value('tagline', 'Fresh Food. Fast Delivery.') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="contact_email" class="form-label">Contact Email</label>
                        <input type="email" name="contact_email" id="contact_email" class="form-control" value="<?= $value('contact_email', 'hello@tastybite.local') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="contact_phone" class="form-label">Contact Number</label>
                        <input type="tel" name="contact_phone" id="contact_phone" class="form-control" value="<?= $value('contact_phone', '+91 6352819459') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="contact_address" class="form-label">Website Contact Address</label>
                        <textarea name="contact_address" id="contact_address" rows="2" class="form-control"><?= $value('contact_address') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="delivery_charge" class="form-label">Delivery Charge (₹)</label>
                        <input type="number" name="delivery_charge" id="delivery_charge" class="form-control" min="0" step="0.01" value="<?= $value('delivery_charge', '40.00') ?>" required>
                        <div class="form-text">This amount is added to every order and shown in the cart and checkout.</div>
                    </div>
                    <div class="mb-0">
                        <label for="footer_text" class="form-label">Footer Information</label>
                        <textarea name="footer_text" id="footer_text" rows="2" class="form-control"><?= $value('footer_text', 'Fresh food, fast delivery, made with care.') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="admin-card">
                <div class="admin-card-header"><h5><i class="bi bi-tag me-2"></i>Homepage Special Offer</h5></div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label for="offer_enabled" class="form-label">Show Offer on Homepage</label>
                        <select name="offer_enabled" id="offer_enabled" class="form-select">
                            <option value="0" <?= $value('offer_enabled', '0') === '0' ? 'selected' : '' ?>>Hide offer</option>
                            <option value="1" <?= $value('offer_enabled') === '1' ? 'selected' : '' ?>>Show offer</option>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="offer_badge" class="form-label">Offer Badge</label>
                            <input type="text" name="offer_badge" id="offer_badge" class="form-control" value="<?= $value('offer_badge') ?>" placeholder="20% OFF">
                        </div>
                        <div class="col-md-6">
                            <label for="offer_link" class="form-label">Button Link</label>
                            <input type="text" name="offer_link" id="offer_link" class="form-control" value="<?= $value('offer_link', 'menu.php') ?>" placeholder="menu.php">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="offer_title" class="form-label">Offer Title</label>
                        <input type="text" name="offer_title" id="offer_title" class="form-control" value="<?= $value('offer_title') ?>" placeholder="Weekend Feast">
                    </div>
                    <div class="mb-3">
                        <label for="offer_description" class="form-label">Offer Description</label>
                        <textarea name="offer_description" id="offer_description" rows="3" class="form-control"><?= $value('offer_description') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Current Offer Image</label>
                        <div><img src="<?= e(image_url(setting('offer_image', 'assets/images/banners/offer-banner.svg'))) ?>" alt="Current offer" class="admin-preview-img d-block" style="display:block"></div>
                    </div>
                    <div class="mb-0">
                        <label for="offer_image" class="form-label">Replace Offer Image</label>
                        <input type="file" name="offer_image" id="offer_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#offerPreview">
                        <div class="form-text">Leave empty to keep the current image. Maximum 2 MB.</div>
                        <img id="offerPreview" class="admin-preview-img" alt="Offer image preview">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check2-circle me-1"></i>Save Settings</button>
        <button type="reset" class="btn btn-outline-secondary btn-lg">Reset</button>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
