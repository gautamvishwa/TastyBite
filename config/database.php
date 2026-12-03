<?php
/**
 * TastyBite - PDO database connection.
 * Credentials can be overridden with environment variables for non-local setups.
 */

$dbHost = getenv('TASTYBITE_DB_HOST') ?: 'localhost';
$dbName = getenv('TASTYBITE_DB_NAME') ?: 'tastybite_db';
$dbUser = getenv('TASTYBITE_DB_USER') ?: 'root';
$dbPass = getenv('TASTYBITE_DB_PASS');
if ($dbPass === false) {
    $dbPass = '';
}

$dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
    $pdo->exec("SET NAMES utf8mb4");
} catch (PDOException $exception) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>TastyBite - Database Error</title>';
    echo '<style>body{font-family:Poppins,Arial,sans-serif;background:#FFF7ED;color:#171717;display:grid;place-items:center;min-height:100vh;margin:0}.box{background:#fff;padding:32px;border-radius:18px;box-shadow:0 12px 30px rgba(23,23,23,.08);max-width:520px}h1{color:#F97316;font-size:22px;margin-top:0}p{color:#737373;line-height:1.7}code{background:#F5F5F5;padding:2px 6px;border-radius:6px;color:#171717}</style>';
    echo '</head><body><div class="box"><h1>Database connection problem</h1>';
    echo '<p>TastyBite could not connect to MySQL. Please make sure Apache and MySQL are running in XAMPP, the database <code>tastybite_db</code> has been imported, and the credentials in <code>config/database.php</code> are correct.</p>';
    echo '<p>Detailed errors are suppressed in the browser for security.</p></div></body></html>';
    exit;
}
