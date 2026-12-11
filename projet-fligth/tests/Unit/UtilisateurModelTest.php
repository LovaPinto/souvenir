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
                status TEXT NOT NULL DEFAULT \'actif\',
                email_verified_at TEXT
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

    public function testRechercherFiltreParRole(): void
    {
        $model = new UtilisateurModel($this->db);
        $model->creerAvecRole('Admin', 'Alice', 'alice@example.com', 'hash', 'ADMIN');
        $model->creer('User', 'Bob', 'bob@example.com', 'hash');

        $admins = $model->rechercher('', 'ADMIN', 'tous', 10, 0);

        $this->assertCount(1, $admins);
        $this->assertSame('alice@example.com', $admins[0]['email']);
        $this->assertSame(1, $model->compterRecherche('', 'ADMIN', 'tous'));
    }

    public function testRechercherParTexteEtStatut(): void
    {
        $model = new UtilisateurModel($this->db);
        $model->creer('Martin', 'Alice', 'alice@example.com', 'hash');
        $id = (int) $this->db->lastInsertId();
        $model->creer('Durand', 'Bob', 'bob@example.com', 'hash');

        $model->desactiver($id);

        $this->assertCount(0, $model->rechercher('Alice', '', 'actif', 10, 0));

        $inactifs = $model->rechercher('Alice', '', 'inactif', 10, 0);

        $this->assertCount(1, $inactifs);
        $this->assertSame('alice@example.com', $inactifs[0]['email']);
        $this->assertSame(1, $model->compterRecherche('Alice', '', 'inactif'));
    }

    public function testRechercherPagination(): void
    {
        $model = new UtilisateurModel($this->db);

        for ($i = 1; $i <= 3; $i++) {
            $model->creer('Nom' . $i, 'Prenom' . $i, 'u' . $i . '@example.com', 'hash');
        }

        $this->assertCount(2, $model->rechercher('', '', 'tous', 2, 0));
        $this->assertCount(1, $model->rechercher('', '', 'tous', 2, 2));
        $this->assertSame(3, $model->compterRecherche('', '', 'tous'));
    }
}
