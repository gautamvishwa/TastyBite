<?php
/**
 * TastyBite - Application constants
 * Keep environment-specific values here so no other file needs to know them.
 */

define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', '/FoodDelivery');

define('DEFAULT_DELIVERY_CHARGE', 40.00);
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB

define('PRODUCT_UPLOAD_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products');
define('CATEGORY_UPLOAD_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'categories');
define('PRODUCT_UPLOAD_WEB', 'uploads/products');
define('CATEGORY_UPLOAD_WEB', 'uploads/categories');

define('ORDER_STATUS_PENDING', 'Pending');
define('ORDER_STATUS_CONFIRMED', 'Confirmed');
define('ORDER_STATUS_PREPARING', 'Preparing');
define('ORDER_STATUS_OUT_FOR_DELIVERY', 'Out for Delivery');
define('ORDER_STATUS_DELIVERED', 'Delivered');
define('ORDER_STATUS_CANCELLED', 'Cancelled');
