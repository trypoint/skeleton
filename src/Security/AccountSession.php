<?php

declare(strict_types=1);

namespace App\Security;

use App\Config;

final readonly class AccountSession
{
    public function __construct(private Config $config)
    {
    }

    public function start(): void
    {
        if (!in_array('argon2id', password_algos(), true)) {
            throw new \RuntimeException('Argon2id is required for account routes.');
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('POINTSESSION');
            $started = session_start([
                'save_handler' => 'files',
                'save_path' => $this->config->root . '/storage/sessions',
                'use_strict_mode' => 1,
                'use_only_cookies' => 1,
                'use_trans_sid' => 0,
                'cookie_httponly' => 1,
                'cookie_domain' => '',
                'cookie_secure' => str_starts_with($this->config->origin, 'https://'),
                'cookie_samesite' => $this->config->get('SESSION_SAME_SITE', 'lax'),
                'cookie_path' => $this->config->basePath . '/',
                'gc_maxlifetime' => $this->config->integer('SESSION_LIFETIME', 120, 5, 1440) * 60,
                'cache_limiter' => '',
            ]);
            if (!$started) {
                throw new \RuntimeException('Cannot start private session.');
            }
        }
        $now = time();
        $idle = $this->config->integer('SESSION_LIFETIME', 120, 5, 1440) * 60;
        if ($now - ($_SESSION['last'] ?? $now) >= $idle || $now - ($_SESSION['created'] ?? $now) >= 86400) {
            $this->forgetIdentity();
        }
        $_SESSION['created'] ??= $now;
        $_SESSION['last'] = $now;
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function forgetIdentity(): void
    {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('Unable to rotate session.');
        }
    }
}
