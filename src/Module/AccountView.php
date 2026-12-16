<?php

declare(strict_types=1);

namespace App\Module;

use App\Config;
use App\I18n\Translator;
use HttpSoft\Message\Response;
use Point\View\View;
use Psr\Http\Message\ResponseInterface;

final readonly class AccountView
{
    public function __construct(
        private Config $config,
        private View $view,
        private Translator $translator,
        private bool $explicitLocale
    ) {
    }

    public function codeForm(string $screen, string $message = '', int $status = 200): ResponseInterface
    {
        return $this->view->render(
            (new Response($status))->withHeader('Content-Type', 'text/html; charset=UTF-8')
                ->withHeader('Cache-Control', 'no-store'),
            'account-code',
            [
                'title' => $this->translator->text('auth.' . $screen . '-title'),
                'message' => $message,
                ...$this->viewData($screen),
            ],
        );
    }

    public function redirect(string $path): ResponseInterface
    {
        return (new Response(303))->withHeader('Location', $this->config->basePath . $path . $this->languageQuery());
    }

    public function languageQuery(): string
    {
        return $this->explicitLocale ? '?lang=' . $this->translator->locale : '';
    }

    public function render(string $screen, string $error = '', string $email = ''): ResponseInterface
    {
        return $this->view->render(
            (new Response($error === '' ? 200 : 422))->withHeader('Content-Type', 'text/html; charset=UTF-8'),
            'account',
            [
                'error' => $error,
                'email' => $email,
                ...$this->viewData($screen),
            ]
        );
    }

    /** @return array<string, mixed> */
    private function viewData(string $screen): array
    {
        return [
            'screen' => $screen,
            'csrf' => $_SESSION['csrf'],
            'base' => $this->config->basePath,
            'translator' => $this->translator,
            'locale' => $this->translator->locale,
            'languageQuery' => $this->languageQuery(),
            'direction' => $this->translator->direction,
            'documentTitle' => $this->translator->text('messages.app.title'),
        ];
    }
}
