# Distribution profiles

The standard Packagist distribution and source ZIP use CLI setup and omit the web installation entry point and its templates. The separate hosting ZIP includes the locked production vendor tree and `public/install.php`. It can optionally include the browser overlay from a SHA-256-verified Point Installer release ZIP. The builder copies its private PHP sources and MIT license, registers its namespace in the browser entry point, reuses the locked phpdotenv version, and records the installer in the hosting inventory.

Build from a Git checkout. Run `composer install --no-dev` in a separate clean staging directory using the Skeleton lock. Build with `php tools/distribution.php <production-vendor>`. For browser hosting use `php tools/distribution.php <production-vendor> <Point-Installer-source-zip> <approved-sha256> <new-output-directory>`. The output contains source and hosting ZIPs, external SHA-256 checksums and internal manifests that also hash the dependency inventory. Run `php tools/verify-archive.php <zip>` before deploying.

The base hosting build uses bearer setup. The browser build replaces that entry point with the Point Installer browser adapter. Secrets, storage, database files and development dependencies are excluded from hosting.
