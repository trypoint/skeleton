<?php

declare(strict_types=1);

use App\Config;
use App\Http;
use App\Module\Items;
use App\Security\RateLimiter;
use HttpSoft\Message\Response;
use Point\App;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

return static function (App $app, ContainerInterface $services, Config $config): void {
    $acceptsJson = static function (string $header): bool {
        if ($header === '') {
            return true;
        }
        $quality = [];
        foreach (explode(',', strtolower($header)) as $range) {
            [$type, $parameters] = array_pad(explode(';', trim($range), 2), 2, '');
            $q = preg_match('/(?:^|;)\s*q\s*=\s*([0-9.]+)/', $parameters, $matches) ? (float) $matches[1] : 1.0;
            $key = trim($type);
            $quality[$key] = max($quality[$key] ?? 0.0, $q);
        }
        return ($quality['application/json'] ?? $quality['application/*'] ?? $quality['*/*'] ?? 0.0) > 0;
    };
    $app->add(static function (
        ServerRequestInterface $request,
        RequestHandlerInterface $next
    ) use (
        $services,
        $config,
        $acceptsJson
    ): ResponseInterface {
        $path = $request->getUri()->getPath();
        if ($config->basePath !== '' && str_starts_with($path, $config->basePath . '/')) {
            $path = substr($path, strlen($config->basePath));
        }
        if (preg_match('~^/api(?:/|$)~', $path) !== 1) {
            return $next->handle($request);
        }
        $origin = $request->getHeaderLine('Origin');
        $origins = array_filter(array_map('trim', explode(',', $config->get('CORS_ALLOWED_ORIGINS'))));
        $allowed = $config->flag('CORS_ENABLED', false) && in_array($origin, $origins, true);
        $address = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        $limit = $config->integer('API_RATE_LIMIT', 60, 1, 10000);
        if (!$services->get(RateLimiter::class)->allow('api:' . $address, $limit)) {
            $response = Http::problem(429, 'Too Many Requests')->withHeader('Retry-After', '60');
        } elseif ($request->getMethod() === 'OPTIONS' && $request->hasHeader('Access-Control-Request-Method')) {
            $response = $allowed
                ? (new Response(204))
                    ->withHeader('Access-Control-Allow-Methods', 'GET, HEAD, POST, PUT, DELETE')
                    ->withHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type')
                : Http::problem(403, 'Origin not allowed');
        } elseif (!$acceptsJson($request->getHeaderLine('Accept'))) {
            $response = Http::problem(406, 'Expected JSON response');
        } else {
            $response = $next->handle($request);
        }
        $response = $response->withAddedHeader('Vary', 'Origin');
        return $allowed ? $response->withHeader('Access-Control-Allow-Origin', $origin) : $response;
    });
    $app->get('/api/v1', static fn (): ResponseInterface => Http::json(['version' => 1]));
    $app->get('/api/v1/health', static function () use ($services): ResponseInterface {
        $services->get(PDO::class)->query('SELECT 1 FROM items LIMIT 1');
        return Http::json(['status' => 'ok']);
    });
    $items = static fn (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $arguments
    ): ResponseInterface => $services->get(Items::class)($request, $response, $arguments);
    $app->map(['GET', 'POST'], '/api/v1/items', $items);
    $app->map(['GET', 'PUT', 'DELETE'], '/api/v1/items/{id:[1-9][0-9]*}', $items);
    if (!$config->production() && $config->flag('API_DOCS_ENABLED', false)) {
        $spec = static function () use ($config): ResponseInterface {
            $response = new Response();
            $response->getBody()->write(file_get_contents($config->root . '/docs/openapi.json') ?: '{}');
            return $response->withHeader('Content-Type', 'application/json');
        };
        $app->get('/api/openapi.json', $spec);
        $app->get('/api/docs', static fn (): ResponseInterface => (new Response(302))
            ->withHeader('Location', $config->basePath . '/api/openapi.json'));
    }
};
