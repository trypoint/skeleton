<?php

declare(strict_types=1);

namespace App\Security;

use PDO;
use Throwable;

final readonly class RateLimiter
{
    public function __construct(private PDO $pdo)
    {
    }

    public function allow(string $key, int $limit): bool
    {
        $window = intdiv(time(), 60);
        $bucket = hash('sha256', $key);
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $hits = $this->mysqlHits($bucket, $window);
        } else {
            $statement = $this->pdo->prepare(
                'INSERT INTO rate_limits (bucket, window, hits) VALUES (?, ?, 1)
                 ON CONFLICT(bucket) DO UPDATE SET hits = CASE WHEN window = excluded.window
                 THEN min(hits + 1, 10001) ELSE 1 END, window = excluded.window RETURNING hits'
            );
            $statement->execute([$bucket, $window]);
            $hits = (int) $statement->fetchColumn();
            $statement->closeCursor();
        }
        if (random_int(1, 100) === 1) {
            $this->pdo->prepare('DELETE FROM rate_limits WHERE `window` < ?')->execute([$window - 10]);
        }
        return $hits <= $limit;
    }

    private function mysqlHits(string $bucket, int $window): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO rate_limits (bucket, `window`, hits) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE hits = IF(`window` = ?, LEAST(hits + 1, 10001), 1), `window` = ?'
            )->execute([$bucket, $window, $window, $window]);
            $query = $this->pdo->prepare('SELECT hits FROM rate_limits WHERE bucket = ?');
            $query->execute([$bucket]);
            $hits = (int) $query->fetchColumn();
            $query->closeCursor();
            $this->pdo->commit();
            return $hits;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
