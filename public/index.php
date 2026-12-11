<?php

declare(strict_types=1);

use App\Config;

ini_set('display_errors', '0');
try {
    $root = getenv('POINT_APP_ROOT') ?: dirname(__DIR__);
    $verifyRoot = require $root . '/config/private-root.php';
    $root = $verifyRoot($root);
    require $root . '/vendor/autoload.php';
    $config = Config::load($root);
    date_default_timezone_set($config->timezone);
    $bootstrap = require $root . '/config/bootstrap.php';
    $bootstrap($config)->run();
} catch (Throwable) {
    error_log('Point Skeleton bootstrap failed.');
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo 'Service unavailable.';
}
