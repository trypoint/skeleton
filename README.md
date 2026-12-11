# Point Skeleton

Point Skeleton is an independent PHP application starter built on Point Framework and PHP View. It uses explicit configuration and a small example with SQLite by default and optional MySQL or MariaDB. **Experimental alpha.** Production account routes are disabled. See the [release report](docs/reports/RELEASE-READINESS.md) for the remaining acceptance gates.

## Install the alpha from Packagist

Use PHP 8.4.27 or later with PDO SQLite and mbstring, plus Composer for local dependency management.

```sh
composer create-project --no-dev trypoint/skeleton my-app 0.1.0-alpha.1
cd my-app
composer start
```

On Windows with PHP 8.5.10, the Packagist installation used 3.27 MiB in `vendor`. The development tools installed separately with `composer dev:install`, and `composer check` passed with 11 tests and 57 assertions. See the [release verification](docs/reports/RELEASE-READINESS.md#packagist-installation).

## Run the source archive

Extract `point-skeleton-source.zip` into an empty directory, then run `composer install --no-dev` and `composer start` there.

Visit `http://localhost:8080/`. Setup creates a private `.env`, generates a key and applies SQLite migrations. See [environment configuration](docs/environment.md) for local overrides. To try account routes in development, set `AUTH_ENABLED=true` and visit `/register`.

The API health endpoint is `GET /api/v1/health`. Issue a one-day bearer token with `php bin/console api:token:create alice write`. Send it in the Authorization header. `POST /api/v1/items` accepts a JSON object with a single `name` field. Reads and writes are scoped to the token owner. See the [REST API examples](docs/api.md). Revoke a token by supplying it on standard input to `php bin/console api:token:revoke`.

Database queries use prepared statements. See [SQLite and MySQL/MariaDB configuration](docs/database.md). Starting with the next release, the standard package ships with CLI setup and the web installer is available in the separate [shared-hosting archive](docs/shared-hosting.md).

For development, run `composer dev:install` in the application directory to add PHPUnit, PHPStan and PHP_CodeSniffer. Then run `composer check` for tests, static analysis, coding standards and advisory checks. See [shared hosting](docs/shared-hosting.md), [security policy](SECURITY.md) and [release readiness](docs/reports/RELEASE-READINESS.md).

MIT licensed.
