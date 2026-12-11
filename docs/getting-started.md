# Getting started

After a tag is available from Composer, create a development application with:

```sh
composer create-project --no-dev trypoint/skeleton my-app
cd my-app
composer start
```

With only prereleases available use `composer create-project --no-dev --stability=alpha trypoint/skeleton my-app`. From the current source ZIP, extract into an empty directory and run `composer install --no-dev` and `composer start`. Then open http://localhost:8080/.

Setup checks PHP, creates private storage and a missing development .env, generates an application key and applies pending SQLite migrations. Subsequent runs preserve the existing configuration and data. An explicitly configured production environment requires owner-provisioned settings.
