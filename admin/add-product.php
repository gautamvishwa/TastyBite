<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Add Product';
$active    = 'products';
$errors    = [];
$categories = db_all('SELECT id, category_name FROM categories ORDER BY category_name ASC');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $name        = post('name');
    $categoryId  = safe_int(post('category_id'), 0);
    $description = post('description');
    $priceRaw    = post('price');
    $featured    = post('is_featured', '0') === '1' ? '1' : '0';
    $status      = post('status', 'available');

    set_old([
        'name' => $name,
        'category_id' => $categoryId,
        'description' => $description,
        'price' => $priceRaw,
        'is_featured' => $featured,
        'status' => $status,
    ]);

    if ($name === '' || strlen($name) < 2 || strlen($name) > 150) {
        $errors[] = 'Please enter a valid product name.';
    }
    if ($categoryId <= 0 || !db_one('SELECT id FROM categories WHERE id = ? LIMIT 1', [$categoryId])) {
        $errors[] = 'Please choose a valid category.';
    }
    if (strlen($description) < 10) {
        $errors[] = 'Please enter a description of at least 10 characters.';
    }
    if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
        $errors[] = 'Please enter a valid price.';
    }
    if (!in_array($status, ['available', 'unavailable'], true)) {
        $errors[] = 'Please choose a valid availability status.';
    }

    [$uploaded, $uploadError, $imagePath] = handle_image_upload('image', 'products', 'product');
    if (!$uploaded) {
        $errors[] = $uploadError;
    }

    if (!$errors) {
        db_exec(
            'INSERT INTO products (category_id, name, description, price, image, is_featured, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
            [
                $categoryId,
                $name,
                $description,
                number_format((float) $priceRaw, 2, '.', ''),
                $imagePath,
                $featured,
                $status,
            ]
        );
        clear_old();
        set_flash('success', 'Product added successfully. It now appears on the customer website.');
        redirect('admin/products.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Add Product</h2><p>Create a new food item and make it available on the menu.</p></div>
    <a href="<?= e(app_url('admin/products.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Products</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header"><h5>Product Details</h5></div>
            <div class="admin-card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <strong>Please fix the following:</strong>
                        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(app_url('admin/add-product.php')) ?>" enctype="multipart/form-data" class="admin-form" novalidate>
                    <?php csrf_field(); ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" value="<?= old('name') ?>" placeholder="e.g. Margherita Pizza" required>
                        </div>
                        <div class="col-md-4">
                            <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="category_id" class="form-select" required>
                                <option value="0">Choose category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= ((int) old('category_id', '0') === (int) $category['id']) ? 'selected' : '' ?>><?= e($category['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea name="description" id="description" class="form-control" rows="4" placeholder="Describe the product..." required><?= old('description') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label for="price" class="form-label">Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="price" id="price" class="form-control" value="<?= old('price') ?>" min="0" step="0.01" placeholder="249.00" required>
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label">Availability</label>
                            <select name="status" id="status" class="form-select">
                                <option value="available" <?= old('status', 'available') === 'available' ? 'selected' : '' ?>>Available</option>
                                <option value="unavailable" <?= old('status') === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="is_featured" class="form-label">Featured Status</label>
                            <select name="is_featured" id="is_featured" class="form-select">
                                <option value="0" <?= old('is_featured', '0') === '0' ? 'selected' : '' ?>>Not featured</option>
                                <option value="1" <?= old('is_featured') === '1' ? 'selected' : '' ?>>Featured</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="image" class="form-label">Product Image <span class="text-danger">*</span></label>
                            <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#productPreview" required>
                            <div class="form-text">JPG, PNG, WEBP or GIF. Maximum 2 MB. Files are saved in uploads/products/.</div>
                            <img id="productPreview" class="admin-preview-img" alt="Image preview">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Product</button>
                        <a href="<?= e(app_url('admin/products.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
