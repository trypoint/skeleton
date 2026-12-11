# Public alpha publication packet

| Item | Proposed value |
|---|---|
| Package | trypoint/skeleton |
| Tag | v0.1.0-alpha.1 |
| GitHub release | Point Skeleton 0.1.0-alpha.1, marked as a prerelease |
| Composer | project, PHP >=8.4.27, App PSR-4 namespace |
| License | MIT |
| Packagist repository | Canonical public Git repository URL pending maintainer confirmation. This source directory has no Git metadata. |
| Distribution | point-skeleton-source.zip, point-skeleton-hosting.zip and SHA256SUMS |
| Dependency inventory | DEPENDENCIES.json inside each ZIP, hashed in MANIFEST.json. The hosting inventory records the optional installer digest. |

## Draft release notes

Point Skeleton 0.1.0-alpha.1 is an experimental starter for PHP applications that use Point Framework and PHP View. It includes a small Web example, a versioned REST API with scoped bearer tokens, SQLite by default, verified local MySQL and MariaDB support, and a production-dependency hosting archive with optional browser setup.

Development account flows include registration, sign-in, logout, verification and password reset. Production account routes remain disabled. MFA, Passkeys, Remember Me and account management remain incomplete. PostgreSQL is deferred. This alpha has local Windows and HTTPS evidence. Hosted Linux CI, real managed hosting and independent security review remain outstanding.

## Publication checks

After approval, use the canonical repository and an approved commit for the proposed tag. The version derives from the Git tag. Submit the repository URL to Packagist and verify the tag resolves to the intended manifest. A disposable consumer can then run `composer create-project --no-dev trypoint/skeleton my-app 0.1.0-alpha.1` and composer start. For the default registry command with only prereleases, specify --stability=alpha.

Attach the two verified ZIPs and SHA256SUMS. Check the checksums after download. Keep temporary package repository metadata out of the committed source and hosting archives.

No Git tag, GitHub release or Packagist submission has been created. See the [release decision](RELEASE-READINESS.md).
