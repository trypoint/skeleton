<?php

declare(strict_types=1);

use App\Config;
use App\Installer\Setup;

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");

$root = getenv('POINT_APP_ROOT') ?: dirname(__DIR__);
$secret = getenv('POINT_INSTALL_SECRET');
if (
    !is_string($secret) || !preg_match('/\A[a-f0-9]{64}\z/', $secret)
    || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    || !in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['1', 'on'], true)
    || isset($_SERVER['HTTP_ORIGIN']) || isset($_SERVER['HTTP_COOKIE'])
    || !hash_equals('Bearer ' . $secret, $_SERVER['HTTP_AUTHORIZATION'] ?? '')
    || ($_SERVER['QUERY_STRING'] ?? '') !== ''
    || file_get_contents('php://input', length: 1) !== ''
    || !is_dir($root . '/storage')
    || is_file($root . '/storage/web-installed')
) {
    http_response_code(404);
    exit;
}
try {
    $verifyRoot = require $root . '/config/private-root.php';
    $root = $verifyRoot($root);
    require $root . '/vendor/autoload.php';
    $config = Config::load($root);
    if (!$config->production() || strtolower($_SERVER['HTTP_HOST'] ?? '') !== $config->authority) {
        http_response_code(404);
        exit;
    }
    $lock = fopen($root . '/storage/web-install.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
        http_response_code(409);
        exit;
    }
    try {
        clearstatcache();
        if (is_file($root . '/storage/web-installed')) {
            http_response_code(404);
            exit;
        }
        Setup::run($root);
        $marker = fopen($root . '/storage/web-installed', 'x');
        if ($marker === false) {
            throw new RuntimeException('Unable to lock installer.');
        }
        fclose($marker);
        echo 'Setup complete. Remove POINT_INSTALL_SECRET and public/install.php.';
    } finally {
        fclose($lock);
    }
} catch (Throwable) {
    error_log('Point Skeleton web installation failed.');
    http_response_code(503);
    echo 'Installation unavailable.';
}
