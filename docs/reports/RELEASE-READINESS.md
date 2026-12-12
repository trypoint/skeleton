# Point Skeleton release readiness

## v0.1.0

| Classification | Decision | Evidence or blocker |
|---|---|---|
| Public release | PUBLISHED | GitHub and Packagist resolve `v0.1.0` to commit `f745dc1`. All seven hosted CI jobs passed. |
| Standard installation | PASS | Packagist installation with `--no-dev` used 3.27 MiB in `vendor`. SQLite setup and the HTTP smoke tests passed for the standard profile and the opt-in Items example. |
| Upgrade from v0.1.0-alpha.2 | PASS on local SQLite and MySQL | Existing SQLite data and token were preserved. On MySQL 9.7.0 the two items, two bearer tokens, user record and migration history were preserved. MariaDB upgrade with existing data remains unverified. |
| Shared-hosting archive | PASS locally | The downloaded archive matched its SHA-256 checksum. Browser installation passed with configurable DocumentRoot and fixed public_html. |
| Production readiness | BLOCKED | Real managed hosting, independent security review and production authentication requirements remain open. |

The standard release uses PHP Blueprint migrations and CLI setup. The shared-hosting archive includes `public/install.php`. See the [release verification](TEST-RESULTS.md#v010-verification) and the [upgrade guide](../upgrade.md). [GitHub release](https://github.com/trypoint/skeleton/releases/tag/v0.1.0) · [Hosted CI results](https://github.com/trypoint/skeleton/actions/runs/48943091382)

## Historical v0.1.0-alpha.2 release readiness

| Classification | Decision | Evidence or blocker |
|---|---|---|
| Development snapshot | PASS | Local checks passed on Windows with PHP 8.5.10 and on Ubuntu in WSL with PHP 8.5.4. |
| Public alpha | PUBLISHED | GitHub prerelease and Packagist resolve to commit `b18c401`. All seven hosted CI jobs passed, including Windows and Ubuntu with PHP 8.4, 8.4.27 and 8.5, plus secret scanning. |
| Production readiness | BLOCKED | Real managed hosting, independent security review and production authentication requirements remain open. |

The GitHub prerelease includes the source ZIP, the hosting ZIP and their SHA-256 checksums. [GitHub release](https://github.com/trypoint/skeleton/releases/tag/v0.1.0-alpha.2) · [Hosted CI results](https://github.com/trypoint/skeleton/actions/runs/48879591095)

## Packagist installation

Tested in a clean directory on Windows with PHP 8.5.10 using the default Composer registry.

| Check | Result |
|---|---|
| `composer create-project --no-dev trypoint/skeleton my-app 0.1.0-alpha.2` | Installed the published version. `vendor` occupied 3.27 MiB. The web installer and development tools were absent. |
| `python tools/ci-http-smoke.py` | The isolated SQLite setup was idempotent. The API health endpoint returned HTTP 200 and `/install.php` returned HTTP 404. |

[Packagist package](https://packagist.org/packages/trypoint/skeleton#v0.1.0-alpha.2)

## Hosting and production

MySQL 9.7.0 and MariaDB 11.4.10 passed prior local verification alongside SQLite. Local Nginx HTTPS checks covered both hosting layouts. Apache HTTPS covered configurable DocumentRoot. Only the shared-hosting ZIP ships `public/install.php`. The published hosting ZIP matched its SHA-256 checksum and its Point Installer browser setup passed with configurable DocumentRoot and fixed public_html.

Production account routes remain disabled. The alpha includes a development account example, a scoped versioned REST API, and local or optional browser setup. See the [requirements matrix](REQUIREMENTS-MATRIX.md) and [security report](SECURITY-REPORT.md).
