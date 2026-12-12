<?php

declare(strict_types=1);

use App\Config;
use App\Examples\Items\Items;
use Point\App;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

return static function (App $app, ContainerInterface $services, Config $config): void {
    /** @param array<string, string> $arguments */
    $items = static fn (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $arguments,
    ): ResponseInterface => (new Items($services->get(PDO::class), $config->basePath))($request, $response, $arguments);
    $app->map(['GET', 'POST'], '/api/v1/items', $items);
    $app->map(['GET', 'PUT', 'DELETE'], '/api/v1/items/{id:[1-9][0-9]*}', $items);
};
