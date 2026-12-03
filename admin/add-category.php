<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Add Category';
$active    = 'categories';
$errors    = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $name   = post('category_name');
    $status = post('status', 'active');
    set_old(['category_name' => $name, 'status' => $status]);

    if ($name === '' || strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Please enter a valid category name.';
    }
    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Please choose a valid status.';
    }
    if (!$errors && db_one('SELECT id FROM categories WHERE category_name = ? LIMIT 1', [$name])) {
        $errors[] = 'A category with this name already exists.';
    }

    [$uploaded, $uploadError, $imagePath] = handle_image_upload('image', 'categories', 'category');
    if (!$uploaded) {
        $errors[] = $uploadError;
    }

    if (!$errors) {
        db_exec(
            'INSERT INTO categories (category_name, image, status, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)',
            [$name, $imagePath, $status]
        );
        clear_old();
        set_flash('success', 'Category added successfully.');
        redirect('admin/categories.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Add Category</h2><p>Create a new group for your food products.</p></div>
    <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Categories</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="admin-card">
            <div class="admin-card-header"><h5>Category Details</h5></div>
            <div class="admin-card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <strong>Please fix the following:</strong>
                        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(app_url('admin/add-category.php')) ?>" enctype="multipart/form-data" class="admin-form" novalidate>
                    <?php csrf_field(); ?>
                    <div class="mb-3">
                        <label for="category_name" class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="category_name" id="category_name" class="form-control" value="<?= old('category_name') ?>" placeholder="e.g. Pizza" required>
                    </div>
                    <div class="mb-3">
                        <label for="image" class="form-label">Category Image <span class="text-danger">*</span></label>
                        <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#categoryPreview" required>
                        <div class="form-text">JPG, PNG, WEBP or GIF. Maximum 2 MB.</div>
                        <img id="categoryPreview" class="admin-preview-img" alt="Image preview">
                    </div>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="active" <?= old('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= old('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Category</button>
                        <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
