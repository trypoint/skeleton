<?php

declare(strict_types=1);

use App\Config;
use App\Module\Account;
use App\Security\RateLimiter;
use Point\App;
use Point\View\View;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

return static function (App $app, ContainerInterface $services, Config $config): void {
    $name = $config->get('APP_NAME', 'Welcome');
    $app->get('/', static fn (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface =>
        $services->get(View::class)->render($response->withHeader('Content-Type', 'text/html; charset=UTF-8'), 'welcome', [
            'title' => $name === 'Point Application' ? 'Welcome' : $name,
            'base' => $config->basePath,
        ]));
    if (!$config->production() && $config->flag('AUTH_ENABLED', false)) {
        $screens = [
            'login' => ['GET', 'POST'], 'register' => ['GET', 'POST'], 'dashboard' => ['GET'], 'logout' => ['POST'],
            'forgot-password' => ['GET', 'POST'], 'reset-password' => ['GET', 'POST'], 'verify-email' => ['GET', 'POST'],
        ];
        foreach ($screens as $screen => $methods) {
            $app->map($methods, '/' . $screen, static function (ServerRequestInterface $request) use ($config, $services, $screen): ResponseInterface {
                $account = new Account(
                    $config,
                    $services->get(PDO::class),
                    $services->get(View::class),
                    $services->get(RateLimiter::class)
                );
                return $account->dispatch($request, $screen);
            });
        }
    }
};
