# Database

SQLite is the default. Set DB_DATABASE to a file under storage/database. SQLite setup enables foreign keys and applies transactional migrations from database/migrations. Back up the database before applying changes.

Enable pdo_mysql and provision a dedicated database and server account for MySQL or MariaDB. Set DB_CONNECTION to mysql or mariadb and configure DB_DATABASE, DB_HOST, DB_PORT, DB_USERNAME and DB_PASSWORD privately. Supply DB_SSL_CA for remote production connections so PDO verifies the server certificate. Use a migration account for DDL and a restricted application account where the host permits.

The MySQL dialect uses native prepared statements, InnoDB and numbered PHP migrations under a schema-scoped advisory lock. Each initial migration defines one table with `Blueprint` and generates one retry-safe DDL statement. DDL can commit implicitly. Switching engines requires a separate data migration. See [migrations](migrations.md).

MySQL 9.7.0 and MariaDB 11.4.10 were verified locally for migrations, REST CRUD, rate limits and one-time codes. PostgreSQL is outside the current support scope.
