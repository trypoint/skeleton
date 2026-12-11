<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Database;
use App\Security\AccountTokens;
use PDO;
use PHPUnit\Framework\TestCase;

final class AccountTokensTest extends TestCase
{
    public function testTwoParallelResetsCanOnlyChangeThePasswordOnce(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'point-reset-');
        self::assertIsString($path);
        $database = new PDO('sqlite:' . $path);
        Database::migrate($database, dirname(__DIR__));
        $database->exec("INSERT INTO users (id, email, password) VALUES ('fixture', 'test@example.invalid', 'old')");
        $tokens = new AccountTokens($database);
        $processes = [];
        $fixture = <<<'PHP'
require $argv[1];
$pdo = new PDO('sqlite:' . $argv[2]);
$pdo->exec('PRAGMA busy_timeout = 5000');
fwrite(STDOUT, "ready\n");
fgets(STDIN);
$result = (new App\Security\AccountTokens($pdo))->consume($argv[3], 'reset', 'temporary test password');
echo $result ? "changed\n" : "denied\n";
PHP;
        try {
            for ($i = 0; $i < 2; $i++) {
                $code = $tokens->issue('test@example.invalid', 'reset');
                self::assertIsString($code);
                $child = proc_open(
                    [PHP_BINARY, '-r', $fixture, dirname(__DIR__) . '/vendor/autoload.php', $path, $code],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                    $pipes,
                );
                self::assertIsResource($child);
                $processes[] = [$child, $pipes];
                stream_set_timeout($pipes[1], 10);
                self::assertSame("ready\n", fgets($pipes[1]));
            }
            foreach ($processes as [, $pipes]) {
                fwrite($pipes[0], "\n");
            }
            $results = [];
            foreach ($processes as [, $pipes]) {
                $results[] = fgets($pipes[1]);
            }
            sort($results);
            self::assertSame(["changed\n", "denied\n"], $results);
            self::assertSame(1, (int) $database->query('SELECT session_version FROM users')->fetchColumn());
        } finally {
            foreach ($processes as [$child, $pipes]) {
                foreach ($pipes as $pipe) {
                    fclose($pipe);
                }
                proc_close($child);
            }
            unset($tokens, $database);
            unlink($path);
        }
    }

    public function testCodesAreHashedPurposeBoundExpiringAndSingleUse(): void
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        Database::migrate($pdo, dirname(__DIR__));
        $pdo->prepare('INSERT INTO users (id, email, password) VALUES (?, ?, ?)')
            ->execute(['test', 'test@example.invalid', 'old']);
        $tokens = new AccountTokens($pdo);
        self::assertNull($tokens->issue('missing@example.invalid', 'reset'));
        $verify = $tokens->issue('test@example.invalid', 'verify');
        self::assertIsString($verify);
        self::assertSame(hash('sha256', $verify), $pdo->query('SELECT digest FROM recovery_tokens')->fetchColumn());
        self::assertFalse($tokens->consume($verify, 'reset', 'valid example test password'));
        self::assertTrue($tokens->consume($verify, 'verify'));
        self::assertFalse($tokens->consume($verify, 'verify'));
        self::assertSame(1, (int) $pdo->query('SELECT verified FROM users')->fetchColumn());

        $expired = $tokens->issue('test@example.invalid', 'reset');
        self::assertIsString($expired);
        $pdo->exec('UPDATE recovery_tokens SET expires = 0');
        self::assertFalse($tokens->consume($expired, 'reset', 'valid example test password'));
        $reset = $tokens->issue('test@example.invalid', 'reset');
        $other = $tokens->issue('test@example.invalid', 'reset');
        self::assertIsString($reset);
        self::assertIsString($other);
        self::assertFalse($tokens->consume($reset, 'reset', 'short'));
        self::assertTrue($tokens->consume($reset, 'reset', 'valid example test password'));
        self::assertFalse($tokens->consume($other, 'reset', 'another example test password'));
        $row = $pdo->query('SELECT password, session_version FROM users')->fetch();
        self::assertSame(1, (int) $row['session_version']);
        self::assertTrue(password_verify('valid example test password', $row['password']));
    }
}
