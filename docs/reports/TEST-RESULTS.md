# v0.1.0-alpha.2 verification

| Check | Result |
|---|---|
| Windows PHP 8.4.27 and 8.5.10 | Composer strict validation, PHPUnit, PHPStan level 5, PSR-12 and Composer audit passed on each. 11 tests and 57 assertions per runtime, matching the stabilized baseline. The platform check confirmed actual PHP versions and extensions. |
| Local CI steps | Isolated SQLite setup, repeat preservation, database doctor and built-in HTTP smoke cover the homepage, health, protected items and wrong Host. The fixture also exercises the opt-in OpenAPI routes. |
| SQLite and account security | Transaction rollback, existing row preservation, token replay rejection and two-process reset competition passed. Only one reset committed. |
| Live MySQL and MariaDB | MySQL 9.7.0 and MariaDB 11.4.10 passed migrations, FK enforcement, prepared REST CRUD, rate limits and one-time codes. The MariaDB fixture retried an initial startup connection refusal. |
| Packagist and source archive | `composer create-project --no-dev trypoint/skeleton my-app 0.1.0-alpha.2` passed in a clean Windows directory. SQLite setup and the HTTP smoke test passed, including HTTP 404 for `/install.php`. The Packagist package and source ZIP omit `public/install.php`. |
| Hosting archive | The downloaded release ZIP matched its SHA-256 checksum and included `public/install.php`. Browser setup passed with configurable DocumentRoot and fixed public_html. Local Nginx and Apache HTTPS checks also passed for the release candidate. |
| Secret scanning | Archive scan hits from generated SHA-256 manifests and a bundled Symfony MIME mapping are reviewed separately from real credentials. |
| Hosted CI | All seven jobs passed for release commit `b18c401`, covering Windows and Ubuntu with PHP 8.4, 8.4.27 and 8.5, plus secret scanning. [GitHub Actions run](https://github.com/trypoint/skeleton/actions/runs/48879591095) |

All functional tests used disposable state. The live application configuration and database were preserved. See [distribution](DISTRIBUTION-REPORT.md) and [security](SECURITY-REPORT.md).
