<?php
/**
 * TastyBite - Shared helper functions.
 * All database access uses prepared statements through the $pdo object.
 */

/* ---------- Output and URL helpers ---------- */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    if ($path === '' || $path === '/') {
        return BASE_URL . '/';
    }
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset_url(string $path = ''): string
{
    $path = ltrim($path, '/');

    if ($path === '' || preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
        return app_url('assets/');
    }

    // Database values and older templates may already include the assets prefix.
    if (str_starts_with($path, 'assets/')) {
        return app_url($path);
    }

    return app_url('assets/' . $path);
}

function redirect(string $path = 'index.php'): void
{
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
        $url = $path;
    } elseif ($path === '' || $path === '/') {
        $url = app_url();
    } elseif (str_starts_with($path, BASE_URL . '/') || $path === BASE_URL) {
        $url = $path;
    } else {
        $url = app_url($path);
    }

    header('Location: ' . $url);
    exit;
}

function safe_redirect_target(string $target = '', string $default = 'index.php'): string
{
    $target = trim($target);
    if ($target === '' || str_starts_with($target, '//') || preg_match('#^[a-z][a-z0-9+.-]*://#i', $target)) {
        return $default;
    }
    $target = ltrim($target, '/');
    if (str_starts_with($target, BASE_URL . '/')) {
        $target = ltrim(substr($target, strlen(BASE_URL)), '/');
    }
    if ($target === '' || str_contains($target, '..')) {
        return $default;
    }
    return $target;
}

function current_request_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? 'index.php';
    $path = parse_url($uri, PHP_URL_PATH) ?: 'index.php';
    $query = parse_url($uri, PHP_URL_QUERY);

    if (str_starts_with($path, BASE_URL . '/')) {
        $path = substr($path, strlen(BASE_URL) + 1);
    } elseif ($path === BASE_URL) {
        $path = '';
    }
    $path = ltrim($path, '/');
    if ($path === '') {
        $path = 'index.php';
    }
    return $path . ($query ? '?' . $query : '');
}

function is_active_nav(string $page, string $active): string
{
    return ($page === $active) ? 'active' : '';
}

/* ---------- Flash messages ---------- */

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

function render_flash_messages(): void
{
    $icons = [
        'success' => 'bi-check-circle-fill',
        'error'   => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info'    => 'bi-info-circle-fill',
    ];

    foreach (take_flashes() as $flash) {
        $type = array_key_exists($flash['type'], $icons) ? $flash['type'] : 'info';
        $icon = $icons[$type];
        echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show app-alert" role="alert">';
        echo '<i class="bi ' . e($icon) . ' me-2"></i>' . e($flash['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token = $token ?? (isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    return $token !== '' && hash_equals(csrf_token(), $token);
}

function require_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        echo 'Method not allowed.';
        exit;
    }
    if (!verify_csrf()) {
        unset($_SESSION['csrf_token']);
        http_response_code(403);
        set_flash('error', 'Your security token expired. Please try again.');
        redirect(current_request_path());
    }
    // One-time token for state-changing requests.
    unset($_SESSION['csrf_token']);
}

/* ---------- Input helpers ---------- */

function post(string $key, $default = '')
{
    if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
        return $default;
    }
    return trim($_POST[$key]);
}

function query_param(string $key, $default = '')
{
    if (!isset($_GET[$key])) {
        return $default;
    }
    $value = $_GET[$key];
    return is_string($value) ? trim($value) : $default;
}

function set_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function old(string $key, string $default = ''): string
{
    if (!isset($_SESSION['old'][$key])) {
        return e($default);
    }
    return e((string) $_SESSION['old'][$key]);
}

function safe_int($value, int $min = 0, int $max = PHP_INT_MAX): int
{
    $value = filter_var($value, FILTER_VALIDATE_INT);
    if ($value === false) {
        return $min;
    }
    return max($min, min($max, $value));
}

function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone(string $phone): bool
{
    $phone = trim($phone);
    if (!preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
        return false;
    }
    return (bool) preg_match('/\d{8,}/', preg_replace('/\D/', '', $phone) ?: '');
}

function is_strong_password(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/\d/', $password) === 1;
}

