<?php

declare(strict_types=1);

use App\Config;
use App\Installer\Setup;
use Point\Installer\Adapter\Web;
use Point\Installer\Capability;
use Point\Installer\Filesystem\FileLock;
use Point\Installer\Filesystem\FileState;
use Point\Installer\Filesystem\PrivateDirectory;
use Point\Installer\InstallationContext;
use Point\Installer\Installer;
use Point\Installer\Security\AttemptLimiter;
use Point\Installer\Security\ExpiringSecret;
use Point\Installer\Step;

ini_set('display_errors', '0');
header('Cache-Control: no-store');
try {
    if (!in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['1', 'on'], true)) {
        http_response_code(404);
        return;
    }
    $candidate = getenv('POINT_APP_ROOT') ?: dirname(__DIR__);
    $check = require $candidate . '/config/private-root.php';
    $private = $check($candidate);
    $loader = require $private . '/vendor/autoload.php';
    if (is_dir($private . '/optional/point-installer/src')) {
        $loader->addPsr4('Point\\Installer\\', $private . '/optional/point-installer/src');
    }
    $root = new PrivateDirectory($private, [__DIR__, $_SERVER['DOCUMENT_ROOT'] ?? '']);
    $authorization = ExpiringSecret::fromFile($root);
    if (!$authorization->available() || file_exists($root->path('storage/web-installed'))) {
        http_response_code(404);
        return;
    }
    $root->path('.env');
    if (!is_file($root->path('.env'))) {
        http_response_code(404);
        return;
    }
    $config = Config::load($private);
    if (!$config->production() || strtolower($_SERVER['HTTP_HOST'] ?? '') !== $config->authority) {
        http_response_code(404);
        return;
    }
    $state = new PrivateDirectory($root->directory('storage/browser-setup'));
    $installer = new Installer(
        new FileLock($state),
        new FileState($state),
        [Capability::php(), Capability::pdo($config->driver === 'sqlite' ? 'sqlite' : 'mysql')],
        [new Step('skeleton-setup', true, static function () use ($private): void {
            Setup::run($private);
        })],
        static function () use ($config): void {
            \App\Infrastructure\Database::connect($config)->query('SELECT 1 FROM rate_limits LIMIT 1');
        },
    );
    $web = new Web(
        $installer,
        new InstallationContext($root),
        $authorization,
        new AttemptLimiter(new PrivateDirectory($root->directory('storage/browser-setup/attempts'))),
        $config->authority,
    );
    $web->serve(isset($_SERVER['HTTP_AUTHORIZATION']));
} catch (Throwable) {
    http_response_code(503);
    echo 'Installation unavailable.';
}
