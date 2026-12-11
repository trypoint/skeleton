# Shared hosting

Download the hosting ZIP and extract it using the host's file manager. The archive includes production dependencies. Desktop preparation can use Composer. The server requires PHP with the selected PDO driver, HTTPS and private writable storage.

For a configurable DocumentRoot, point the site's root at the extracted public directory. With fixed public_html, copy only the contents of public there and set POINT_APP_ROOT in the PHP server environment to the private application directory. Keep .env, storage, vendor and optional packages outside every public root, alias and subdomain.

Copy .env.example to .env privately. Set APP_ENV=production, APP_DEBUG=false and the canonical HTTPS APP_URL. Generate APP_KEY with `php bin/console key:generate` on a trusted local machine. Configure the database privately and create the private storage directory. Inspect open_basedir limits and filesystem permissions.

## Manual or bearer installation

For SQLite, initialize a database locally and upload it in the chosen private storage directory. With SSH available, `composer setup` or `php bin/console app:setup` can apply migrations to an owner-provisioned environment. The base hosting ZIP also offers an owner-authorized empty HTTPS POST to install.php. Provision a separate random 64-character hexadecimal POINT_INSTALL_SECRET. Send it through the Authorization bearer header using a TLS-validating client. Apply hosting rate and request-size limits and remove the secret and public entry point after completion.

## Optional browser installation

Use a hosting ZIP built with the Point Installer overlay. Upload a private file named installer-authorization containing an expiry epoch and a random 64-character hexadecimal token separated by a colon. Use a short expiry within 24 hours. Open install.php over HTTPS, enter the token and review the setup. Database destinations and .env remain owner-provisioned. The overlay uses the same application migrations and keeps a private completion record. Remove the authorization file and install.php after success.

Once a reviewed Point Installer release is available to Composer, source consumers can explicitly require trypoint/installer and place deploy/optional-installer.php at public/install.php. The overlay also recognizes a private bundled copy. See the [distribution build](reports/DISTRIBUTION-REPORT.md).

[Apache](apache.md) and [Nginx](nginx.md) describe their HTTPS setup. For subdirectory deployments set APP_URL with the deployed prefix and configure matching rewrite rules.
