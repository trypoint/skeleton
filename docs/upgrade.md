# Upgrade from 0.1.0-alpha.2 to 0.1.0

Back up the private `.env` and database before upgrading. For SQLite, stop writers and use a consistent backup. For MySQL or MariaDB, back up the application schema and its data.

Integrate the [0.1.0 source changes](https://github.com/trypoint/skeleton/compare/v0.1.0-alpha.2...v0.1.0) into your application and preserve local customizations, application keys and database settings. Replace the bundled SQL migrations with the PHP definitions. Port any custom SQL migrations that still need to run to numbered PHP migrations before deploying.

If your application uses the Items API, set `API_ITEMS_EXAMPLE=true` and keep `API_ENABLED=true`. The example uses the existing Items and bearer-token records. The token commands now live under `php examples/items/console.php`, with the same `api:token:create` and `api:token:revoke` names.

```sh
composer install --no-dev
php bin/console db:migrate
php bin/console app:doctor
```

Verify that `GET /api/v1/health` responds with HTTP 200. If you enabled Items, verify access with an existing token. The upgrade retains migration history and existing records. A fresh database provisions the standard schema until you enable the example.

For deployments without Composer on the host, use the [shared-hosting archive](shared-hosting.md), which bundles production dependencies and the optional web setup entry point.
