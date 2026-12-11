# Release candidate verification

| Check | Result |
|---|---|
| Windows PHP 8.4.27 and 8.5.10 | Composer strict validation, PHPUnit, PHPStan level 5, PSR-12 and Composer audit passed on each. 11 tests and 57 assertions per runtime, matching the stabilized baseline. The platform check confirmed actual PHP versions and extensions. |
| Local CI steps | Isolated SQLite setup, repeat preservation, database doctor and built-in HTTP smoke cover the homepage, health, protected items and wrong Host. The fixture also exercises the opt-in OpenAPI routes. |
| SQLite and account security | Transaction rollback, existing row preservation, token replay rejection and two-process reset competition passed. Only one reset committed. |
| Live MySQL and MariaDB | MySQL 9.7.0 and MariaDB 11.4.10 passed migrations, FK enforcement, prepared REST CRUD, rate limits and one-time codes. The MariaDB fixture retried an initial startup connection refusal. |
| Source archive | The local Composer package fixture exercises a clean create-project, Composer start, repeated setup and SMTP verification and recovery. No Point Installer is required. |
| Hosting archive | Browser installation and completion were exercised with local Nginx HTTPS in both layouts. Apache verified configurable DocumentRoot, rewrites, private-file denial and the production account gate. These are local server checks. |
| Secret scanning | Archive scan hits from generated SHA-256 manifests and a bundled Symfony MIME mapping are reviewed separately from real credentials. |
| Hosted CI and Linux | NOT VERIFIED. The configured matrix covers Ubuntu and Windows PHP 8.4 and 8.5 plus 8.4.27. Actionlint 1.7.12 passed. No canonical remote or usable Linux runner was available. |

All functional tests used disposable state. The live application configuration and database were preserved. See [distribution](DISTRIBUTION-REPORT.md) and [security](SECURITY-REPORT.md).
