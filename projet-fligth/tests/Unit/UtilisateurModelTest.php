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
                role_id INTEGER,
                status TEXT NOT NULL DEFAULT \'actif\'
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

    public function testFindByEmailReturnsActiveUser(): void
    {
        $model = new UtilisateurModel($this->db);
        $model->creer('Doe', 'John', 'active@example.com', 'hash');

        $utilisateur = $model->findByEmail('active@example.com');

        $this->assertIsArray($utilisateur);
        $this->assertSame('active@example.com', $utilisateur['email']);
        $this->assertSame('USER', $utilisateur['role']);
    }

    public function testFindByEmailAcceptsLegacyActiveStatus(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id, status)
             VALUES ('Doe', 'John', 'legacy@example.com', 'hash', 1, 'active')"
        );

        $model = new UtilisateurModel($this->db);
        $utilisateur = $model->findByEmail('legacy@example.com');

        $this->assertIsArray($utilisateur);
        $this->assertSame('legacy@example.com', $utilisateur['email']);
    }

    public function testFindByEmailIgnoresInactiveUser(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id, status)
             VALUES ('Doe', 'John', 'inactive@example.com', 'hash', 1, 'inactif')"
        );

        $model = new UtilisateurModel($this->db);

        $this->assertFalse($model->findByEmail('inactive@example.com'));
    }

    public function testDesactiverSetsInactiveStatus(): void
    {
        $model = new UtilisateurModel($this->db);
        $id = $model->creer('Doe', 'John', 'deactivate@example.com', 'hash');

        $this->assertTrue($model->desactiver($id));
        $this->assertFalse($model->findByEmail('deactivate@example.com'));
    }
}
