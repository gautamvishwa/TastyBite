<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Food Menu';
$activeNav = 'menu';

$search    = query_param('search');
$categoryId= safe_int(query_param('category'), 0);
$sort      = query_param('sort', 'newest');
$categories= active_categories();

if ($categoryId > 0) {
    $validCategory = false;
    foreach ($categories as $category) {
        if ((int) $category['id'] === $categoryId) {
            $validCategory = true;
            break;
        }
    }
    if (!$validCategory) {
        $categoryId = 0;
    }
}

$where  = ['p.status = ?', 'c.status = ?'];
$params = ['available', 'active'];

if ($categoryId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($search !== '') {
    $like     = '%' . $search . '%';
    $where[]  = '(p.name LIKE ? OR p.description LIKE ? OR c.category_name LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$orderBy = match ($sort) {
    'price_low'  => 'p.price ASC, p.id ASC',
    'price_high' => 'p.price DESC, p.id DESC',
    'name'       => 'p.name ASC',
    default      => 'p.id DESC',
};

$products = db_all(
    'SELECT p.*, c.category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY ' . $orderBy,
    $params
);

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(app_url()) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">Food Menu</li></ol></nav>
        <h1 class="page-title">Explore Our Menu</h1>
        <p class="page-subtitle">Freshly prepared food for every craving. Filter by category or search your favourite dish.</p>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <form class="menu-filter card app-form-card mb-4" method="get" action="<?= e(app_url('menu.php')) ?>">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="search" class="form-label">Search food</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control" id="search" name="search" placeholder="Try pizza, burger, pasta..." value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category" data-auto-submit>
                        <option value="0">All categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= ((int) $category['id'] === $categoryId) ? 'selected' : '' ?>>
                                <?= e($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="sort" class="form-label">Sort by</label>
                    <select class="form-select" id="sort" name="sort" data-auto-submit>
                        <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest</option>
                        <option value="price_low" <?= ($sort === 'price_low') ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= ($sort === 'price_high') ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name" <?= ($sort === 'name') ? 'selected' : '' ?>>Name</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Apply</button>
                    <?php if ($search !== '' || $categoryId > 0): ?>
                        <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="text-muted mb-0">Showing <strong><?= count($products) ?></strong> product<?= count($products) === 1 ? '' : 's' ?><?= ($search !== '') ? ' for “' . e($search) . '”' : '' ?></p>
            <?php if ($categoryId > 0): ?>
                <span class="badge bg-primary-subtle text-primary-emphasis">Category filter active</span>
            <?php endif; ?>
        </div>

        <?php if (!$products): ?>
            <div class="empty-state">
                <i class="bi bi-emoji-frown"></i>
                <h5>No matching food found</h5>
                <p>Try a different search term or clear the filters to see the full menu.</p>
                <a href="<?= e(app_url('menu.php')) ?>" class="btn btn-primary btn-sm">View All Products</a>
            </div>
        <?php else: ?>
            <div class="row g-4 menu-products">
                <?php foreach ($products as $product): ?>
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <?php include __DIR__ . '/includes/product-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
