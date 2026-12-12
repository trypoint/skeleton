# Publication packet

## v0.1.0

| Item | Published value |
|---|---|
| Package | [trypoint/skeleton v0.1.0](https://packagist.org/packages/trypoint/skeleton#v0.1.0) |
| Tag | `v0.1.0` at commit `f745dc1` |
| GitHub release | [Point Skeleton 0.1.0](https://github.com/trypoint/skeleton/releases/tag/v0.1.0) |
| Assets | Source and shared-hosting ZIPs with published `SHA256SUMS`. Both archives passed download validation. |
| Verified installation | `composer create-project --no-dev trypoint/skeleton my-app 0.1.0` |

This release uses PHP Blueprint migrations and a neutral welcome page. The standard installation includes health and version endpoints. Items and bearer tokens are opt-in. The web installer ships in the shared-hosting ZIP.

See the [upgrade guide](../upgrade.md) and [verification results](TEST-RESULTS.md#v010-verification). The alpha releases remain available as [v0.1.0-alpha.1](https://github.com/trypoint/skeleton/releases/tag/v0.1.0-alpha.1) and [v0.1.0-alpha.2](https://github.com/trypoint/skeleton/releases/tag/v0.1.0-alpha.2).

## Historical v0.1.0-alpha.2 publication packet

| Item | Published value |
|---|---|
| Package | [trypoint/skeleton](https://packagist.org/packages/trypoint/skeleton#v0.1.0-alpha.2) |
| Tag | `v0.1.0-alpha.2`, pointing to commit `b18c401` |
| GitHub release | [Point Skeleton 0.1.0-alpha.2](https://github.com/trypoint/skeleton/releases/tag/v0.1.0-alpha.2), marked as a prerelease |
| Composer | Project package, PHP 8.4.27 or later, `App` PSR-4 namespace |
| License | MIT |
| Distribution | `point-skeleton-source.zip`, `point-skeleton-hosting.zip` and `SHA256SUMS` are attached to the GitHub release. |
| Dependency inventory | Each ZIP contains `DEPENDENCIES.json`, with its hash recorded in `MANIFEST.json`. The hosting inventory records the optional installer digest. |

## Release scope

Point Skeleton 0.1.0-alpha.2 is an experimental starter for PHP applications that use Point Framework and PHP View. It includes a small web example, a versioned REST API with scoped bearer tokens, SQLite by default, verified local MySQL and MariaDB support, and a hosting archive with production dependencies and optional browser setup.

Development account flows include registration, sign-in, logout, verification and password reset. Production account routes remain disabled. MFA, Passkeys, Remember Me and account management remain incomplete. PostgreSQL is deferred. Real managed hosting and independent security review remain open.

## Publication verification

GitHub and Packagist resolve the published version to commit `b18c401`. All seven jobs passed in [GitHub Actions](https://github.com/trypoint/skeleton/actions/runs/48879591095), including the Windows and Ubuntu PHP matrix and secret scanning.

A clean Windows consumer installed the exact version from Packagist with `composer create-project --no-dev trypoint/skeleton my-app 0.1.0-alpha.2`. The runtime dependencies occupied 3.27 MiB. SQLite setup and the HTTP smoke test passed, including HTTP 404 for `/install.php`. The standard package and source ZIP omit `public/install.php`. The downloaded shared-hosting ZIP includes it, matched the published SHA-256 checksum, and passed browser setup with configurable DocumentRoot and fixed public_html.

Verify downloaded archives against the published `SHA256SUMS`. See the [release readiness report](RELEASE-READINESS.md) for individual checks and the remaining production requirements.
