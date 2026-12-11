# Point Skeleton v0.1.0-alpha.1 release readiness

| Classification | Decision | Evidence or blocker |
|---|---|---|
| Development snapshot | PASS | Local checks passed on Windows with PHP 8.5.10 and on Ubuntu in WSL with PHP 8.5.4. |
| Public alpha | PUBLISHED | GitHub prerelease and Packagist resolve to commit `59e5477`. All seven hosted CI jobs passed, including Windows and Ubuntu with PHP 8.4, 8.4.27 and 8.5, plus secret scanning. |
| Production readiness | BLOCKED | Real managed hosting, independent security review and production authentication requirements remain open. |

The GitHub prerelease includes the source ZIP, the hosting ZIP and their SHA-256 checksums. [GitHub release](https://github.com/trypoint/skeleton/releases/tag/v0.1.0-alpha.1) · [Hosted CI results](https://github.com/trypoint/skeleton/actions/runs/48871812803)

## Packagist installation

Tested in a clean directory on Windows with PHP 8.5.10 using the default Composer registry.

| Check | Result |
|---|---|
| `composer create-project --no-dev trypoint/skeleton my-app 0.1.0-alpha.1` | Installed the published version. `vendor` occupied 3.27 MiB and contained none of the three development tools. |
| `composer start` | Started the application. `GET /api/v1/health` returned HTTP 200 with `status: ok`. |
| `composer dev:install` | Installed PHPStan 2.3.7, PHPUnit 12.5.45 and PHP_CodeSniffer 4.0.4 in the same project. |
| `composer check` | Composer validation and coding standards passed. PHPUnit passed 11 tests with 57 assertions. PHPStan reported no errors, and Composer Audit reported no known advisories. |
| `python tools/ci-http-smoke.py` | The isolated SQLite setup was idempotent and HTTP smoke tests passed. |

[Packagist package](https://packagist.org/packages/trypoint/skeleton#v0.1.0-alpha.1)

## Hosting and production

MySQL 9.7.0 and MariaDB 11.4.10 passed prior local verification alongside SQLite. Local Nginx HTTPS checks covered both hosting layouts. Apache HTTPS covered configurable DocumentRoot. The hosting ZIP includes the optional Point Installer.

Production account routes remain disabled. The alpha includes a development account example, a scoped versioned REST API, and local or optional browser setup. See the [requirements matrix](REQUIREMENTS-MATRIX.md) and [security report](SECURITY-REPORT.md).
