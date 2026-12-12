<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AuditLogModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class AuditLogModelTest extends TestCase
{
    private SimplePdo $db;

    private AuditLogModel $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL UNIQUE
            )'
        );
        $this->db->exec(
            "INSERT INTO role (id, nom)
             VALUES (1, 'USER'), (2, 'ADMIN'), (3, 'GESTIONNAIRE')"
        );
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL
            )'
        );
        $this->db->exec(
            "INSERT INTO utilisateur (id, nom, prenom)
             VALUES (1, 'Admin', 'Alice'), (2, 'Doe', 'Jane')"
        );
        $this->db->exec(
            'CREATE TABLE "AuditLog" (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER,
                subject_user_id INTEGER,
                action TEXT NOT NULL,
                target_type TEXT NOT NULL,
                target_id INTEGER,
                details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $this->model = new AuditLogModel($this->db);
    }

    public function testRecordsFailedLoginWithoutCredentialsOrNetworkData(): void
    {
        $this->model->recordFailedLogin(2);

        $stmt = $this->db->query(
            'SELECT actor_user_id, subject_user_id, action, details
             FROM "AuditLog"'
        );
        $this->assertNotFalse($stmt);
        $entry = $stmt->fetch(\PDO::FETCH_ASSOC);

        $this->assertIsArray($entry);
        $this->assertNull($entry['actor_user_id']);
        $this->assertSame(2, (int) $entry['subject_user_id']);
        $this->assertSame('login_failed', $entry['action']);
        $this->assertNull($entry['details']);

        $columns = $this->db->query('PRAGMA table_info("AuditLog")');
        $this->assertNotFalse($columns);
        $columnNames = array_column($columns->fetchAll(\PDO::FETCH_ASSOC), 'name');
        $this->assertNotContains('email', $columnNames);
        $this->assertNotContains('password', $columnNames);
        $this->assertNotContains('token', $columnNames);
        $this->assertNotContains('ip_address', $columnNames);
    }

    public function testRecordsRoleChangesAndBothDeletionTypes(): void
    {
        $this->model->recordRoleChange(1, 2, 'USER', 'ADMIN');
        $this->model->recordSoftDeletion(1, 'user', 2, 2);
        $this->model->recordPermanentDeletion(1, 'category', 7);

        $stmt = $this->db->query(
            'SELECT action, target_type, target_id, details
             FROM "AuditLog" ORDER BY id'
        );
        $this->assertNotFalse($stmt);
        $entries = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $this->assertSame('role_changed', $entries[0]['action']);
        $this->assertSame(
            ['old_role' => 'USER', 'new_role' => 'ADMIN'],
            json_decode((string) $entries[0]['details'], true, 512, JSON_THROW_ON_ERROR)
        );
        $this->assertSame(['soft_delete', 'permanent_delete'], [
            $entries[1]['action'],
            $entries[2]['action'],
        ]);
        $this->assertSame('user', $entries[1]['target_type']);
        $this->assertSame('category', $entries[2]['target_type']);
    }

    public function testRecordsRoleChangesForAnyRoleStoredInDatabase(): void
    {
        $this->model->recordRoleChange(1, 2, 'USER', 'GESTIONNAIRE');

        $stmt = $this->db->query(
            'SELECT details FROM "AuditLog" WHERE action = \'role_changed\''
        );
        $this->assertNotFalse($stmt);
        $this->assertSame(
            ['old_role' => 'USER', 'new_role' => 'GESTIONNAIRE'],
            json_decode((string) $stmt->fetchColumn(), true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function testFiltersEntriesByActionUserAndDateAndPaginates(): void
    {
        $this->model->recordFailedLogin(2);
        $this->model->recordRoleChange(1, 2, 'USER', 'ADMIN');
        $this->model->recordSoftDeletion(1, 'user', 2, 2);

        $today = gmdate('Y-m-d');
        $tomorrow = (new \DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
        $this->db->exec(
            "UPDATE \"AuditLog\"
             SET created_at = '{$today} 12:00:00'
             WHERE action IN ('login_failed', 'role_changed')"
        );
        $this->db->exec(
            "UPDATE \"AuditLog\"
             SET created_at = '2000-01-01 12:00:00'
             WHERE action = 'soft_delete'"
        );

        $entries = $this->model->getEntries(
            'role_changed',
            2,
            $today . ' 00:00:00',
            $tomorrow . ' 00:00:00',
            10,
            0
        );

        $this->assertCount(1, $entries);
        $this->assertSame('role_changed', $entries[0]['action']);
        $this->assertSame('Alice', $entries[0]['actor_prenom']);
        $this->assertSame('Jane', $entries[0]['subject_prenom']);
        $this->assertSame(
            2,
            $this->model->countEntries('', 2, $today . ' 00:00:00', null)
        );

        $page = $this->model->getEntries('', 2, null, null, 1, 1);
        $this->assertCount(1, $page);
    }
}
