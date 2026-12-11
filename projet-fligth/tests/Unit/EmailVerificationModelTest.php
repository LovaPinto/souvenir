<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\EmailVerificationModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class EmailVerificationModelTest extends TestCase
{
    private SimplePdo $db;

    private EmailVerificationModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                email TEXT NOT NULL,
                email_verified_at TEXT,
                status TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE email_change_requests (
                user_id INTEGER PRIMARY KEY,
                pending_email TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE email_verification_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                email TEXT NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $this->db->exec(
            'CREATE TABLE email_verification_rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_ip TEXT NOT NULL,
                requested_at TEXT NOT NULL
            )'
        );
        $this->model = new EmailVerificationModel($this->db);
    }

    public function testVerificationTokenIsSingleUseAndMarksAddressVerified(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (id, email, status)
             VALUES (1, 'user@example.com', 'actif')"
        );
        $tokenHash = hash('sha256', 'verification-token');
        $this->model->createToken(
            1,
            'user@example.com',
            $tokenHash,
            gmdate('Y-m-d H:i:s', time() + 1800)
        );

        $verified = $this->model->verifyToken($tokenHash, gmdate('Y-m-d H:i:s'));

        $this->assertSame([
            'id' => 1,
            'email' => 'user@example.com',
        ], $verified);
        $this->assertNull($this->model->verifyToken($tokenHash, gmdate('Y-m-d H:i:s')));

        $stmt = $this->db->query(
            'SELECT email_verified_at FROM utilisateur WHERE id = 1'
        );
        $this->assertNotFalse($stmt);
        $this->assertNotNull($stmt->fetchColumn());
    }

    public function testPendingAddressReplacesOldAddressOnlyAfterVerification(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (id, email, email_verified_at, status)
             VALUES (1, 'old@example.com', '2026-01-01 00:00:00', 'actif')"
        );
        $this->db->exec(
            "INSERT INTO email_change_requests (user_id, pending_email, created_at)
             VALUES (1, 'new@example.com', CURRENT_TIMESTAMP)"
        );
        $tokenHash = hash('sha256', 'email-change-token');
        $this->model->createToken(
            1,
            'new@example.com',
            $tokenHash,
            gmdate('Y-m-d H:i:s', time() + 1800)
        );

        $before = $this->db->query('SELECT email FROM utilisateur WHERE id = 1');
        $this->assertNotFalse($before);
        $this->assertSame('old@example.com', $before->fetchColumn());

        $verified = $this->model->verifyToken($tokenHash, gmdate('Y-m-d H:i:s'));

        $this->assertSame('new@example.com', $verified['email'] ?? null);
        $after = $this->db->query('SELECT email FROM utilisateur WHERE id = 1');
        $this->assertNotFalse($after);
        $this->assertSame('new@example.com', $after->fetchColumn());
        $requests = $this->db->query('SELECT COUNT(*) FROM email_change_requests');
        $this->assertNotFalse($requests);
        $this->assertSame(0, (int) $requests->fetchColumn());
    }

    public function testExpiredTokenIsRejected(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (id, email, status)
             VALUES (1, 'user@example.com', 'actif')"
        );
        $tokenHash = hash('sha256', 'expired-verification-token');
        $this->model->createToken(
            1,
            'user@example.com',
            $tokenHash,
            gmdate('Y-m-d H:i:s', time() - 1)
        );

        $this->assertNull($this->model->verifyToken($tokenHash, gmdate('Y-m-d H:i:s')));
    }

    public function testResendLimitIsAppliedPerIp(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue($this->model->registerRequest('192.0.2.1'));
        }

        $this->assertFalse($this->model->registerRequest('192.0.2.1'));
        $this->assertTrue($this->model->registerRequest('192.0.2.2'));
    }
}
