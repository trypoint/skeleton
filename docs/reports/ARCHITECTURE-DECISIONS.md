# Architecture decisions

- Use Point routing and PSR services with explicit application middleware. PHP View handles escaped template output.
- Keep SQLite as the development default and use a shared PDO dialect for MySQL and MariaDB. Account recovery and API authorization stay in the application.
- Keep developer account routes opt-in. Production account routes are gated. REST bearer authorization is independent of browser sessions.
- Keep the standard Composer project independent of Point Installer. The optional hosting overlay reuses its private browser authorization services and invokes the same Skeleton setup.
- Distribute one source ZIP and one hosting ZIP with production dependencies. Serve static CSS with no build-time frontend dependency.
