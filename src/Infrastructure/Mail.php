<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Config;
use RuntimeException;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final readonly class Mail
{
    public function __construct(private Config $config)
    {
    }

    public function send(string $recipient, string $subject, string $message): void
    {
        $dsn = $this->config->get('MAIL_DSN');
        $sender = $this->config->get('MAIL_FROM_ADDRESS');
        if ($dsn === '' || $sender === '') {
            throw new RuntimeException('Mail transport is unavailable.');
        }
        try {
            $email = (new Email())->from(new Address($sender))->to(new Address($recipient))
                ->subject($subject)->text($message);
            if ($dsn === 'log' && !$this->config->production()) {
                error_log('Point Skeleton development mail accepted.');
                return;
            }
            if (!preg_match('~\A(?:smtp|smtps)://~', $dsn)) {
                throw new RuntimeException('Invalid mail transport.');
            }
            (new Mailer(Transport::fromDsn($dsn)))->send($email);
        } catch (\Throwable) {
            throw new RuntimeException('Mail delivery failed.');
        }
    }
}
