# Optional Items API example

The standard application exposes API version and health endpoints. Enable this example to add item CRUD and scoped bearer tokens. Set `API_ITEMS_EXAMPLE=true` in the private `.env` while keeping `API_ENABLED=true`. Run `composer setup` to create the example tables. Repeating setup preserves example data.

```sh
php examples/items/console.php api:token:create alice write
```

Send the generated one-day token as an Authorization bearer credential. A `write` token can read and modify records, and a `read` token can only read. Each token is scoped to an owner label. `POST /api/v1/items` accepts an object with a single `name` field. List with `GET /api/v1/items` and use the returned item URL for reads, updates and deletes. The development OpenAPI endpoint includes the example routes while the example is enabled.

To revoke a token, supply it on standard input to `php examples/items/console.php api:token:revoke`. To disable the example, set `API_ITEMS_EXAMPLE=false`. Disabling it leaves existing example tables and records in place.
