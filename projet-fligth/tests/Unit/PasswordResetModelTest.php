<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\PasswordResetModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class PasswordResetModelTest extends TestCase
{
    private SimplePdo $db;

    private PasswordResetModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                email TEXT NOT NULL,
                mot_de_passe TEXT NOT NULL,
                status TEXT NOT NULL
            )'
        );
        $this->db->exec(
            "INSERT INTO utilisateur (id, email, mot_de_passe, status)
             VALUES (1, 'user@example.com', 'old-hash', 'actif')"
        );
        $this->db->exec(
            'CREATE TABLE password_reset_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $this->db->exec(
            'CREATE TABLE password_reset_rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_ip TEXT NOT NULL,
                requested_at TEXT NOT NULL
            )'
        );

        $this->model = new PasswordResetModel($this->db);
    }

    public function testTokenIsHashedExpiresAndCanOnlyResetPasswordOnce(): void
    {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800);

        $this->model->createToken(1, $tokenHash, $expiresAt);

        $storedHash = $this->db->prepare(
            'SELECT token_hash FROM password_reset_tokens LIMIT 1'
        );
        $storedHash->execute();
        $storedTokenHash = $storedHash->fetchColumn();
        $this->assertSame($tokenHash, $storedTokenHash);
        $this->assertNotSame($rawToken, $storedTokenHash);

        $this->assertSame(
            1,
            $this->model->findValidTokenUserId($tokenHash, $now)
        );

        $newPasswordHash = password_hash('new-password-123', PASSWORD_DEFAULT);
        $this->assertIsString($newPasswordHash);
        $this->assertTrue(
            $this->model->resetPassword($tokenHash, $newPasswordHash, $now)
        );
        $this->assertFalse(
            $this->model->resetPassword($tokenHash, $newPasswordHash, $now)
        );
        $this->assertNull($this->model->findValidTokenUserId($tokenHash, $now));

        $stmt = $this->db->query('SELECT mot_de_passe FROM utilisateur WHERE id = 1');
        $this->assertNotFalse($stmt);
        $this->assertTrue(password_verify('new-password-123', (string) $stmt->fetchColumn()));
    }

    public function testExpiredTokenCannotBeUsed(): void
    {
        $tokenHash = hash('sha256', 'expired-token');
        $this->model->createToken(
            1,
            $tokenHash,
            gmdate('Y-m-d H:i:s', time() - 1)
        );

        $this->assertNull(
            $this->model->findValidTokenUserId($tokenHash, gmdate('Y-m-d H:i:s'))
        );
    }

    public function testRequestLimitIsAppliedPerIp(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue($this->model->registerRequest('192.0.2.1'));
        }

        $this->assertFalse($this->model->registerRequest('192.0.2.1'));
        $this->assertTrue($this->model->registerRequest('192.0.2.2'));
    }
}
