<?php

declare(strict_types=1);

use App\Config;
use App\Infrastructure\Database;
use App\Examples\Items\Items;
use App\Security\AccountTokens;
use App\Security\RateLimiter;
use HttpSoft\Message\Response;
use HttpSoft\Message\ServerRequestFactory;
use HttpSoft\Message\StreamFactory;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$password = getenv('POINT_TEST_MYSQL_PASSWORD');
if ($password === false) {
    throw new RuntimeException('Use dedicated, disposable database credentials.');
}
$config = new Config($root, [
    'APP_ENV' => 'testing',
    'APP_KEY' => bin2hex(random_bytes(32)),
    'DB_CONNECTION' => $argv[2] ?? 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => $argv[1] ?? '',
    'DB_DATABASE' => 'point_scratch',
    'DB_USERNAME' => 'point_probe',
    'DB_PASSWORD' => $password,
]);
$db = Database::connect($config);
Database::migrate($db, $root);
Database::migrate($db, $root);
$version = $db->query('SELECT VERSION()')->fetchColumn();

$expect = static function (bool $test): void {
    if (!$test) {
        throw new RuntimeException('MySQL functional check failed.');
    }
};
$expect((int) $db->query('SELECT MAX(version) FROM point_migrations')->fetchColumn() === 5);
// Simulate damaged history without changing the actual migration records.
$db->exec('CREATE TEMPORARY TABLE point_migrations (version INT PRIMARY KEY) ENGINE=InnoDB');
try {
    $db->exec('INSERT INTO point_migrations VALUES (3), (5)');
    try {
        Database::migrate($db, $root);
        $expect(false);
    } catch (RuntimeException $exception) {
        $expect($exception->getMessage() === 'MySQL migration history has a gap.');
    }
    $db->exec('INSERT INTO point_migrations VALUES (1), (2), (4)');
    Database::migrate($db, $root);
} finally {
    $db->exec('DROP TEMPORARY TABLE point_migrations');
}
$expect((int) $db->query(
    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('items', 'api_tokens')"
)->fetchColumn() === 0);
Database::migrate($db, $root, true);
Database::migrate($db, $root, true);
try {
    $db->prepare('INSERT INTO recovery_tokens (digest, user_id, purpose, expires) VALUES (?, ?, ?, ?)')
        ->execute([bin2hex(random_bytes(32)), bin2hex(random_bytes(16)), 'reset', time() + 60]);
    $expect(false);
} catch (PDOException $exception) {
    $expect($exception->getCode() === '23000');
}
$limiter = new RateLimiter($db);
$bucket = 'mysql-verification-' . bin2hex(random_bytes(8));
$expect($limiter->allow($bucket, 2));
$expect($limiter->allow($bucket, 2));
$expect(!$limiter->allow($bucket, 2));

$token = bin2hex(random_bytes(32));
$db->prepare('INSERT INTO api_tokens (digest, owner, scope, expires) VALUES (?, ?, ?, ?)')
    ->execute([hash('sha256', $token), 'fixture', 'write', time() + 60]);
$create = static fn (string $method, string $path) => (new ServerRequestFactory())->createServerRequest($method, $path)
    ->withHeader('Authorization', 'Bearer ' . $token);
$items = new Items($db, '');
$request = $create('POST', '/api/v1/items')->withHeader('Content-Type', 'application/json')
    ->withBody((new StreamFactory())->createStream('{"name":"fixture"}'));
$created = $items($request, new Response(), []);
$expect($created->getStatusCode() === 201);
$listed = $items($create('GET', '/api/v1/items'), new Response(), []);
$expect($listed->getStatusCode() === 200 && str_contains((string) $listed->getBody(), 'fixture'));
$id = (string) json_decode((string) $created->getBody(), true, flags: JSON_THROW_ON_ERROR)['id'];
$request = $request->withMethod('PATCH');
$request->getBody()->rewind();
$expect($items($request, new Response(), ['id' => $id])->getStatusCode() === 200);

$delete = $create('DELETE', '/api/v1/items/' . $id);
$expect($items($delete, new Response(), ['id' => $id])->getStatusCode() === 204);
$expect($items($delete, new Response(), ['id' => $id])->getStatusCode() === 404);

$email = bin2hex(random_bytes(8)) . '@example.invalid';
$db->prepare('INSERT INTO users (id, email, password) VALUES (?, ?, ?)')
    ->execute([bin2hex(random_bytes(16)), $email, 'test']);
$codes = new AccountTokens($db);
$code = $codes->issue($email, 'verify');
$expect(is_string($code) && $codes->consume($code, 'verify') && !$codes->consume($code, 'verify'));
echo $config->driver . ' ' . $version . ' migrations, rate limiting, API CRUD and one-time codes passed.' . PHP_EOL;
