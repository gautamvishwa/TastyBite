<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Products';
$active    = 'products';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $action  = post('action');
    $id      = safe_int(post('id'), 0);
    $product = $id > 0 ? db_one('SELECT * FROM products WHERE id = ? LIMIT 1', [$id]) : null;

    if (!$product) {
        set_flash('error', 'Product not found.');
    } elseif ($action === 'toggle_availability') {
        $newStatus = ($product['status'] === 'available') ? 'unavailable' : 'available';
        db_exec('UPDATE products SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$newStatus, $id]);
        set_flash('success', 'Product availability updated.');
    } elseif ($action === 'toggle_featured') {
        $newFeatured = ((int) $product['is_featured'] === 1) ? 0 : 1;
        db_exec('UPDATE products SET is_featured = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$newFeatured, $id]);
        set_flash('success', 'Featured status updated.');
    } elseif ($action === 'delete') {
        db_exec('DELETE FROM products WHERE id = ?', [$id]);
        delete_image($product['image']);
        set_flash('success', 'Product deleted successfully. Past order records remain unchanged.');
    } else {
        set_flash('error', 'Invalid product action.');
    }

    redirect('admin/products.php');
}

$search     = query_param('search');
$categoryId = safe_int(query_param('category'), 0);
$status     = query_param('status');
$categories = db_all('SELECT id, category_name FROM categories ORDER BY category_name ASC');

$where  = ['1=1'];
$params = [];
if ($search !== '') {
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($categoryId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $categoryId;
}
if (in_array($status, ['available', 'unavailable'], true)) {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}

$products = db_all(
    'SELECT p.*, c.category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY p.id DESC',
    $params
);

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Food Products</h2><p>Add, edit and manage every item on your menu.</p></div>
    <a href="<?= e(app_url('admin/add-product.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Product</a>
</div>

<div class="admin-card">
    <form class="filter-bar" method="get" action="<?= e(app_url('admin/products.php')) ?>">
        <div class="form-group">
            <label class="form-label" for="search">Search</label>
            <input type="search" name="search" id="search" class="form-control" value="<?= e($search) ?>" placeholder="Product name or description">
        </div>
        <div class="form-group">
            <label class="form-label" for="category">Category</label>
            <select name="category" id="category" class="form-select" data-auto-submit>
                <option value="0">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= ((int) $category['id'] === $categoryId) ? 'selected' : '' ?>><?= e($category['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="status">Availability</label>
            <select name="status" id="status" class="form-select" data-auto-submit>
                <option value="">All status</option>
                <option value="available" <?= ($status === 'available') ? 'selected' : '' ?>>Available</option>
                <option value="unavailable" <?= ($status === 'unavailable') ? 'selected' : '' ?>>Unavailable</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($search !== '' || $categoryId > 0 || $status !== ''): ?>
            <a href="<?= e(app_url('admin/products.php')) ?>" class="btn btn-outline-secondary">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <?php if (!$products): ?>
            <div class="admin-empty"><i class="bi bi-basket"></i>No products match your filters.</div>
        <?php else: ?>
            <table class="table align-middle" data-table-search="#productsTable">
                <thead><tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th>Featured</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody id="productsTable">
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><img src="<?= e(image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>" class="admin-table-img"></td>
                            <td><strong><?= e($product['name']) ?></strong><div class="small text-muted"><?= e(mb_substr($product['description'], 0, 48)) ?><?= mb_strlen($product['description']) > 48 ? '...' : '' ?></div></td>
                            <td><?= e($product['category_name']) ?></td>
                            <td><strong><?= e(format_money($product['price'])) ?></strong></td>
                            <td>
                                <form method="post" action="<?= e(app_url('admin/products.php')) ?>">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="toggle_featured">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button type="submit" class="btn btn-sm <?= ((int) $product['is_featured'] === 1) ? 'btn-warning' : 'btn-outline-secondary' ?>" title="Toggle featured">
                                        <i class="bi bi-star<?= ((int) $product['is_featured'] === 1) ? '-fill' : '' ?>"></i>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form method="post" action="<?= e(app_url('admin/products.php')) ?>">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="toggle_availability">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button type="submit" class="btn btn-sm border-0 p-0" title="Toggle availability"><?= status_badge(ucfirst($product['status'])) ?></button>
                                </form>
                            </td>
                            <td>
                                <div class="table-actions justify-content-end">
                                    <a href="<?= e(app_url('admin/edit-product.php?id=' . (int) $product['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="post" action="<?= e(app_url('admin/products.php')) ?>" data-confirm="Delete this product? Past orders will keep their saved product details.">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
