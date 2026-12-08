<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class UtilisateurModelTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL UNIQUE
            )'
        );
        $this->db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER'), (2, 'ADMIN')");
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT,
                prenom TEXT,
                email TEXT,
                mot_de_passe TEXT,
                role_id INTEGER
            )'
        );
    }

    public function testCreerAvecRoleAdminStoresAdminRole(): void
    {
        $model = new UtilisateurModel($this->db);

        $id = $model->creerAvecRole(
            'Doe',
            'John',
            'admin@example.com',
            'hash',
            'ADMIN'
        );

        $stmt = $this->db->prepare(
            'SELECT role_id FROM utilisateur WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        $this->assertSame(2, (int) $stmt->fetchColumn());
    }

    public function testCreerUsesUserRoleByDefault(): void
    {
        $model = new UtilisateurModel($this->db);

        $id = $model->creer('Doe', 'Jane', 'jane@example.com', 'hash');

        $stmt = $this->db->prepare(
            'SELECT role_id FROM utilisateur WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        $this->assertSame(1, (int) $stmt->fetchColumn());
    }

    public function testCreerAvecRoleRejectsUnknownRole(): void
    {
        $model = new UtilisateurModel($this->db);

        $this->expectException(\InvalidArgumentException::class);

        $model->creerAvecRole(
            'Doe',
            'John',
            'john@example.com',
            'hash',
            'SUPERADMIN'
        );
    }
}
