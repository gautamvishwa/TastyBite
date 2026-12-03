<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Categories';
$active    = 'categories';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $action = post('action');
    $id     = safe_int(post('id'), 0);
    $category = $id > 0 ? db_one('SELECT * FROM categories WHERE id = ? LIMIT 1', [$id]) : null;

    if (!$category) {
        set_flash('error', 'Category not found.');
    } elseif ($action === 'toggle_status') {
        $newStatus = ($category['status'] === 'active') ? 'inactive' : 'active';
        db_exec('UPDATE categories SET status = ? WHERE id = ?', [$newStatus, $id]);
        set_flash('success', 'Category status updated to ' . $newStatus . '.');
    } elseif ($action === 'delete') {
        $productCount = (int) db_value('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
        if ($productCount > 0) {
            set_flash('error', 'This category still has ' . $productCount . ' product(s). Reassign or delete them before deleting the category.');
        } else {
            db_exec('DELETE FROM categories WHERE id = ?', [$id]);
            delete_image($category['image']);
            set_flash('success', 'Category deleted successfully.');
        }
    } else {
        set_flash('error', 'Invalid category action.');
    }

    redirect('admin/categories.php');
}

$categories = db_all(
    'SELECT c.*, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id
     ORDER BY c.id ASC'
);

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Food Categories</h2><p>Organize your menu into clear, browsable categories.</p></div>
    <a href="<?= e(app_url('admin/add-category.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Category</a>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <h5>All Categories (<?= count($categories) ?>)</h5>
        <input type="search" class="form-control form-control-sm" style="max-width:240px" placeholder="Search categories..." data-table-search="#categoriesTable" aria-label="Search categories">
    </div>
    <div class="table-responsive">
        <?php if (!$categories): ?>
            <div class="admin-empty"><i class="bi bi-grid"></i>No categories found. Add your first category.</div>
        <?php else: ?>
            <table class="table align-middle" id="categoriesTable">
                <thead><tr><th>Image</th><th>Category</th><th>Products</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><img src="<?= e(image_url($category['image'])) ?>" alt="<?= e($category['category_name']) ?>" class="admin-table-img"></td>
                            <td><strong><?= e($category['category_name']) ?></strong></td>
                            <td><?= (int) $category['product_count'] ?></td>
                            <td><?= status_badge(ucfirst($category['status'])) ?></td>
                            <td class="small text-muted"><?= e(date_label($category['created_at'])) ?></td>
                            <td>
                                <div class="table-actions justify-content-end">
                                    <a href="<?= e(app_url('admin/edit-category.php?id=' . (int) $category['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="post" action="<?= e(app_url('admin/categories.php')) ?>">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Toggle status"><i class="bi bi-power"></i></button>
                                    </form>
                                    <form method="post" action="<?= e(app_url('admin/categories.php')) ?>" data-confirm="Delete this category? This is only allowed when it has no products.">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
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
