<?php

declare(strict_types=1);

namespace Tests;

use App\Installer\Setup;
use App\Infrastructure\Database;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class SetupTest extends TestCase
{
    public function testSetupPreservesConfigurationAndDataWithoutPointInstaller(): void
    {
        $root = sys_get_temp_dir() . '/point-setup-' . bin2hex(random_bytes(12));
        mkdir($root . '/database/migrations', 0700, true);
        $source = dirname(__DIR__);
        copy($source . '/.env.example', $root . '/.env.example');
        copy($source . '/database/migrations/001.sql', $root . '/database/migrations/001.sql');

        try {
            self::assertFalse(class_exists(\Point\Installer\Installer::class));
            $config = Setup::run($root);
            self::assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $config->get('APP_KEY'));
            $original = file_get_contents($root . '/.env');
            $pdo = Database::connect($config);
            $pdo->prepare('INSERT INTO items (owner, name) VALUES (?, ?)')->execute(['fixture', 'preserved']);
            $pdo = null;
            self::assertSame($config->get('APP_KEY'), Setup::run($root)->get('APP_KEY'));
            self::assertSame($original, file_get_contents($root . '/.env'));
            $pdo = Database::connect($config);
            self::assertSame('preserved', $pdo->query('SELECT name FROM items')->fetchColumn());
            $pdo = null;
        } finally {
            $entries = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($entries as $entry) {
                $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
            }
            rmdir($root);
            unset($_SERVER['APP_KEY'], $_ENV['APP_KEY']);
        }
    }
}
