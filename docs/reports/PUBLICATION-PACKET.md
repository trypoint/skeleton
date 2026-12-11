# Public alpha publication packet

| Item | Published value |
|---|---|
| Package | [trypoint/skeleton](https://packagist.org/packages/trypoint/skeleton#v0.1.0-alpha.1) |
| Tag | `v0.1.0-alpha.1`, pointing to commit `59e5477` |
| GitHub release | [Point Skeleton 0.1.0-alpha.1](https://github.com/trypoint/skeleton/releases/tag/v0.1.0-alpha.1), marked as a prerelease |
| Composer | Project package, PHP 8.4.27 or later, `App` PSR-4 namespace |
| License | MIT |
| Distribution | `point-skeleton-source.zip`, `point-skeleton-hosting.zip` and `SHA256SUMS` are attached to the GitHub release. |
| Dependency inventory | Each ZIP contains `DEPENDENCIES.json`, with its hash recorded in `MANIFEST.json`. The hosting inventory records the optional installer digest. |

## Release scope

Point Skeleton 0.1.0-alpha.1 is an experimental starter for PHP applications that use Point Framework and PHP View. It includes a small web example, a versioned REST API with scoped bearer tokens, SQLite by default, verified local MySQL and MariaDB support, and a hosting archive with production dependencies and optional browser setup.

Development account flows include registration, sign-in, logout, verification and password reset. Production account routes remain disabled. MFA, Passkeys, Remember Me and account management remain incomplete. PostgreSQL is deferred. Real managed hosting and independent security review remain open.

## Publication verification

GitHub and Packagist resolve the published version to commit `59e5477`. All seven jobs passed in [GitHub Actions](https://github.com/trypoint/skeleton/actions/runs/48871812803), including the Windows and Ubuntu PHP matrix and secret scanning.

A clean Windows consumer installed the exact version from Packagist with `composer create-project --no-dev trypoint/skeleton my-app 0.1.0-alpha.1`. The runtime dependencies occupied 3.27 MiB, and `composer start` served the health endpoint with HTTP 200. Installing the development tools with `composer dev:install` enabled `composer check`, which passed with 11 tests and 57 assertions.

Verify downloaded archives against the published `SHA256SUMS`. See the [release readiness report](RELEASE-READINESS.md) for individual checks and the remaining production requirements.
