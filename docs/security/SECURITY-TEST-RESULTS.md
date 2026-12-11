# Security test results

PHPUnit passed on Windows PHP 8.4.27 and 8.5.10. Automated evidence covers canonical Host rejection, refusal of HTTP production configuration, HTML output encoding, CORS, rate limiting, JSON negotiation, bearer authentication and write scope, cross-owner read isolation, and failed migration rollback. Local HTTP against an extracted hosting ZIP verifies registration, login, dashboard access and a 403 on invalid CSRF. The fixed-public-root smoke run verified the installer was disabled by default.

Composer reported no known advisories. DAST, taint analysis, full ASVS tracing, concurrency stress, MFA and independent review remain outstanding.
