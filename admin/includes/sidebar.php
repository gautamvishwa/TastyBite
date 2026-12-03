<nav class="sidebar-nav" aria-label="Admin navigation">
    <span class="nav-section-title">Overview</span>
    <a class="nav-link <?= e(is_active_nav('dashboard', $active)) ?>" href="<?= e(app_url('admin/dashboard.php')) ?>">
        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
    </a>

    <span class="nav-section-title">Catalog</span>
    <a class="nav-link <?= e(is_active_nav('categories', $active)) ?>" href="<?= e(app_url('admin/categories.php')) ?>">
        <i class="bi bi-grid"></i><span>Categories</span>
    </a>
    <a class="nav-link <?= e(is_active_nav('products', $active)) ?>" href="<?= e(app_url('admin/products.php')) ?>">
        <i class="bi bi-basket"></i><span>Products</span>
    </a>

    <span class="nav-section-title">Management</span>
    <a class="nav-link <?= e(is_active_nav('orders', $active)) ?>" href="<?= e(app_url('admin/orders.php')) ?>">
        <i class="bi bi-bag-check"></i><span>Orders</span>
    </a>
    <a class="nav-link <?= e(is_active_nav('customers', $active)) ?>" href="<?= e(app_url('admin/customers.php')) ?>">
        <i class="bi bi-people"></i><span>Customers</span>
    </a>
    <a class="nav-link <?= e(is_active_nav('messages', $active)) ?>" href="<?= e(app_url('admin/messages.php')) ?>">
        <i class="bi bi-envelope"></i><span>Messages</span>
    </a>
    <a class="nav-link <?= e(is_active_nav('settings', $active)) ?>" href="<?= e(app_url('admin/settings.php')) ?>">
        <i class="bi bi-gear"></i><span>Settings</span>
    </a>
</nav>

<div class="sidebar-footer">
    <div><i class="bi bi-cash-coin me-2"></i>COD payments only</div>
    <div class="mt-1"><a href="<?= e(app_url('admin/logout.php')) ?>" class="d-none">Logout</a></div>
</div>
