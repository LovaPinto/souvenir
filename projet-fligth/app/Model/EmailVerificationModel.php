<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class EmailVerificationModel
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
                'DELETE FROM email_verification_rate_limits WHERE requested_at < :cutoff'
            );
            $cleanup->execute([':cutoff' => $cutoff]);

            $count = $this->db->prepare(
                'SELECT COUNT(*) FROM email_verification_rate_limits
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
                'INSERT INTO email_verification_rate_limits (requester_ip, requested_at)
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

    public function findUserIdForEmail(string $email): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT u.id
             FROM utilisateur u
             LEFT JOIN email_change_requests change_request
               ON change_request.user_id = u.id
             WHERE u.email = :email
               AND u.status IN ('actif', 'active')
               AND (
                    change_request.pending_email = :email
                    OR (
                        change_request.user_id IS NULL
                        AND u.email_verified_at IS NULL
                    )
               )
             LIMIT 1"
        );
        $stmt->execute([':email' => $email]);
        $userId = $stmt->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }

    public function createToken(
        int $userId,
        string $email,
        string $tokenHash,
        string $expiresAt
    ): void {
        $now = gmdate('Y-m-d H:i:s');
        $retentionCutoff = gmdate('Y-m-d H:i:s', time() - 2592000);

        $this->db->beginTransaction();

        try {
            $cleanup = $this->db->prepare(
                'DELETE FROM email_verification_tokens
                 WHERE expires_at <= :now
                    OR (used_at IS NOT NULL AND used_at <= :retention_cutoff)'
            );
            $cleanup->execute([
                ':now' => $now,
                ':retention_cutoff' => $retentionCutoff,
            ]);

            $invalidate = $this->db->prepare(
                'UPDATE email_verification_tokens
                 SET used_at = :now
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidate->execute([
                ':now' => $now,
                ':user_id' => $userId,
            ]);

            $insert = $this->db->prepare(
                'INSERT INTO email_verification_tokens
                    (user_id, email, token_hash, expires_at)
                 VALUES (:user_id, :email, :token_hash, :expires_at)'
            );
            $insert->execute([
                ':user_id' => $userId,
                ':email' => $email,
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

    /**
     * @return array{id: int, email: string}|null
     */
    public function verifyToken(string $tokenHash, string $now): ?array
    {
        $this->db->beginTransaction();

        try {
            $find = $this->db->prepare(
                "SELECT token.id AS token_id, u.id, u.email,
                        change_request.pending_email
                 FROM email_verification_tokens token
                 INNER JOIN utilisateur u ON u.id = token.user_id
                 LEFT JOIN email_change_requests change_request
                   ON change_request.user_id = u.id
                 WHERE token.token_hash = :token_hash
                   AND token.used_at IS NULL
                   AND token.expires_at > :now
                   AND u.status IN ('actif', 'active')
                   AND token.email = COALESCE(change_request.pending_email, u.email)
                   AND (
                        change_request.pending_email IS NOT NULL
                        OR u.email_verified_at IS NULL
                   )
                 LIMIT 1"
            );
            $find->execute([
                ':token_hash' => $tokenHash,
                ':now' => $now,
            ]);
            $token = $find->fetch(PDO::FETCH_ASSOC);

            if (!is_array($token)) {
                $this->db->rollBack();
                return null;
            }

            $consume = $this->db->prepare(
                'UPDATE email_verification_tokens
                 SET used_at = :now
                 WHERE id = :id AND used_at IS NULL AND expires_at > :now'
            );
            $consume->execute([
                ':now' => $now,
                ':id' => (int) $token['token_id'],
            ]);

            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return null;
            }

            $email = is_string($token['pending_email']) && $token['pending_email'] !== ''
                ? $token['pending_email']
                : (string) $token['email'];

            if (is_string($token['pending_email']) && $token['pending_email'] !== '') {
                $update = $this->db->prepare(
                    'UPDATE utilisateur
                     SET email = :email, email_verified_at = :now
                     WHERE id = :id'
                );
                $update->execute([
                    ':email' => $email,
                    ':now' => $now,
                    ':id' => (int) $token['id'],
                ]);

                $deleteRequest = $this->db->prepare(
                    'DELETE FROM email_change_requests
                     WHERE user_id = :id AND pending_email = :email'
                );
                $deleteRequest->execute([
                    ':id' => (int) $token['id'],
                    ':email' => $email,
                ]);
            } else {
                $update = $this->db->prepare(
                    'UPDATE utilisateur
                     SET email_verified_at = :now
                     WHERE id = :id AND email_verified_at IS NULL'
                );
                $update->execute([
                    ':now' => $now,
                    ':id' => (int) $token['id'],
                ]);

                if ($update->rowCount() !== 1) {
                    $this->db->rollBack();
                    return null;
                }
            }

            $this->db->commit();

            return [
                'id' => (int) $token['id'],
                'email' => $email,
            ];
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }
}
