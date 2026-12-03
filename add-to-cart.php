<?php
/**
 * TastyBite - Add to Cart endpoint.
 * AJAX requests receive JSON; normal form submissions return to the source page.
 */
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function cart_wants_json(): bool
{
    $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    return in_array($requestedWith, ['fetch', 'xmlhttprequest'], true)
        || strpos($accept, 'application/json') !== false;
}

function cart_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$returnTo = safe_redirect_target(post('redirect', ''), 'index.php');

$respond = static function (array $payload, int $status = 200) use ($returnTo): void {
    if (cart_wants_json()) {
        cart_json($payload, $status);
    }
    set_flash(!empty($payload['success']) ? 'success' : 'error',
        (string) ($payload['message'] ?? 'Unable to update your cart.'));
    redirect($returnTo);
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $respond(['success' => false, 'message' => 'Invalid request method.'], 405);
}

try {
    $customer = current_customer();
    if (!$customer) {
        $respond(['success' => false, 'message' => 'Please log in to add items to your cart.'], 401);
    }

    if (!verify_csrf(post('csrf_token'))) {
        $respond(['success' => false, 'message' => 'Your security token expired. Please refresh the page and try again.'], 403);
    }

    $productId = filter_var(post('product_id'), FILTER_VALIDATE_INT);
    $quantity = filter_var(post('quantity', '1'), FILTER_VALIDATE_INT);

    if ($productId === false || $productId <= 0) {
        $respond(['success' => false, 'message' => 'Invalid product. Please refresh the page and try again.'], 422);
    }
    if ($quantity === false || $quantity < 1 || $quantity > 10) {
        $respond(['success' => false, 'message' => 'Please choose a quantity between 1 and 10.'], 422);
    }

    $product = db_one(
        'SELECT p.id, p.status, c.status AS category_status
         FROM products p INNER JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? LIMIT 1',
        [$productId]
    );

    if (!$product || $product['status'] !== 'available' || $product['category_status'] !== 'active') {
        $respond(['success' => false, 'message' => 'This product is currently unavailable.'], 409);
    }

    $userId = (int) $customer['id'];

    db_exec(
        'INSERT INTO cart (user_id, product_id, quantity, created_at)
         VALUES (?, ?, ?, CURRENT_TIMESTAMP)
         ON DUPLICATE KEY UPDATE quantity = LEAST(cart.quantity + ?, 10)',
        [$userId, $productId, $quantity, $quantity]
    );

    $newQuantity = (int) db_value(
        'SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?',
        [$userId, $productId],
        0
    );

    $respond([
        'success' => true,
        'message' => 'Item added to cart successfully!',
        'cart_count' => cart_count($userId),
        'product_id' => $productId,
        'quantity' => $newQuantity,
    ]);
} catch (Throwable $exception) {
    error_log('[TastyBite Add to Cart] ' . $exception->getMessage());
    $respond([
        'success' => false,
        'message' => 'A server error occurred while adding this item. Please try again. If it continues, check the PHP error log.',
    ], 500);
}
