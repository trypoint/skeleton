# Getting started

Install the published [v0.1.0 package](https://packagist.org/packages/trypoint/skeleton#v0.1.0) with PHP 8.4.27 or later, PDO SQLite, mbstring and Composer.

```sh
composer create-project --no-dev trypoint/skeleton my-app 0.1.0
cd my-app
composer start
```

Open [http://localhost:8080/](http://localhost:8080/). The example API exposes `GET /api/v1/health`.

If you already have an alpha project, follow the [upgrade guide](upgrade.md).

Setup checks PHP, creates private storage and a development `.env` when needed, generates an application key and applies pending SQLite migrations. Subsequent runs preserve the existing configuration and data. A production environment requires owner-provisioned settings.

The standard Packagist package and source ZIP use CLI setup. `public/install.php` ships only in the [shared-hosting archive](shared-hosting.md).

For development checks, run `composer dev:install` in the project directory to install PHPStan, PHPUnit and PHP_CodeSniffer, then run `composer check`.

To install from an archive, download `point-skeleton-source.zip` from the [GitHub release](https://github.com/trypoint/skeleton/releases/tag/v0.1.0), verify the SHA-256 checksum, and extract the ZIP into an empty directory. From that directory, run `composer install --no-dev` and `composer start`.
