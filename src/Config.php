<?php

declare(strict_types=1);

namespace App;

use Dotenv\Dotenv;
use Dotenv\Repository\Adapter\PutenvAdapter;
use Dotenv\Repository\RepositoryBuilder;
use InvalidArgumentException;

final readonly class Config
{
    public string $environment;
    public string $url;
    public string $origin;
    public string $basePath;
    public string $authority;
    public string $database;
    public string $driver;
    public string $timezone;

    /** @param array<string, string> $values */
    public function __construct(public string $root, private array $values)
    {
        $this->environment = $this->choice('APP_ENV', 'production', ['production', 'testing', 'development']);
        $this->url = rtrim($this->get('APP_URL', 'http://localhost:8080'), '/');
        $parts = parse_url($this->url);
        if (
            !is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || !in_array($parts['scheme'], ['http', 'https'], true)
            || !preg_match('/\A(?:[a-z0-9.-]+|\[::1\])\z/i', $parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
        ) {
            throw new InvalidArgumentException('Invalid APP_URL.');
        }
        $this->authority = strtolower($parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : ''));
        $this->origin = $parts['scheme'] . '://' . $this->authority;
        $this->basePath = $parts['path'] ?? '';
        if (
            !preg_match('~\A(?:/[a-zA-Z0-9_-]+)*\z~', $this->basePath)
            || ($this->production() && ($parts['scheme'] !== 'https' || $this->flag('APP_DEBUG', false)))
        ) {
            throw new InvalidArgumentException('Unsafe APP_URL or APP_DEBUG configuration.');
        }
        if (!preg_match('/\A[a-f0-9]{64}\z/', $this->get('APP_KEY'))) {
            throw new InvalidArgumentException('APP_KEY must contain 32 hex-encoded random bytes.');
        }
        $this->driver = $this->choice('DB_CONNECTION', 'sqlite', ['sqlite', 'mysql', 'mariadb']);
        if ($this->driver === 'sqlite') {
            $database = $this->get('DB_DATABASE', 'storage/database/app.sqlite');
            if (!preg_match('~\Astorage/database/[a-zA-Z0-9_-]+\.sqlite\z~', $database)) {
                throw new InvalidArgumentException('DB_DATABASE must name a SQLite file in storage/database.');
            }
            $this->database = $root . '/' . $database;
        } else {
            $database = $this->get('DB_DATABASE');
            $host = $this->get('DB_HOST', '127.0.0.1');
            $this->integer('DB_PORT', 3306, 1, 65535);
            if (
                !preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $database)
                || !preg_match('/\A[a-zA-Z0-9.-]{1,253}\z/', $host)
                || $this->get('DB_USERNAME') === ''
                || ($this->production() && !in_array($host, ['127.0.0.1', 'localhost'], true)
                    && $this->get('DB_SSL_CA') === '')
            ) {
                throw new InvalidArgumentException('Invalid MySQL database settings.');
            }
            $this->database = $database;
        }
        $this->timezone = $this->get('APP_TIMEZONE', 'UTC');
        new \DateTimeZone($this->timezone);
        foreach (['WEB_ENABLED', 'API_ENABLED', 'AUTH_ENABLED', 'API_DOCS_ENABLED', 'CORS_ENABLED', 'APP_DEBUG'] as $key) {
            $this->flag($key, false);
        }
        $this->integer('API_RATE_LIMIT', 60, 1, 10000);
        $this->flag('API_ITEMS_EXAMPLE', false);
        $this->integer('SESSION_LIFETIME', 120, 5, 1440);
        $this->choice('SESSION_SAME_SITE', 'lax', ['lax', 'strict']);
    }

    public static function load(string $root): self
    {
        return new self($root, self::environmentValues($root));
    }

    /** @return array<string, string> */
    public static function environmentValues(string $root): array
    {
        $repository = RepositoryBuilder::createWithDefaultAdapters()
            ->addReader(PutenvAdapter::class)->immutable()->make();
        $keys = array_keys(Dotenv::parse(file_get_contents($root . '/.env.example') ?: ''));
        $file = Dotenv::create($repository, $root)->safeLoad();
        $values = [];
        foreach ($keys as $key) {
            $value = $repository->get($key) ?? $file[$key] ?? null;
            if ($value !== null) {
                $values[$key] = $value;
            }
        }
        return $values;
    }

    public function itemsExample(): bool
    {
        return $this->flag('API_ENABLED', true) && $this->flag('API_ITEMS_EXAMPLE', false);
    }

    public function production(): bool
    {
        return $this->environment === 'production';
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->values[$key] ?? $default;
    }

    public function flag(string $key, bool $default): bool
    {
        return match ($this->get($key, $default ? 'true' : 'false')) {
            'true', '1' => true,
            'false', '0' => false,
            default => throw new InvalidArgumentException('Invalid boolean setting ' . $key),
        };
    }

    public function integer(string $key, int $default, int $min, int $max): int
    {
        $value = filter_var($this->get($key, (string) $default), FILTER_VALIDATE_INT);
        if ($value === false || $value < $min || $value > $max) {
            throw new InvalidArgumentException('Invalid integer setting ' . $key);
        }
        return $value;
    }

    /** @param list<string> $choices */
    public function choice(string $key, string $default, array $choices): string
    {
        $value = $this->get($key, $default);
        if (!in_array($value, $choices, true)) {
            throw new InvalidArgumentException('Invalid setting ' . $key);
        }
        return $value;
    }
}
