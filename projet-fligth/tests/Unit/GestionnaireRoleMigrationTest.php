<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\TestCase;

class GestionnaireRoleMigrationTest extends TestCase
{
    public function testMigrationAddsManagerRoleIdempotentlyWithoutChangingUsers(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec(
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL UNIQUE,
                description TEXT
            )'
        );
        $db->exec(
            "INSERT INTO role (nom) VALUES ('ADMIN'), ('USER')"
        );
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                email TEXT NOT NULL,
                role_id INTEGER NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO utilisateur (id, email, role_id)
             VALUES (11, 'existing@example.com', 2)"
        );

        $migration = file_get_contents(
            dirname(__DIR__, 2) . '/app/migrations/20261211091800_add_gestionnaire_role.sql'
        );
        self::assertNotFalse($migration);

        $db->exec($migration);
        $db->exec($migration);

        $rolesStatement = $db->query('SELECT nom FROM role ORDER BY nom');
        self::assertNotFalse($rolesStatement);
        $roles = $rolesStatement->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame(['ADMIN', 'GESTIONNAIRE', 'USER'], $roles);

        $existingUserStatement = $db->query(
            "SELECT email, role_id FROM utilisateur WHERE id = 11"
        );
        self::assertNotFalse($existingUserStatement);
        $existingUser = $existingUserStatement->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($existingUser);
        self::assertSame('existing@example.com', $existingUser['email']);
        self::assertSame(2, (int) $existingUser['role_id']);
        $countStatement = $db->query('SELECT COUNT(*) FROM utilisateur');
        self::assertNotFalse($countStatement);
        self::assertSame(1, (int) $countStatement->fetchColumn());
    }
}
