<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_csrf();

destroy_customer_session();
set_flash('info', 'You have been logged out successfully.');
redirect();
