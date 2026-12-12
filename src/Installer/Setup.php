<?php

declare(strict_types=1);

namespace App\Installer;

use App\Config;
use App\Infrastructure\Database;
use RuntimeException;

final class Setup
{
    public static function run(string $root): Config
    {
        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('PDO SQLite is required.');
        }

        $root = realpath($root) ?: throw new RuntimeException('Application directory is unavailable.');
        self::directory($root . '/storage');
        $lockPath = $root . '/storage/setup.lock';
        self::assertPrivateEntry($lockPath);
        $lock = fopen($lockPath, 'c');
        if ($lock === false) {
            throw new RuntimeException('Unable to acquire setup lock.');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Unable to acquire setup lock.');
            }
            foreach (['cache', 'database', 'logs', 'sessions', 'uploads'] as $directory) {
                self::directory($root . '/storage/' . $directory);
            }
            self::assertPrivateEntry($root . '/.env');
            $externalEnvironment = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? getenv('APP_ENV');
            if (!is_file($root . '/.env') && ($externalEnvironment === false || $externalEnvironment === 'development')) {
                self::writeDevelopmentEnvironment($root);
            }
            $config = Config::load($root);
            if ($config->driver === 'sqlite') {
                foreach (['', '-journal', '-wal', '-shm'] as $suffix) {
                    self::assertPrivateEntry($config->database . $suffix);
                }
            }
            Database::migrate(Database::connect($config), $root, $config->itemsExample());
            return $config;
        } finally {
            fclose($lock);
        }
    }

    private static function directory(string $path): void
    {
        self::assertPrivateEntry($path);
        if ((!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path)) || !is_writable($path)) {
            throw new RuntimeException('Private storage is unavailable.');
        }
    }

    private static function assertPrivateEntry(string $path): void
    {
        clearstatcache(true, $path);
        $canonical = realpath($path);
        $normalize = static fn (string $value): string => PHP_OS_FAMILY === 'Windows'
            ? strtolower(str_replace('\\', '/', $value))
            : $value;
        if (is_link($path) || ($canonical !== false && $normalize($canonical) !== $normalize($path))) {
            throw new RuntimeException('Setup paths must remain inside private storage.');
        }
    }

    private static function writeDevelopmentEnvironment(string $root): void
    {
        $example = file_get_contents($root . '/.env.example');
        if ($example === false) {
            throw new RuntimeException('Unable to read .env.example.');
        }
        $temporary = @tempnam($root, '.setup-');
        if ($temporary !== false && realpath(dirname($temporary)) !== $root) {
            unlink($temporary);
            $temporary = false;
        }
        if ($temporary === false) {
            throw new RuntimeException('Unable to prepare configuration.');
        }
        try {
            $data = preg_replace('/^APP_KEY=(?=\r?$)/m', 'APP_KEY=' . bin2hex(random_bytes(32)), $example, 1, $count);
            if (
                $data === null || $count !== 1
                || (PHP_OS_FAMILY !== 'Windows' && !chmod($temporary, 0600))
                || file_put_contents($temporary, $data) !== strlen($data)
                || !@link($temporary, $root . '/.env')
            ) {
                throw new RuntimeException('Unable to install .env without overwriting a file.');
            }
        } finally {
            unlink($temporary);
        }
    }
}
