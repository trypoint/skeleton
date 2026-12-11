<?php

declare(strict_types=1);

use App\Config;
use App\Http;
use App\Infrastructure\Database;
use App\Module\Items;
use App\Security\RateLimiter;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequestFactory;
use Point\Container\DiContainerFactory;
use Point\Factory\AppFactory;
use Point\View\View;
use Psr\Http\Message\ResponseInterface;

$started = hrtime(true);
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$mode = $argv[1] ?? 'skeleton';
if ($mode === 'slim') {
    $reference = $argv[2] ?? throw new RuntimeException('Pass a Slim reference vendor autoloader.');
    require $reference;
}
$autoloadMs = (hrtime(true) - $started) / 1e6;
$db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
Database::migrate($db, $root);
$config = new Config($root, [
    'APP_ENV' => 'testing', 'APP_KEY' => bin2hex(random_bytes(32)), 'API_RATE_LIMIT' => '10000',
]);
$view = View::fromPaths($root . '/templates');
$started = hrtime(true);
if ($mode === 'skeleton') {
    $container = (new DiContainerFactory())->createContainer([
        PDO::class => $db,
        View::class => $view,
        RateLimiter::class => new RateLimiter($db),
        Items::class => new Items($db, ''),
    ]);
    $app = (require $root . '/config/bootstrap.php')($config, $container);
} elseif ($mode === 'point' || $mode === 'slim') {
    $app = $mode === 'point' ? AppFactory::create() : \Slim\Factory\AppFactory::create(new ResponseFactory());
    $app->get('/', static fn (): ResponseInterface => $view->render(
        (new ResponseFactory())->createResponse(),
        'welcome',
        ['title' => 'Point Application', 'base' => ''],
    ));
    $app->get('/api/v1', static fn (): ResponseInterface => Http::json(['version' => 1]));
    $app->get('/api/v1/health', static function () use ($db): ResponseInterface {
        $db->query('SELECT 1 FROM items LIMIT 1');
        return Http::json(['status' => 'ok']);
    });
} else {
    throw new RuntimeException('Use skeleton, point or slim.');
}
$bootstrapMs = (hrtime(true) - $started) / 1e6;
$timings = [];
foreach (['html' => '/', 'json' => '/api/v1', 'sqlite' => '/api/v1/health'] as $name => $path) {
    $request = (new ServerRequestFactory())->createServerRequest('GET', 'http://localhost:8080' . $path);
    $samples = [];
    for ($i = 0; $i <= 200; $i++) {
        $started = hrtime(true);
        $response = $app->handle($request);
        $body = (string) $response->getBody();
        if ($response->getStatusCode() !== 200 || $body === '') {
            throw new RuntimeException('Unexpected benchmark response.');
        }
        if ($i > 0) {
            $samples[] = (hrtime(true) - $started) / 1e6;
        }
    }
    sort($samples);
    $timings[$name] = ['median_ms' => ($samples[99] + $samples[100]) / 2, 'p95_ms' => $samples[189]];
}
echo json_encode([
    'mode' => $mode,
    'php' => PHP_VERSION,
    'autoload_ms' => $autoloadMs,
    'application_bootstrap_ms' => $bootstrapMs,
    'peak_php_bytes' => memory_get_peak_usage(false),
    'dispatch' => $timings,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
