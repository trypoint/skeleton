<?php

declare(strict_types=1);

namespace Tests;

use App\Config;
use App\I18n\Catalog;
use App\I18n\PluralRules;
use App\I18n\Translator;
use App\Security\RateLimiter;
use InvalidArgumentException;
use PDO;
use Point\Container\DiContainerFactory;
use Point\View\View;
use App\Infrastructure\Database;
use HttpSoft\Message\ServerRequestFactory;
use HttpSoft\Message\StreamFactory;
use PHPUnit\Framework\TestCase;
use Point\App as PointApplication;
use Psr\Http\Message\ResponseInterface;

final class ApplicationTest extends TestCase
{
    private string $root;
    private string $directory;
    private PointApplication $app;
    private PDO $db;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__);
        $this->directory = sys_get_temp_dir() . '/point-test-' . bin2hex(random_bytes(8));
        mkdir($this->directory . '/storage/database', 0700, true);
        $test = $this->config($this->directory);
        $this->db = Database::connect($test);
        Database::migrate($this->db, $this->root);
        $bootstrap = require $this->root . '/config/bootstrap.php';
        $this->app = $bootstrap($this->config($this->root), $this->container());
    }

    protected function tearDown(): void
    {
        unset($this->app, $this->db);
        gc_collect_cycles();
        unlink($this->directory . '/storage/database/app.sqlite');
        rmdir($this->directory . '/storage/database');
        rmdir($this->directory . '/storage');
        rmdir($this->directory);
    }

    public function testWebAndHealth(): void
    {
        $web = $this->request('GET', '/');
        self::assertSame(200, $web->getStatusCode());
        self::assertStringContainsString('&lt;Point&gt;', (string) $web->getBody());
        self::assertSame('en', $web->getHeaderLine('Content-Language'));
        self::assertSame('Accept-Language', $web->getHeaderLine('Vary'));
        self::assertSame('nosniff', $web->getHeaderLine('X-Content-Type-Options'));
        self::assertSame(200, $this->request('GET', '/api/v1/health')->getStatusCode());
        self::assertSame(404, $this->request('GET', '/api/v1/items')->getStatusCode());
        self::assertSame(0, (int) $this->db->query(
            "SELECT count(*) FROM sqlite_master WHERE name IN ('items', 'api_tokens')"
        )->fetchColumn());
        self::assertSame(400, $this->request('GET', '/', host: 'other.example')->getStatusCode());
    }

    public function testScopedItemMutationAndOwnership(): void
    {
        $this->enableItemsExample();
        $write = $this->token('first', 'write');
        $read = $this->token('second', 'read');
        self::assertSame(401, $this->request('GET', '/api/v1/items')->getStatusCode());
        self::assertSame(403, $this->request('POST', '/api/v1/items', $read, '{"name":"test"}')->getStatusCode());
        $item = $this->request('POST', '/api/v1/items', $write, '{"name":"example"}');
        self::assertSame(201, $item->getStatusCode());
        $path = $item->getHeaderLine('Location');
        self::assertSame(200, $this->request('GET', $path, $write)->getStatusCode());
        self::assertSame(404, $this->request('GET', $path, $read)->getStatusCode());
        self::assertSame(204, $this->request('DELETE', $path, $write)->getStatusCode());
    }

    public function testWildcardRespectsExplicitWeights(): void
    {
        $catalog = new Catalog($this->root . '/lang', 'en');
        self::assertSame('ro', $catalog->translator('en;q=0.1, *;q=1')->locale);
        self::assertSame('ro', $catalog->translator('*;q=1, en;q=0, ro;q=0.5')->locale);
    }

    public function testMissingRequiredMessagesAndIncompletePluralsFailValidation(): void
    {
        $dir = $this->directory . '/en';
        mkdir($dir);
        try {
            copy($this->root . '/lang/en/locale.json', $dir . '/locale.json');
            file_put_contents($dir . '/messages.json', '{"items":{"one":"Hello","other":"Hello {name}"}}');
            $errors = (new Catalog($this->directory, 'en'))->check()['errors'];
            self::assertContains('en: missing or invalid required message mail.account-code-body.', $errors);
            self::assertContains('en: incompatible message or placeholders for messages.items.', $errors);
        } finally {
            unlink($dir . '/messages.json');
            unlink($dir . '/locale.json');
            rmdir($dir);
        }
    }

    public function testIntegerPluralizationUsesTheLocaleOfTheMessage(): void
    {
        $rules = new PluralRules($this->root . '/lang/_cardinals.json');
        $translator = new Translator('ro', 'ltr', [
            'ro' => ['messages.results' => [
                'one' => '{count} rezultat',
                'few' => '{count} rezultate',
                'other' => '{count} de rezultate',
            ]],
            'en' => ['messages.fallback' => ['one' => '{count} result', 'other' => '{count} results']],
        ], $rules);

        self::assertSame('1 rezultat', $translator->plural('messages.results', 1));
        self::assertSame('2 rezultate', $translator->plural('messages.results', 2));
        self::assertSame('20 de rezultate', $translator->plural('messages.results', 20));
        self::assertSame('0 results', $translator->plural('messages.fallback', 0));
        self::assertSame('two', $rules->category('ar', 2));
        self::assertSame('other', $rules->category('ja', 1));
    }

    public function testExpiredAndRevokedTokensAndUnknownPropertiesAreRejected(): void
    {
        $this->enableItemsExample();
        $expired = $this->token('fixture', 'write');
        $this->db->prepare('UPDATE api_tokens SET expires = 0 WHERE digest = ?')
            ->execute([hash('sha256', $expired)]);
        self::assertSame(401, $this->request('GET', '/api/v1/items', $expired)->getStatusCode());

        $token = $this->token('fixture', 'write');
        $response = $this->request('POST', '/api/v1/items', $token, '{"name":"example","owner":"other"}');
        self::assertSame(422, $response->getStatusCode());
        self::assertSame(0, $this->db->query('SELECT COUNT(*) FROM items')->fetchColumn());

        $this->db->prepare('DELETE FROM api_tokens WHERE digest = ?')->execute([hash('sha256', $token)]);
        self::assertSame(401, $this->request('GET', '/api/v1/items', $token)->getStatusCode());
    }

    public function testProductionIgnoresForwardedHttpsAndSetsSecurityHeaders(): void
    {
        $config = new Config($this->root, [
            'APP_ENV' => 'production', 'APP_URL' => 'https://test.example', 'APP_KEY' => str_repeat('a', 64),
            'AUTH_ENABLED' => 'true',
        ]);
        $bootstrap = require $this->root . '/config/bootstrap.php';
        $app = $bootstrap($config, $this->container());
        $factory = new ServerRequestFactory();
        $forwarded = $factory->createServerRequest('GET', 'http://test.example/')
            ->withHeader('X-Forwarded-Proto', 'https');
        self::assertSame(400, $app->handle($forwarded)->getStatusCode());

        $native = $factory->createServerRequest('GET', 'https://test.example/login', ['HTTPS' => 'on']);
        $response = $app->handle($native);
        self::assertSame(404, $response->getStatusCode());
        self::assertSame('max-age=31536000', $response->getHeaderLine('Strict-Transport-Security'));
        self::assertStringContainsString("frame-ancestors 'none'", $response->getHeaderLine('Content-Security-Policy'));
    }

    public function testProductionRejectsHttpConfiguration(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Config($this->root, ['APP_ENV' => 'production', 'APP_KEY' => str_repeat('a', 64)]);
    }

    public function testApiNegotiationAndRejectedPreflight(): void
    {
        $factory = new ServerRequestFactory();
        $request = $factory->createServerRequest('GET', 'http://localhost:8080/api/v1')
            ->withHeader('Accept', '*/*, application/json;q=0');
        self::assertSame(406, $this->app->handle($request)->getStatusCode());
        $request = $factory->createServerRequest('OPTIONS', 'http://localhost:8080/api/v1')
            ->withHeader('Origin', 'https://other.example')
            ->withHeader('Access-Control-Request-Method', 'POST');
        self::assertSame(403, $this->app->handle($request)->getStatusCode());
    }

    public function testMigrationFailureRollsBackSchemaAndVersion(): void
    {
        $directory = $this->directory . '/database/migrations';
        mkdir($directory, 0700, true);
        file_put_contents($directory . '/002.php', <<<'PHP'
            <?php

            use App\Database\Schema\Blueprint;
            use App\Database\Schema\Schema;

            return static function (Schema $schema): void {
                $schema->create('temporary_record', static fn (Blueprint $table) => $table->id());
                $schema->create('users', static fn (Blueprint $table) => $table->id());
            };
            PHP);
        try {
            Database::migrate($this->db, $this->directory);
            self::fail('Invalid migration unexpectedly succeeded.');
        } catch (\PDOException) {
            self::assertSame(1, (int) $this->db->query('PRAGMA user_version')->fetchColumn());
            self::assertFalse($this->db->query("SELECT name FROM sqlite_master WHERE name = 'temporary_record'")
                ->fetchColumn());
        } finally {
            unlink($directory . '/002.php');
            rmdir($directory);
            rmdir(dirname($directory));
        }
    }

    public function testSubdirectoryCorsAndRateLimit(): void
    {
        $config = new Config($this->root, [
            'APP_ENV' => 'testing',
            'APP_KEY' => str_repeat('a', 64),
            'APP_URL' => 'http://localhost:8080/demo',
            'CORS_ENABLED' => 'true',
            'CORS_ALLOWED_ORIGINS' => 'https://allowed.example',
            'API_RATE_LIMIT' => '1',
        ]);
        $bootstrap = require $this->root . '/config/bootstrap.php';
        $app = $bootstrap($config, $this->container());
        $request = (new ServerRequestFactory())->createServerRequest('GET', 'http://localhost:8080/demo/api/v1')
            ->withHeader('Origin', 'https://allowed.example');
        $response = $app->handle($request);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('https://allowed.example', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertContains(429, [
            $app->handle($request)->getStatusCode(),
            $app->handle($request)->getStatusCode(),
        ]);
    }

    private function container(): \Psr\Container\ContainerInterface
    {
        return (new DiContainerFactory())->createContainer([
            PDO::class => $this->db,
            View::class => View::fromPaths($this->root . '/templates'),
            RateLimiter::class => new RateLimiter($this->db),
        ]);
    }

    private function enableItemsExample(): void
    {
        Database::migrate($this->db, $this->root, true);
        Database::migrate($this->db, $this->root, true);
        $bootstrap = require $this->root . '/config/bootstrap.php';
        $this->app = $bootstrap($this->config($this->root, true), $this->container());
    }

    private function config(string $root, bool $itemsExample = false): Config
    {
        return new Config($root, [
            'APP_ENV' => 'testing', 'APP_KEY' => str_repeat('a', 64), 'APP_NAME' => '<Point>',
            'API_ITEMS_EXAMPLE' => $itemsExample ? 'true' : 'false',
        ]);
    }

    private function token(string $owner, string $scope): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->prepare('INSERT INTO api_tokens VALUES (?, ?, ?, ?)')->execute([
            hash('sha256', $token), $owner, $scope, time() + 120,
        ]);
        return $token;
    }

    private function request(
        string $method,
        string $path,
        string $token = '',
        string $body = '',
        string $host = 'localhost:8080'
    ): ResponseInterface {
        $request = (new ServerRequestFactory())->createServerRequest($method, 'http://localhost:8080' . $path)
            ->withHeader('Host', $host);
        if ($token !== '') {
            $request = $request->withHeader('Authorization', 'Bearer ' . $token);
        }
        if ($body !== '') {
            $request = $request->withHeader('Content-Type', 'application/json')
                ->withBody((new StreamFactory())->createStream($body));
        }
        return $this->app->handle($request);
    }
}