function format_money($amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

function date_label($value, bool $withTime = false): string
{
    $timestamp = strtotime((string) $value);
    if ($timestamp === false) {
        return '—';
    }
    return date($withTime ? 'd M Y, h:i A' : 'd M Y', $timestamp);
}

function status_badge(string $status): string
{
    $key = strtolower(trim($status));
    $class = match ($key) {
        'available', 'active', 'delivered', 'paid', 'read' => 'success',
        'pending', 'preparing', 'unread'                    => 'warning',
        'confirmed', 'out for delivery'                     => 'info',
        'cancelled', 'unavailable', 'inactive'              => 'danger',
        default                                            => 'secondary',
    };

    return '<span class="badge bg-' . e($class) . ' status-badge">' . e($status) . '</span>';
}

/* ---------- Database helpers ---------- */

function db_all(string $sql, array $params = []): array
{
    global $pdo;
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    global $pdo;
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

function db_exec(string $sql, array $params = []): int
{
    global $pdo;
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->rowCount();
}

function db_value(string $sql, array $params = [], $default = null)
{
    $row = db_one($sql, $params);
    if (!$row) {
        return $default;
    }
    return array_values($row)[0] ?? $default;
}

/* ---------- Settings ---------- */

function setting(string $key, string $default = ''): string
{
    static $cache = [];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $row = db_one('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1', [$key]);
        $cache[$key] = ($row && $row['setting_value'] !== null) ? (string) $row['setting_value'] : $default;
    } catch (Throwable $exception) {
        $cache[$key] = $default;
    }

    return $cache[$key];
}

function save_setting(string $key, string $value): void
{
    db_exec(
        'INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP',
        [$key, $value]
    );
}

/* ---------- Authentication state ---------- */

function current_customer(): ?array
{
    static $cache = ['loaded' => false, 'data' => null];

    if ($cache['loaded']) {
        return $cache['data'];
    }
    $cache['loaded'] = true;

    if (empty($_SESSION['customer_id'])) {
        return null;
    }

    $user = db_one('SELECT id, name, email, phone, address, role, created_at FROM users WHERE id = ? AND role = ? LIMIT 1', [
        (int) $_SESSION['customer_id'],
        'customer',
    ]);

    if (!$user) {
        unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email'], $_SESSION['customer_role']);
        return null;
    }

    $cache['data'] = $user;
    return $user;
}

function require_customer(): void
{
    if (current_customer()) {
        return;
    }

    set_flash('error', 'Please log in to continue.');
    redirect('login.php?redirect=' . urlencode(current_request_path()));
}

function current_admin(): ?array
{
    static $cache = ['loaded' => false, 'data' => null];

    if ($cache['loaded']) {
        return $cache['data'];
    }
    $cache['loaded'] = true;

    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    $admin = db_one('SELECT id, name, email, role FROM users WHERE id = ? AND role = ? LIMIT 1', [
        (int) $_SESSION['admin_id'],
        'admin',
    ]);

    if (!$admin) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['admin_role']);
        return null;
    }

    $cache['data'] = $admin;
    return $admin;
}

function require_admin(): void
{
    if (current_admin()) {
        return;
    }

    set_flash('error', 'Please log in with an administrator account.');
    redirect('admin/login.php');
}

/* ---------- Cart helpers ---------- */

function cart_count(?int $userId = null): int
{
    $userId = $userId ?? (int) ($_SESSION['customer_id'] ?? 0);
    if ($userId <= 0) {
        return 0;
    }

    return (int) db_value('SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?', [$userId], 0);
}

function cart_items(?int $userId = null): array
{
    $userId = $userId ?? (int) ($_SESSION['customer_id'] ?? 0);
    if ($userId <= 0) {
        return [];
    }

    $rows = db_all(
        'SELECT c.id AS cart_id, c.quantity,
                p.id AS product_id, p.name, p.price, p.image, p.status,
                cat.id AS category_id, cat.category_name
         FROM cart c
         INNER JOIN products p ON p.id = c.product_id
         LEFT JOIN categories cat ON cat.id = p.category_id
         WHERE c.user_id = ?
         ORDER BY c.id DESC',
        [$userId]
    );

    foreach ($rows as &$row) {
        $row['quantity'] = (int) $row['quantity'];
        $row['price'] = (float) $row['price'];
        $row['line_total'] = $row['price'] * $row['quantity'];
        $row['available'] = ($row['status'] === 'available');
    }
    unset($row);

    return $rows;
}

function cart_totals(?int $userId = null): array
{
    $items = cart_items($userId);
    $subtotal = 0.0;
    foreach ($items as $item) {
        $subtotal += (float) $item['line_total'];
    }

    $delivery = (float) setting('delivery_charge', (string) DEFAULT_DELIVERY_CHARGE);
    if ($delivery < 0) {
        $delivery = DEFAULT_DELIVERY_CHARGE;
    }

    return [
        'items'          => count($items),
        'quantity'       => array_sum(array_column($items, 'quantity')),
        'subtotal'       => $subtotal,
        'delivery_charge'=> $delivery,
        'total'          => $subtotal + $delivery,
        'all_available'  => !array_filter($items, static fn($item) => !$item['available']),
    ];
}

function generate_order_number(): string
{
    global $pdo;

    do {
        $number = 'TB' . date('Ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $statement = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_number = ?');
        $statement->execute([$number]);
        $exists = (int) $statement->fetchColumn() > 0;
    } while ($exists);

    return $number;
}

