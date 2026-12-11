<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class PasswordResetModel
{
    private const REQUEST_LIMIT = 5;

    private const REQUEST_WINDOW_SECONDS = 900;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function registerRequest(string $ip): bool
    {
        $now = time();
        $nowSql = gmdate('Y-m-d H:i:s', $now);
        $cutoff = gmdate('Y-m-d H:i:s', $now - self::REQUEST_WINDOW_SECONDS);

        $this->db->beginTransaction();

        try {
            $cleanup = $this->db->prepare(
                'DELETE FROM password_reset_rate_limits WHERE requested_at < :cutoff'
            );
            $cleanup->execute([':cutoff' => $cutoff]);

            $count = $this->db->prepare(
                'SELECT COUNT(*) FROM password_reset_rate_limits
                 WHERE requester_ip = :ip AND requested_at >= :cutoff'
            );
            $count->execute([
                ':ip' => $ip,
                ':cutoff' => $cutoff,
            ]);

            if ((int) $count->fetchColumn() >= self::REQUEST_LIMIT) {
                $this->db->commit();
                return false;
            }

            $insert = $this->db->prepare(
                'INSERT INTO password_reset_rate_limits (requester_ip, requested_at)
                 VALUES (:ip, :requested_at)'
            );
            $insert->execute([
                ':ip' => $ip,
                ':requested_at' => $nowSql,
            ]);

            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    public function findActiveUserIdByEmail(string $email): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT id
             FROM utilisateur
             WHERE email = :email AND status IN ('actif', 'active')
             LIMIT 1"
        );
        $stmt->execute([':email' => $email]);
        $userId = $stmt->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }

    public function createToken(int $userId, string $tokenHash, string $expiresAt): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $retentionCutoff = gmdate('Y-m-d H:i:s', time() - 2592000);

        $this->db->beginTransaction();

        try {
            $cleanup = $this->db->prepare(
                'DELETE FROM password_reset_tokens
                 WHERE expires_at <= :now
                    OR (used_at IS NOT NULL AND used_at <= :retention_cutoff)'
            );
            $cleanup->execute([
                ':now' => $now,
                ':retention_cutoff' => $retentionCutoff,
            ]);

            $invalidate = $this->db->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = :now
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidate->execute([
                ':now' => $now,
                ':user_id' => $userId,
            ]);

            $insert = $this->db->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, :expires_at)'
            );
            $insert->execute([
                ':user_id' => $userId,
                ':token_hash' => $tokenHash,
                ':expires_at' => $expiresAt,
            ]);

            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    public function findValidTokenUserId(string $tokenHash, string $now): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT token.user_id
             FROM password_reset_tokens token
             INNER JOIN utilisateur u ON u.id = token.user_id
             WHERE token.token_hash = :token_hash
               AND token.used_at IS NULL
               AND token.expires_at > :now
               AND u.status IN ('actif', 'active')
             LIMIT 1"
        );
        $stmt->execute([
            ':token_hash' => $tokenHash,
            ':now' => $now,
        ]);
        $userId = $stmt->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }

    public function resetPassword(
        string $tokenHash,
        string $passwordHash,
        string $now
    ): bool {
        $this->db->beginTransaction();

        try {
            $find = $this->db->prepare(
                "SELECT token.id, token.user_id
                 FROM password_reset_tokens token
                 INNER JOIN utilisateur u ON u.id = token.user_id
                 WHERE token.token_hash = :token_hash
                   AND token.used_at IS NULL
                   AND token.expires_at > :now
                   AND u.status IN ('actif', 'active')
                 LIMIT 1"
            );
            $find->execute([
                ':token_hash' => $tokenHash,
                ':now' => $now,
            ]);
            $token = $find->fetch(PDO::FETCH_ASSOC);

            if (!is_array($token)) {
                $this->db->rollBack();
                return false;
            }

            $consume = $this->db->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = :now
                 WHERE id = :id AND used_at IS NULL AND expires_at > :now'
            );
            $consume->execute([
                ':now' => $now,
                ':id' => (int) $token['id'],
            ]);

            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $updateUser = $this->db->prepare(
                "UPDATE utilisateur
                 SET mot_de_passe = :password_hash
                 WHERE id = :user_id AND status IN ('actif', 'active')"
            );
            $updateUser->execute([
                ':password_hash' => $passwordHash,
                ':user_id' => (int) $token['user_id'],
            ]);

            if ($updateUser->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $invalidateOtherTokens = $this->db->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = :now
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidateOtherTokens->execute([
                ':now' => $now,
                ':user_id' => (int) $token['user_id'],
            ]);

            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }
}
