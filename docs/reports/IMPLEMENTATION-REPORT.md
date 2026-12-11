# Implementation

Alpha stabilization preserves one Skeleton application and two release archives. Setup, Point Framework, PHP View and optional Point Installer retain their existing entry points. Added changes are limited to account code concurrency, host-only session cookies, targeted regressions, safer ZIP exclusions and manifest integrity, and verification tooling.

The implemented account lifecycle covers development registration, login, dashboard, logout, email verification, password reset and old-session revocation. Production account routes remain disabled. The API exposes health and scoped, owner-filtered CRUD. SQLite stays the default. The shared PDO MySQL dialect was exercised on MySQL and MariaDB.

[Readiness and deferred requirements](RELEASE-READINESS.md)
