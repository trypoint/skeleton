# Distribution profiles

The source ZIP has portable Composer metadata and no bundled installer or vendor. The hosting ZIP includes the locked production vendor tree. It can optionally include a SHA-256-verified Point Installer release ZIP. The builder copies only its private PHP sources and MIT license, registers the namespace only in the optional entry point, reuses the already installed phpdotenv version, and records the installer in the hosting inventory. Neither profile uses a local Composer repository.

Run Composer install with --no-dev in a separate clean staging directory using the Skeleton lock. Build with `php tools/distribution.php <production-vendor>`. For browser hosting use `php tools/distribution.php <production-vendor> <Point-Installer-source-zip> <approved-sha256> <new-output-directory>`. The output contains source and hosting ZIPs, external SHA-256 checksums and internal manifests that also hash the dependency inventory. Run `php tools/verify-archive.php <zip>` before deploying.

When the browser overlay is omitted, the hosting build retains the lightweight bearer setup. The standard source includes the opt-in recipe and can build either hosting variant. Secrets, storage, database files and development dependencies are excluded from hosting.
