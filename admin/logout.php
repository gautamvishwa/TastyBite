<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_csrf();

destroy_admin_session();
set_flash('info', 'You have been logged out of the admin panel.');
redirect('admin/login.php');
