<?php

declare(strict_types=1);

namespace App\Module;

use App\Config;
use App\Http;
use App\Infrastructure\Mail;
use App\Security\AccountTokens;
use App\Security\RateLimiter;
use HttpSoft\Message\Response;
use PDO;
use Point\View\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class Account
{
    public function __construct(
        private Config $config,
        private PDO $pdo,
        private View $view,
        private RateLimiter $limiter
    ) {
    }

    public function dispatch(ServerRequestInterface $request, string $screen): ResponseInterface
    {
        $this->startSession();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        if ($request->getMethod() === 'POST') {
            $data = $request->getParsedBody();
            $origin = $request->getHeaderLine('Origin');
            if (
                !is_array($data) || !is_string($data['csrf'] ?? null)
                || !hash_equals($_SESSION['csrf'], $data['csrf'])
                || ($origin !== '' && $origin !== $this->config->origin)
            ) {
                return Http::problem(403, 'Invalid form submission');
            }
            $type = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0]));
            if ($type !== 'application/x-www-form-urlencoded') {
                return Http::problem(415, 'Expected form data');
            }
            if ($screen === 'logout') {
                $this->forgetIdentity();
                return $this->redirect('/');
            }
            if (in_array($screen, ['verify-email', 'forgot-password', 'reset-password'], true)) {
                return $this->codes($request, $screen, $data);
            }
            return $this->credentials($request, $screen, $data);
        }
        if ($screen === 'dashboard') {
            $query = $this->pdo->prepare('SELECT email FROM users WHERE id = ? AND active = 1 AND session_version = ?');
            $query->execute([$_SESSION['user'] ?? '', $_SESSION['version'] ?? -1]);
            $email = $query->fetchColumn();
            if (!is_string($email)) {
                return $this->redirect('/login');
            }
            return $this->render('dashboard', email: $email);
        }
        return in_array($screen, ['verify-email', 'forgot-password', 'reset-password'], true)
            ? $this->codeForm($screen)
            : $this->render($screen);
    }

    /** @param array<mixed> $data */
    private function credentials(ServerRequestInterface $request, string $screen, array $data): ResponseInterface
    {
        $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $address = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->limiter->allow('auth:ip:' . $address, 15) || !$this->limiter->allow('auth:email:' . $email, 5)) {
            return Http::problem(429, 'Too Many Requests')->withHeader('Retry-After', '60');
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 1024) {
            return $this->render($screen, 'Unable to use those credentials.');
        }
        if ($screen === 'register') {
            if (mb_strlen($password) < 15) {
                return $this->render($screen, 'Use a password with at least 15 characters.');
            }
            $hash = password_hash($password, PASSWORD_ARGON2ID);
            $conflict = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? 'ON DUPLICATE KEY UPDATE email = email'
                : 'ON CONFLICT(email) DO NOTHING';
            $this->pdo->prepare('INSERT INTO users (id, email, password) VALUES (?, ?, ?) ' . $conflict)
                ->execute([bin2hex(random_bytes(16)), $email, $hash]);
            return $this->redirect('/login');
        }
        $query = $this->pdo->prepare('SELECT id, password, session_version, active FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();
        if ($user === false) {
            password_hash($password, PASSWORD_ARGON2ID);
            return $this->render('login', 'Unable to use those credentials.');
        }
        if (!password_verify($password, $user['password']) || (int) $user['active'] !== 1) {
            return $this->render('login', 'Unable to use those credentials.');
        }
        if (password_needs_rehash($user['password'], PASSWORD_ARGON2ID)) {
            $this->pdo->prepare('UPDATE users SET password = ? WHERE id = ? AND password = ?')
                ->execute([password_hash($password, PASSWORD_ARGON2ID), $user['id'], $user['password']]);
        }
        $this->forgetIdentity();
        $_SESSION['user'] = $user['id'];
        $_SESSION['version'] = $user['session_version'];
        return $this->redirect('/dashboard');
    }

    /** @param array<mixed> $data */
    private function codes(ServerRequestInterface $request, string $screen, array $data): ResponseInterface
    {
        $address = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->limiter->allow('account-code:ip:' . $address, 15)) {
            return Http::problem(429, 'Too Many Requests')->withHeader('Retry-After', '60');
        }
        $purpose = $screen === 'verify-email' ? 'verify' : 'reset';
        $tokens = new AccountTokens($this->pdo);
        if ($screen !== 'reset-password' && ($data['action'] ?? null) === 'request') {
            $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
            if (
                strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)
                && $this->limiter->allow('account-code:email:' . $email, 3)
            ) {
                $code = $tokens->issue($email, $purpose);
                if ($code !== null) {
                    try {
                        $route = $purpose === 'verify' ? 'verify-email' : 'reset-password';
                        $message = "Enter this code within 30 minutes at {$this->config->url}/$route:\n\n$code";
                        (new Mail($this->config))->send($email, 'Point Skeleton account code', $message);
                    } catch (\RuntimeException) {
                        error_log('Point Skeleton account mail delivery failed.');
                    }
                }
            }
            return $this->codeForm($screen, 'If the account is eligible, a code will be sent.');
        }
        if ($screen !== 'forgot-password' && ($data['action'] ?? null) === 'consume') {
            $code = is_string($data['code'] ?? null) ? $data['code'] : '';
            $password = is_string($data['password'] ?? null) ? $data['password'] : '';
            if ($tokens->consume($code, $purpose, $password)) {
                if ($purpose === 'reset') {
                    $this->forgetIdentity();
                }
                return $this->redirect('/login');
            }
            return $this->codeForm($screen, 'The code or new password could not be accepted.', 422);
        }
        return Http::problem(400, 'Invalid account action');
    }

    private function codeForm(string $screen, string $message = '', int $status = 200): ResponseInterface
    {
        $title = match ($screen) {
            'verify-email' => 'Verify email address',
            'forgot-password' => 'Request a password reset',
            default => 'Reset password',
        };
        return $this->view->render(
            (new Response($status))->withHeader('Content-Type', 'text/html; charset=UTF-8')
                ->withHeader('Cache-Control', 'no-store'),
            'account-code',
            ['title' => $title, 'message' => $message, 'screen' => $screen,
                'base' => $this->config->basePath, 'csrf' => $_SESSION['csrf']],
        );
    }

    private function startSession(): void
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
    }

    private function forgetIdentity(): void
    {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('Unable to rotate session.');
        }
    }

    private function redirect(string $path): ResponseInterface
    {
        return (new Response(303))->withHeader('Location', $this->config->basePath . $path);
    }

    private function render(string $screen, string $error = '', string $email = ''): ResponseInterface
    {
        return $this->view->render(
            (new Response($error === '' ? 200 : 422))->withHeader('Content-Type', 'text/html; charset=UTF-8'),
            'account',
            [
                'screen' => $screen,
                'csrf' => $_SESSION['csrf'],
                'base' => $this->config->basePath,
                'error' => $error,
                'email' => $email,
            ]
        );
    }
}
