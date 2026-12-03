<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_admin()) {
    redirect('admin/dashboard.php');
}

redirect('admin/login.php');
