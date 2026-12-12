<?php

declare(strict_types=1);

namespace App\Database\Schema;

use InvalidArgumentException;
use PDO;

final class Blueprint
{
    /** @var list<string> */
    private array $definitions = [];
    /** @var array<string, string> */
    private array $indexes = [];

    public function __construct(private readonly PDO $pdo, private readonly bool $mysql)
    {
    }

    public function id(string $name = 'id'): void
    {
        $type = $this->mysql ? 'BIGINT PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $this->definitions[] = self::identifier($name) . " $type";
    }

    public function text(string $name): void
    {
        $this->column($name, 'TEXT');
    }

    public function string(string $name, int $length): void
    {
        $this->column($name, "VARCHAR($length)");
    }

    public function char(string $name, int $length): void
    {
        $this->column($name, "CHAR($length)");
    }

    public function integer(string $name, ?int $default = null): void
    {
        $this->column($name, 'INTEGER', $default === null ? '' : " DEFAULT $default");
    }

    public function bigInteger(string $name): void
    {
        $this->column($name, 'BIGINT');
    }

    /** @param non-empty-list<string> $values */
    public function enum(string $name, array $values): void
    {
        $literals = implode(', ', array_map(function (string $value): string {
            $literal = $this->pdo->quote($value);
            if ($literal === false) {
                throw new InvalidArgumentException('Cannot quote an enum value.');
            }
            return $literal;
        }, $values));
        if ($this->mysql) {
            $this->column($name, "ENUM($literals)");
        } else {
            $column = self::identifier($name);
            $this->column($name, 'TEXT', " CHECK ($column IN ($literals))");
        }
    }

    public function primary(string $column): void
    {
        $this->definitions[] = 'PRIMARY KEY (' . self::identifier($column) . ')';
    }

    public function unique(string $column): void
    {
        $this->definitions[] = 'UNIQUE (' . self::identifier($column) . ')';
    }

    public function lengthBetween(string $column, int $min, int $max): void
    {
        $name = self::identifier($column);
        $this->definitions[] = "CHECK (length($name) BETWEEN $min AND $max)";
    }

    public function cascadingForeign(string $column, string $table, string $key): void
    {
        $this->definitions[] = 'FOREIGN KEY (' . self::identifier($column) . ') REFERENCES '
            . self::identifier($table) . ' (' . self::identifier($key) . ') ON DELETE CASCADE';
    }

    /** @param non-empty-list<string> $columns */
    public function index(string $name, array $columns): void
    {
        $this->indexes[self::identifier($name)] = implode(', ', array_map(self::identifier(...), $columns));
    }

    /** @return non-empty-list<string> */
    public function statements(string $table, bool $ifMissing): array
    {
        $table = self::identifier($table);
        $guard = $ifMissing ? ' IF NOT EXISTS' : '';
        $definitions = $this->definitions;
        $indexes = [];
        foreach ($this->indexes as $name => $columns) {
            if ($this->mysql) {
                $definitions[] = "INDEX $name ($columns)";
            } else {
                $indexes[] = "CREATE INDEX$guard $name ON $table ($columns)";
            }
        }
        $columns = implode(', ', $definitions);
        $create = $this->mysql
            ? "CREATE TABLE IF NOT EXISTS $table ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin"
            : "CREATE TABLE$guard $table ($columns)";
        return [$create, ...$indexes];
    }

    private function column(string $name, string $type, string $modifier = ''): void
    {
        $this->definitions[] = self::identifier($name) . " $type NOT NULL$modifier";
    }

    private static function identifier(string $name): string
    {
        if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name)) {
            throw new InvalidArgumentException('Invalid schema identifier.');
        }
        return '`' . $name . '`';
    }
}
