<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Edit Category';
$active    = 'categories';
$errors    = [];

$id       = safe_int(query_param('id'), 0);
$category = $id > 0 ? db_one('SELECT * FROM categories WHERE id = ? LIMIT 1', [$id]) : null;

if (!$category) {
    http_response_code(404);
}

if ($category && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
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
    if (!$errors && db_one('SELECT id FROM categories WHERE category_name = ? AND id <> ? LIMIT 1', [$name, $id])) {
        $errors[] = 'Another category with this name already exists.';
    }

    $hasNewImage = isset($_FILES['image']) && is_array($_FILES['image'])
        && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    $newImagePath = null;
    if ($hasNewImage) {
        [$uploaded, $uploadError, $newImagePath] = handle_image_upload('image', 'categories', 'category');
        if (!$uploaded) {
            $errors[] = $uploadError;
        }
    }

    if (!$errors) {
        if ($newImagePath) {
            db_exec('UPDATE categories SET category_name = ?, image = ?, status = ? WHERE id = ?', [
                $name,
                $newImagePath,
                $status,
                $id,
            ]);
            delete_image($category['image']);
        } else {
            db_exec('UPDATE categories SET category_name = ?, status = ? WHERE id = ?', [$name, $status, $id]);
        }

        clear_old();
        set_flash('success', 'Category updated successfully.');
        redirect('admin/categories.php');
    }
}

require_once __DIR__ . '/includes/header.php';

if (!$category): ?>
    <div class="admin-empty"><i class="bi bi-exclamation-triangle"></i>Category not found. <a href="<?= e(app_url('admin/categories.php')) ?>">Back to categories</a></div>
<?php else:
    $nameValue   = old('category_name', $category['category_name']);
    $statusValue = old('status', $category['status']);
    ?>
    <div class="admin-page-head">
        <div><h2>Edit Category</h2><p>Update category information and image.</p></div>
        <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Categories</a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="admin-card">
                <div class="admin-card-header"><h5><?= e($category['category_name']) ?></h5></div>
                <div class="admin-card-body">
                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <strong>Please fix the following:</strong>
                            <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(app_url('admin/edit-category.php?id=' . $id)) ?>" enctype="multipart/form-data" class="admin-form" novalidate>
                        <?php csrf_field(); ?>
                        <div class="mb-3">
                            <label for="category_name" class="form-label">Category Name <span class="text-danger">*</span></label>
                            <input type="text" name="category_name" id="category_name" class="form-control" value="<?= e($nameValue) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Image</label>
                            <div><img src="<?= e(image_url($category['image'])) ?>" alt="<?= e($category['category_name']) ?>" class="admin-preview-img d-block" style="display:block"></div>
                        </div>
                        <div class="mb-3">
                            <label for="image" class="form-label">Replace Image</label>
                            <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#categoryPreview">
                            <div class="form-text">Leave empty to keep the current image. Maximum 2 MB.</div>
                            <img id="categoryPreview" class="admin-preview-img" alt="Image preview">
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="active" <?= $statusValue === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $statusValue === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
                            <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
