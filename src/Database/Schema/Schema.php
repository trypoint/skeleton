<?php

declare(strict_types=1);

namespace App\Database\Schema;

use Closure;
use PDO;

final readonly class Schema
{
    public function __construct(private PDO $pdo, private bool $mysql)
    {
    }

    /** @param Closure(Blueprint): void $definition */
    public function create(string $table, Closure $definition, bool $ifMissing = false): void
    {
        $blueprint = new Blueprint($this->pdo, $this->mysql);
        $definition($blueprint);
        foreach ($blueprint->statements($table, $ifMissing) as $statement) {
            $this->pdo->exec($statement);
        }
    }
}
