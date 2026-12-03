<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Edit Product';
$active    = 'products';
$errors    = [];
$categories = db_all('SELECT id, category_name FROM categories ORDER BY category_name ASC');

$id      = safe_int(query_param('id'), 0);
$product = $id > 0 ? db_one('SELECT * FROM products WHERE id = ? LIMIT 1', [$id]) : null;

if (!$product) {
    http_response_code(404);
}

if ($product && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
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

    $hasNewImage = isset($_FILES['image']) && is_array($_FILES['image'])
        && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    $newImagePath = null;
    if ($hasNewImage) {
        [$uploaded, $uploadError, $newImagePath] = handle_image_upload('image', 'products', 'product');
        if (!$uploaded) {
            $errors[] = $uploadError;
        }
    }

    if (!$errors) {
        $price = number_format((float) $priceRaw, 2, '.', '');

        if ($newImagePath) {
            db_exec(
                'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, image = ?, is_featured = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
                [$categoryId, $name, $description, $price, $newImagePath, $featured, $status, $id]
            );
            delete_image($product['image']);
        } else {
            db_exec(
                'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, is_featured = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
                [$categoryId, $name, $description, $price, $featured, $status, $id]
            );
        }

        clear_old();
        set_flash('success', 'Product updated successfully. Customer pages now show the latest details.');
        redirect('admin/products.php');
    }
}

require_once __DIR__ . '/includes/header.php';

if (!$product): ?>
    <div class="admin-empty"><i class="bi bi-exclamation-triangle"></i>Product not found. <a href="<?= e(app_url('admin/products.php')) ?>">Back to products</a></div>
<?php else:
    $value = static function (string $key, $default) use ($product) {
        return old($key, (string) ($product[$default] ?? $default));
    };
    ?>
    <div class="admin-page-head">
        <div><h2>Edit Product</h2><p>Update product details, price, image and availability.</p></div>
        <a href="<?= e(app_url('admin/products.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Products</a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="admin-card">
                <div class="admin-card-header"><h5><?= e($product['name']) ?></h5></div>
                <div class="admin-card-body">
                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <strong>Please fix the following:</strong>
                            <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(app_url('admin/edit-product.php?id=' . $id)) ?>" enctype="multipart/form-data" class="admin-form" novalidate>
                        <?php csrf_field(); ?>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="<?= $value('name', 'name') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                <select name="category_id" id="category_id" class="form-select" required>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= (int) $category['id'] ?>" <?= ((int) $value('category_id', 'category_id') === (int) $category['id']) ? 'selected' : '' ?>><?= e($category['category_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea name="description" id="description" class="form-control" rows="4" required><?= $value('description', 'description') ?></textarea>
                            </div>
                            <div class="col-md-4">
                                <label for="price" class="form-label">Price (₹) <span class="text-danger">*</span></label>
                                <input type="number" name="price" id="price" class="form-control" value="<?= $value('price', 'price') ?>" min="0" step="0.01" required>
                            </div>
                            <div class="col-md-4">
                                <label for="status" class="form-label">Availability</label>
                                <select name="status" id="status" class="form-select">
                                    <option value="available" <?= $value('status', 'status') === 'available' ? 'selected' : '' ?>>Available</option>
                                    <option value="unavailable" <?= $value('status', 'status') === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="is_featured" class="form-label">Featured Status</label>
                                <select name="is_featured" id="is_featured" class="form-select">
                                    <option value="0" <?= $value('is_featured', 'is_featured') === '0' ? 'selected' : '' ?>>Not featured</option>
                                    <option value="1" <?= $value('is_featured', 'is_featured') === '1' ? 'selected' : '' ?>>Featured</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Current Image</label>
                                <div><img src="<?= e(image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>" class="admin-preview-img d-block" style="display:block"></div>
                            </div>
                            <div class="col-12">
                                <label for="image" class="form-label">Replace Image</label>
                                <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#productPreview">
                                <div class="form-text">Leave empty to keep the current image. Maximum 2 MB.</div>
                                <img id="productPreview" class="admin-preview-img" alt="Image preview">
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
                            <a href="<?= e(app_url('admin/products.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
