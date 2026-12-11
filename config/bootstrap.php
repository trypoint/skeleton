<?php

declare(strict_types=1);

use App\Config;
use App\Http;
use App\Infrastructure\Database;
use App\Middleware\SecurityHeaders;
use App\Module\Items;
use App\Security\RateLimiter;
use Point\App;
use Point\Factory\AppFactory;
use Point\View\View;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

return static function (Config $config, ?ContainerInterface $container = null): App {
    $definitions = [
        PDO::class => static fn (): PDO => Database::connect($config),
        View::class => static fn (): View => View::fromPaths($config->root . '/templates'),
        RateLimiter::class => static fn (ContainerInterface $c): RateLimiter => new RateLimiter($c->get(PDO::class)),
        Items::class => static fn (ContainerInterface $c): Items => new Items($c->get(PDO::class), $config->basePath),
    ];
    $app = $container === null ? AppFactory::create($definitions) : AppFactory::createFromContainer($container)->withDefaults(true);
    $services = $app->getContainer();
    $app->setBasePath($config->basePath);
    $app->add(new SecurityHeaders($config));
    if ($config->flag('WEB_ENABLED', true)) {
        (require $config->root . '/routes/web.php')($app, $services, $config);
    }
    if ($config->flag('API_ENABLED', true)) {
        (require $config->root . '/routes/api/v1.php')($app, $services, $config);
    }
    $app->add(static function (
        ServerRequestInterface $request,
        RequestHandlerInterface $next
    ): ResponseInterface {
        try {
            return $next->handle($request);
        } catch (\Point\Exception\HttpException $exception) {
            $response = Http::problem($exception->getCode(), $exception->getTitle());
            if ($exception instanceof \Point\Exception\HttpMethodNotAllowedException) {
                $response = $response->withHeader('Allow', $exception->getAllowedMethods());
            }
            return $response;
        }
    });
    return $app;
};