/* ---------- Catalog helpers ---------- */

function active_categories(?int $limit = null): array
{
    $sql = 'SELECT c.*, COUNT(p.id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id AND p.status = ?
            WHERE c.status = ?
            GROUP BY c.id
            ORDER BY c.id ASC';
    $params = ['available', 'active'];

    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }

    return db_all($sql, $params);
}

function featured_products(int $limit = 8): array
{
    $limit = max(1, min(24, $limit));
    return db_all(
        'SELECT p.*, c.category_name
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.status = ? AND c.status = ? AND p.is_featured = 1
         ORDER BY p.id DESC
         LIMIT ' . $limit,
        ['available', 'active']
    );
}

function find_product(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    return db_one(
        'SELECT p.*, c.category_name, c.status AS category_status
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? LIMIT 1',
        [$id]
    );
}

function image_url(?string $path): string
{
    if (!$path) {
        return asset_url('images/food/pizza.svg');
    }
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
        return $path;
    }
    return app_url($path);
}

/* ---------- Image upload helpers ---------- */

function handle_image_upload(string $field, string $type, string $prefix): array
{
    // Returns [success(bool), message(?string), webPath(?string)]
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return [false, 'Please choose an image.', null];
    }

    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [false, 'Please choose an image.', null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, 'The image could not be uploaded. Please try again.', null];
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_UPLOAD_SIZE) {
        return [false, 'Image size must be less than 2 MB.', null];
    }

    $tmp = $file['tmp_name'] ?? '';
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowed[$mime])) {
        return [false, 'Only JPG, PNG, WEBP and GIF images are allowed.', null];
    }

    $extension = strtolower((string) pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $validExtension = ($allowed[$mime] === 'jpg')
        ? in_array($extension, ['jpg', 'jpeg'], true)
        : $extension === $allowed[$mime];

    if (!$validExtension) {
        return [false, 'The image extension does not match the file type.', null];
    }

    if (@getimagesize($tmp) === false) {
        return [false, 'The uploaded file is not a valid image.', null];
    }

    $folder = ($type === 'categories') ? CATEGORY_UPLOAD_DIR : PRODUCT_UPLOAD_DIR;
    $webFolder = ($type === 'categories') ? CATEGORY_UPLOAD_WEB : PRODUCT_UPLOAD_WEB;

    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        return [false, 'Upload directory is not writable.', null];
    }

    $safeExtension = ($allowed[$mime] === 'jpeg') ? 'jpg' : $allowed[$mime];
    $filename = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $safeExtension;
    $destination = $folder . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmp, $destination)) {
        return [false, 'Could not save the uploaded image.', null];
    }

    return [true, null, $webFolder . '/' . $filename];
}

function delete_image(?string $path): void
{
    if (!$path || preg_match('#^https?://#i', $path)) {
        return;
    }

    $fullPath = BASE_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($path, '/\\'));
    $uploadsRoot = realpath(BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
    $realPath = realpath($fullPath);

    if ($uploadsRoot && $realPath && str_starts_with($realPath, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($realPath)) {
        @unlink($realPath);
    }
}

/* ---------- Order helpers ---------- */

function allowed_order_statuses(string $current): array
{
    $map = [
        ORDER_STATUS_PENDING         => [ORDER_STATUS_CONFIRMED, ORDER_STATUS_CANCELLED],
        ORDER_STATUS_CONFIRMED       => [ORDER_STATUS_PREPARING, ORDER_STATUS_CANCELLED],
        ORDER_STATUS_PREPARING       => [ORDER_STATUS_OUT_FOR_DELIVERY, ORDER_STATUS_CANCELLED],
        ORDER_STATUS_OUT_FOR_DELIVERY => [ORDER_STATUS_DELIVERED, ORDER_STATUS_CANCELLED],
        ORDER_STATUS_DELIVERED       => [],
        ORDER_STATUS_CANCELLED       => [],
    ];

    return $map[$current] ?? [];
}

function payment_for_order(int $orderId): ?array
{
    return db_one('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$orderId]);
}

function order_items(int $orderId): array
{
    return db_all(
        'SELECT oi.*, p.image AS current_image
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.id ASC',
        [$orderId]
    );
}

function all_order_statuses(): array
{
    return [
        ORDER_STATUS_PENDING,
        ORDER_STATUS_CONFIRMED,
        ORDER_STATUS_PREPARING,
        ORDER_STATUS_OUT_FOR_DELIVERY,
        ORDER_STATUS_DELIVERED,
        ORDER_STATUS_CANCELLED,
    ];
}

function payment_method_label(?string $method): string
{
    $method = strtoupper(trim((string) $method));

    return match ($method) {
        'COD'   => 'Cash on Delivery (COD)',
        ''      => 'Cash on Delivery (COD)',
        default => $method,
    };
}
