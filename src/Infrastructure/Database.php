<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Config;
use App\Database\Schema\Schema;
use Closure;
use PDO;
use Pdo\Mysql;
use RuntimeException;
use Throwable;

final class Database
{
    public static function connect(Config $config): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if ($config->driver !== 'sqlite') {
            if (!extension_loaded('pdo_mysql')) {
                throw new RuntimeException('The PDO MySQL extension is required.');
            }
            $host = $config->get('DB_HOST', '127.0.0.1');
            $port = $config->integer('DB_PORT', 3306, 1, 65535);
            $options += [
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
                Mysql::ATTR_MULTI_STATEMENTS => false,
                Mysql::ATTR_FOUND_ROWS => true,
            ];
            $ca = $config->get('DB_SSL_CA');
            if ($ca !== '') {
                $options[Mysql::ATTR_SSL_CA] = $ca;
                $options[Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }
            return new PDO(
                "mysql:host=$host;port=$port;dbname={$config->database};charset=utf8mb4",
                $config->get('DB_USERNAME'),
                $config->get('DB_PASSWORD'),
                $options,
            );
        }

        $pdo = new PDO('sqlite:' . $config->database, options: $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        return $pdo;
    }

    public static function migrate(PDO $pdo, string $root, bool $itemsExample = false): void
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            self::migrateMysql($pdo, $root, $itemsExample);
            return;
        }

        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
            $record = static function (int $next) use ($pdo): void {
                $pdo->exec('PRAGMA user_version = ' . $next);
            };
            $schema = new Schema($pdo, false);
            self::apply($root . '/database/migrations', $version, $schema, $record);
            if ($itemsExample) {
                (require $root . '/examples/items/schema.php')($schema, false);
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $exception) {
            $pdo->exec('ROLLBACK');
            throw $exception;
        }
    }

    private static function migrateMysql(PDO $pdo, string $root, bool $itemsExample): void
    {
        $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $name = 'point:schema:' . substr(hash('sha256', $schema), 0, 40);
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 5)');
        $lock->execute([$name]);
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Database migration is locked.');
        }
        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS point_migrations (version INT PRIMARY KEY) ENGINE=InnoDB');
            // The optional legacy Items migrations (1 and 2) predate the core schema.
            $version = 2;
            $history = $pdo->query('SELECT version FROM point_migrations WHERE version >= 3 ORDER BY version');
            foreach ($history->fetchAll(PDO::FETCH_COLUMN) as $applied) {
                if ((int) $applied !== $version + 1) {
                    throw new RuntimeException('MySQL migration history has a gap.');
                }
                $version = (int) $applied;
            }
            $record = static function (int $next) use ($pdo): void {
                $pdo->prepare('INSERT INTO point_migrations (version) VALUES (?)')->execute([$next]);
            };
            $schema = new Schema($pdo, true);
            self::apply($root . '/database/mysql', $version, $schema, $record);
            if ($itemsExample) {
                (require $root . '/examples/items/schema.php')($schema, true);
            }
        } finally {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$name]);
        }
    }

    /** @param Closure(int): void $record */
    private static function apply(string $directory, int $version, Schema $schema, Closure $record): void
    {
        $files = glob($directory . '/*.php') ?: [];
        if ($files === []) {
            throw new RuntimeException('Migration files are unavailable.');
        }
        sort($files, SORT_STRING);
        foreach ($files as $file) {
            $next = (int) basename($file);
            if ($next <= $version) {
                continue;
            }
            if ($next !== $version + 1) {
                throw new RuntimeException('Migration sequence has a gap.');
            }
            $migration = require $file;
            if (!$migration instanceof Closure) {
                throw new RuntimeException('Migration must return a closure.');
            }
            $migration($schema);
            $record($next);
            $version = $next;
        }
    }
}
