<?php

declare(strict_types=1);

use App\Config;
use App\I18n\Catalog;
use App\I18n\Translator;
use App\Module\Account;
use App\Security\RateLimiter;
use Point\App;
use Point\View\View;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

return static function (App $app, ContainerInterface $services, Config $config): void {
    $catalog = new Catalog($config->root . '/lang', $config->get('APP_LOCALE', 'en'));
    $translation = static function (ServerRequestInterface $request) use ($catalog): Translator {
        $preferred = $request->getQueryParams()['lang'] ?? '';
        return $catalog->translator(
            $request->getHeaderLine('Accept-Language'),
            is_string($preferred) ? $preferred : ''
        );
    };
    $localized = static fn (ResponseInterface $response, Translator $translator): ResponseInterface => $response
        ->withHeader('Content-Language', $translator->locale)
        ->withAddedHeader('Vary', 'Accept-Language');
    $app->get('/', static function (
        ServerRequestInterface $request,
        ResponseInterface $response,
    ) use (
        $services,
        $config,
        $translation,
        $localized
    ): ResponseInterface {
        $translator = $translation($request);
        $name = $config->get('APP_NAME');
        $response = $localized($response->withHeader('Content-Type', 'text/html; charset=UTF-8'), $translator);
        return $services->get(View::class)->render($response, 'welcome', [
            'title' => in_array($name, ['', 'Welcome', 'Point Application'], true)
                ? $translator->text('messages.welcome.title') : $name,
            'documentTitle' => $translator->text('messages.app.title'),
            'message' => $translator->text('messages.welcome.message'),
            'locale' => $translator->locale,
            'direction' => $translator->direction,
            'base' => $config->basePath,
        ]);
    });
    if (!$config->production() && $config->flag('AUTH_ENABLED', false)) {
        $screens = [
            'login' => ['GET', 'POST'], 'register' => ['GET', 'POST'], 'dashboard' => ['GET'], 'logout' => ['POST'],
            'forgot-password' => ['GET', 'POST'], 'reset-password' => ['GET', 'POST'], 'verify-email' => ['GET', 'POST'],
        ];
        foreach ($screens as $screen => $methods) {
            $app->map($methods, '/' . $screen, static function (ServerRequestInterface $request) use (
                $config,
                $services,
                $screen,
                $translation,
                $localized
            ): ResponseInterface {
                $translator = $translation($request);
                $lang = $request->getQueryParams()['lang'] ?? null;
                $account = new Account(
                    $config,
                    $services->get(PDO::class),
                    $services->get(View::class),
                    $services->get(RateLimiter::class),
                    $translator,
                    is_string($lang) && strtolower($lang) === $translator->locale
                );
                return $localized($account->dispatch($request, $screen), $translator);
            });
        }
    }
};
