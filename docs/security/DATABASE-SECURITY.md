# Database security

SQLite stays under private storage. Migrations use an immediate transaction with foreign keys enabled. User data uses bound parameters and item sort order uses two fixed SQL literals. Busy timeout is five seconds. Concurrent workload and rollback verification remain limited.
