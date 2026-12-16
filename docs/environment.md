# Environment

Dotenv loads immutable configuration. Server-provided values take precedence over file entries. Production requires an explicit random APP_KEY.

`API_ENABLED` defaults to true. `API_ITEMS_EXAMPLE` defaults to false. With both enabled, setup provisions the [Items example](../examples/items/README.md) alongside the standard schema.

`APP_LOCALE` selects the fallback locale and defaults to `en`. Supported locales come from the private `lang/` directory. See the [internationalization guide](i18n.md).
