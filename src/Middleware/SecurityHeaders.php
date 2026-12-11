<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config;
use App\Http;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

final readonly class SecurityHeaders implements MiddlewareInterface
{
    public function __construct(private Config $config)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $id = bin2hex(random_bytes(16));
        $server = $request->getServerParams();
        try {
            $response = match (true) {
                strtolower($request->getHeaderLine('Host')) !== $this->config->authority
                    => Http::problem(400, 'Invalid host'),
                $this->config->production() && !in_array(strtolower((string) ($server['HTTPS'] ?? '')), ['on', '1'], true)
                    => Http::problem(400, 'HTTPS required'),
                (float) $request->getHeaderLine('Content-Length') > 16384
                    || ($request->getBody()->getSize() ?? 0) > 16384 => Http::problem(413, 'Request too large'),
                default => $handler->handle($request->withAttribute('request_id', $id)),
            };
        } catch (Throwable) {
            error_log('Point Skeleton request failed [' . $id . ']');
            $response = Http::problem(500, 'Internal Server Error');
        }
        $headers = [
            'Content-Security-Policy' => "default-src 'none'; style-src 'self'; img-src 'self'; "
                . "script-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Cache-Control' => 'no-store',
            'X-Request-Id' => $id,
        ];
        if ($this->config->production() && in_array(strtolower((string) ($server['HTTPS'] ?? '')), ['on', '1'], true)) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }
        return $response;
    }
}
