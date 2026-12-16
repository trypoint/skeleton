<?php

declare(strict_types=1);

namespace App\Module;

use App\Config;
use App\I18n\Translator;
use App\Infrastructure\Mail;

final readonly class AccountMail
{
    public function __construct(
        private Config $config,
        private Translator $translator,
        private Mail $mail
    ) {
    }

    public function sendCode(string $email, string $purpose, string $code, string $languageQuery): void
    {
        try {
            $route = $purpose === 'verify' ? 'verify-email' : 'reset-password';
            $message = $this->translator->text('mail.account-code-body', [
                'url' => $this->config->url . '/' . $route . $languageQuery,
                'code' => $code,
            ]);
            $this->mail->send(
                $email,
                $this->translator->text('mail.account-code-subject'),
                $message
            );
        } catch (\RuntimeException) {
            error_log('Point Skeleton account mail delivery failed.');
        }
    }
}
