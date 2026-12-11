<?php

declare(strict_types=1);

namespace App;

use HttpSoft\Message\Response;
use Psr\Http\Message\ResponseInterface;

final class Http
{
    /** @param array<string,mixed> $payload */
    public static function json(array $payload, int $status = 200, string $type = 'application/json'): ResponseInterface
    {
        $response = new Response($status);
        $response->getBody()->write(json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
        return $response->withHeader('Content-Type', $type);
    }

    public static function problem(int $status, string $title): ResponseInterface
    {
        return self::json(['type' => 'about:blank', 'title' => $title, 'status' => $status], $status, 'application/problem+json');
    }
}
