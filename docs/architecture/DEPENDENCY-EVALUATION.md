# Dependency evaluation

| Capability | Selection | Reason |
|---|---|---|
| Data access | PDO over Selective Database and CakePHP Database | Fixed SQL and bound parameters require no query builder |
| Migrations | Versioned SQLite transactions | Small initial schema. A portable solution such as Phinx remains a candidate for additional SQL engines |
| Validation | Typed input and explicit field constraints over Respect and CakePHP Validation | Small request contracts |
| CSRF | Session-bound synchronizer token | Small cookie-authenticated surface. Slim CSRF couples to Slim conventions |
| Logging | PHP error_log over Monolog | Minimal runtime dependencies and no credential-bearing context |
| Console and SMTP | Symfony Console and Mailer | Maintained reusable implementations |
| Cache, storage and HTTP | Deferred Symfony Cache, Flysystem and Guzzle | No requirement in the initial request path |
| MFA | Deferred OTPHP, recovery codes and WebAuthn | Requires dedicated compatibility and enrollment testing |
| HTML | No rich HTML. Defer Symfony HTML Sanitizer and HTML Purifier | PHP View provides contextual escaping |
| Documentation | OpenAPI. Scalar deferred | API contract stays independent of frontend scripts |
| Verification | PHPUnit, PHPStan and PHP_CodeSniffer | Taint analysis remains pending |

Comparative security history, memory profiling and package-level benchmarks remain unverified.
