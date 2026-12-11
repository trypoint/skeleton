<?php

declare(strict_types=1);

namespace App\Security;

use PDO;
use Throwable;

final readonly class AccountTokens
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @param 'verify'|'reset' $purpose */
    public function issue(string $email, string $purpose): ?string
    {
        $query = $this->pdo->prepare('SELECT id, verified, session_version FROM users WHERE email = ? AND active = 1');
        $query->execute([$email]);
        $user = $query->fetch();
        if ($user === false || ($purpose === 'verify' && (int) $user['verified'] === 1)) {
            return null;
        }
        $code = bin2hex(random_bytes(32));
        $now = time();
        $insert = $this->pdo->prepare(
            'INSERT INTO recovery_tokens (digest, user_id, purpose, expires)
             SELECT ?, id, ?, ? FROM users
             WHERE id = ? AND active = 1 AND session_version = ? AND (? <> ? OR verified = 0)'
        );
        $insert->execute([hash('sha256', $code), $purpose, $now + 1800,
            $user['id'], $user['session_version'], $purpose, 'verify']);
        if ($insert->rowCount() !== 1) {
            return null;
        }
        $this->pdo->prepare('DELETE FROM recovery_tokens WHERE user_id = ? AND expires <= ?')
            ->execute([$user['id'], $now]);
        return $code;
    }

    /** @param 'verify'|'reset' $purpose */
    public function consume(
        #[\SensitiveParameter] string $code,
        string $purpose,
        #[\SensitiveParameter] string $password = '',
    ): bool {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $code)) {
            return false;
        }
        if ($purpose === 'reset' && (strlen($password) > 1024 || mb_strlen($password) < 15)) {
            return false;
        }
        $digest = hash('sha256', $code);
        $find = $this->pdo->prepare('SELECT user_id FROM recovery_tokens WHERE digest = ? AND purpose = ? AND expires > ?');
        $find->execute([$digest, $purpose, time()]);
        $user = $find->fetchColumn();
        $find->closeCursor();
        if (!is_string($user)) {
            return false;
        }
        $hash = $purpose === 'reset' ? password_hash($password, PASSWORD_ARGON2ID) : null;

        $this->pdo->beginTransaction();
        try {
            // Lock the account before touching its codes so concurrent resets use the same lock order.
            $this->pdo->prepare('UPDATE users SET session_version = session_version WHERE id = ?')->execute([$user]);
            $consume = $this->pdo->prepare('DELETE FROM recovery_tokens WHERE digest = ? AND purpose = ? AND expires > ?');
            $consume->execute([$digest, $purpose, time()]);
            if ($consume->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            if ($hash === null) {
                $update = $this->pdo->prepare('UPDATE users SET verified = 1 WHERE id = ? AND active = 1');
                $update->execute([$user]);
            } else {
                $update = $this->pdo->prepare(
                    'UPDATE users SET password = ?, session_version = session_version + 1 WHERE id = ? AND active = 1'
                );
                $update->execute([$hash, $user]);
            }
            if ($update->rowCount() === 0) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare('DELETE FROM recovery_tokens WHERE user_id = ? AND purpose = ?')->execute([$user, $purpose]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
