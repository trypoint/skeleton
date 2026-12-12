# Migrations

Add consecutively numbered PHP migrations to `database/migrations` for SQLite or `database/mysql` for MySQL and MariaDB. MySQL migration numbers 1 and 2 were reserved by the old Items example. Add new migrations after the highest existing number for the engine. Each file returns a closure that receives `App\Database\Schema\Schema`. Use a `Blueprint` callback to define tables.

```php
use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;

return static function (Schema $schema): void {
    $schema->create('notes', static function (Blueprint $table): void {
        $table->id();
        $table->string('title', 120);
    });
};
```

Run `php bin/console db:migrate`. SQLite applies pending migrations atomically. Use one table creation per MySQL or MariaDB migration so the runner can retry it safely after an implicit DDL commit. The optional [Items example](../examples/items/README.md) provisions its own tables when enabled.
