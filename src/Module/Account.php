<?php

declare(strict_types=1);

namespace App\Module;

use App\Config;
use App\Http;
use App\I18n\Translator;
use App\Infrastructure\Mail;
use App\Security\AccountTokens;
use App\Security\RateLimiter;
use App\Security\AccountSession;
use PDO;
use Point\View\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class Account
{
    private AccountSession $session;
    private AccountView $pages;
    private AccountMail $mail;

    public function __construct(
        private Config $config,
        private PDO $pdo,
        View $view,
        private RateLimiter $limiter,
        private Translator $translator,
        bool $explicitLocale = false
    ) {
        $this->session = new AccountSession($config);
        $this->pages = new AccountView($config, $view, $translator, $explicitLocale);
        $this->mail = new AccountMail($config, $translator, new Mail($config));
    }

    public function dispatch(ServerRequestInterface $request, string $screen): ResponseInterface
    {
        $this->session->start();
        if ($request->getMethod() === 'POST') {
            $data = $request->getParsedBody();
            $origin = $request->getHeaderLine('Origin');
            if (
                !is_array($data) || !is_string($data['csrf'] ?? null)
                || !hash_equals($_SESSION['csrf'], $data['csrf'])
                || ($origin !== '' && $origin !== $this->config->origin)
            ) {
                return Http::problem(403, $this->translator->text('auth.invalid-form'));
            }
            $type = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0]));
            if ($type !== 'application/x-www-form-urlencoded') {
                return Http::problem(415, $this->translator->text('auth.expected-form'));
            }
            if ($screen === 'logout') {
                $this->session->forgetIdentity();
                return $this->pages->redirect('/');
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
                return $this->pages->redirect('/login');
            }
            return $this->pages->render('dashboard', email: $email);
        }
        return in_array($screen, ['verify-email', 'forgot-password', 'reset-password'], true)
            ? $this->pages->codeForm($screen)
            : $this->pages->render($screen);
    }

    /** @param array<mixed> $data */
    private function credentials(ServerRequestInterface $request, string $screen, array $data): ResponseInterface
    {
        $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $address = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->limiter->allow('auth:ip:' . $address, 15) || !$this->limiter->allow('auth:email:' . $email, 5)) {
            return Http::problem(429, $this->translator->text('auth.too-many-requests'))->withHeader('Retry-After', '60');
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 1024) {
            return $this->pages->render($screen, $this->translator->text('auth.invalid-credentials'));
        }
        if ($screen === 'register') {
            if (mb_strlen($password) < 15) {
                return $this->pages->render($screen, $this->translator->text('auth.short-password', ['min' => 15]));
            }
            $hash = password_hash($password, PASSWORD_ARGON2ID);
            $conflict = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? 'ON DUPLICATE KEY UPDATE email = email'
                : 'ON CONFLICT(email) DO NOTHING';
            $this->pdo->prepare('INSERT INTO users (id, email, password) VALUES (?, ?, ?) ' . $conflict)
                ->execute([bin2hex(random_bytes(16)), $email, $hash]);
            return $this->pages->redirect('/login');
        }
        $query = $this->pdo->prepare('SELECT id, password, session_version, active FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();
        if ($user === false) {
            password_hash($password, PASSWORD_ARGON2ID);
            return $this->pages->render('login', $this->translator->text('auth.invalid-credentials'));
        }
        if (!password_verify($password, $user['password']) || (int) $user['active'] !== 1) {
            return $this->pages->render('login', $this->translator->text('auth.invalid-credentials'));
        }
        if (password_needs_rehash($user['password'], PASSWORD_ARGON2ID)) {
            $this->pdo->prepare('UPDATE users SET password = ? WHERE id = ? AND password = ?')
                ->execute([password_hash($password, PASSWORD_ARGON2ID), $user['id'], $user['password']]);
        }
        $this->session->forgetIdentity();
        $_SESSION['user'] = $user['id'];
        $_SESSION['version'] = $user['session_version'];
        return $this->pages->redirect('/dashboard');
    }

    /** @param array<mixed> $data */
    private function codes(ServerRequestInterface $request, string $screen, array $data): ResponseInterface
    {
        $address = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->limiter->allow('account-code:ip:' . $address, 15)) {
            return Http::problem(429, $this->translator->text('auth.too-many-requests'))->withHeader('Retry-After', '60');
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
                    $this->mail->sendCode($email, $purpose, $code, $this->pages->languageQuery());
                }
            }
            return $this->pages->codeForm($screen, $this->translator->text('auth.code-requested'));
        }
        if ($screen !== 'forgot-password' && ($data['action'] ?? null) === 'consume') {
            $code = is_string($data['code'] ?? null) ? $data['code'] : '';
            $password = is_string($data['password'] ?? null) ? $data['password'] : '';
            if ($tokens->consume($code, $purpose, $password)) {
                if ($purpose === 'reset') {
                    $this->session->forgetIdentity();
                }
                return $this->pages->redirect('/login');
            }
            return $this->pages->codeForm($screen, $this->translator->text('auth.code-rejected'), 422);
        }
        return Http::problem(400, $this->translator->text('auth.invalid-action'));
    }
}
