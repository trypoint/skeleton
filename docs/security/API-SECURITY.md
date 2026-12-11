# API security

Tokens are random, expire after one day and are stored as SHA-256 digests. Operators issue and revoke tokens via the console. API rate limiting uses a stored per-address minute window. CORS matches exact configured origins. Content type and body-length limits apply to JSON writes.
