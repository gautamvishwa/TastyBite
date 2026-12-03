<?php
$siteName  = setting('site_name', 'TastyBite');
$pageTitle = $pageTitle ?? 'Dashboard';
$active    = $active ?? '';
$admin     = current_admin();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> | <?= e($siteName) ?> Admin</title>

    <link rel="icon" href="<?= e(asset_url('images/logo.png')) ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('css/admin.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('css/responsive.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">
<aside class="admin-sidebar" data-sidebar>
    <a class="sidebar-brand" href="<?= e(app_url('admin/dashboard.php')) ?>">
        <img src="<?= e(asset_url('images/logo.png')) ?>" alt="Logo">
        <span><?= e($siteName) ?> <small class="d-block text-muted" style="font-size:.7rem;font-weight:500">Admin Panel</small></span>
    </a>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
</aside>

<div class="admin-main">
    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="sidebar-toggle" aria-label="Toggle sidebar"><i class="bi bi-list"></i></button>
            <h1><?= e($pageTitle) ?></h1>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="<?= e(app_url()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex">
                <i class="bi bi-box-arrow-up-right me-1"></i>View Website
            </a>
            <div class="dropdown">
                <button class="btn btn-profile dropdown-toggle admin-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar"><?= e(strtoupper(substr($admin['name'] ?? 'A', 0, 1))) ?></span>
                    <span class="d-none d-md-inline"><?= e($admin['name'] ?? 'Admin') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end app-dropdown">
                    <li><span class="dropdown-header"><?= e($admin['email'] ?? '') ?></span></li>
                    <li>
                        <form method="post" action="<?= e(app_url('admin/logout.php')) ?>" class="px-3 py-1">
                            <?php csrf_field(); ?>
                            <button type="submit" class="dropdown-item text-danger p-0"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <div class="admin-content">
        <?php render_flash_messages(); ?>
