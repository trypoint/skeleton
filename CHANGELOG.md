# Changelog

## 0.1.0

- Replace the bundled SQL migration files with PHP migrations using `Schema::create()` and `Blueprint`.
- Make Items and its bearer tokens an opt-in example. The default schema no longer provisions either table.
- Use a neutral welcome page and ship the web installer in the shared-hosting archive.

See the [upgrade guide](docs/upgrade.md) for existing alpha projects.

## 0.1.0-alpha.2

The standard Composer package and source ZIP use CLI setup. The shared-hosting ZIP ships the web installer at `public/install.php`. See the [release notes](https://github.com/trypoint/skeleton/releases/tag/v0.1.0-alpha.2).

## 0.1.0-alpha.1 development

Initial Point bootstrap, PHP View welcome page, configuration, SQLite migrations, scoped API example, development accounts, console setup and shared-hosting packaging.
