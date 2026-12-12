<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;
<<<<<<< HEAD
use flight\database\SimplePdo;
use PDO;
=======
use DomainException;
use flight\database\SimplePdo;
>>>>>>> origin/Tsiky
use PHPUnit\Framework\TestCase;

class UtilisateurModelTest extends TestCase
{
<<<<<<< HEAD
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
=======
    public function testManagerAccountCreationUsesRoleAndNeverChangesExistingAccount(): void
    {
        $db = $this->createDatabase();
        $db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES ('Client', 'Existant', 'existing@example.com', 'old-hash', 1)"
        );
        $model = new UtilisateurModel($db);
        $newPasswordHash = password_hash('strong-manager-password', PASSWORD_DEFAULT);

        $managerId = $model->creerGestionnaire(
            'Gestionnaire',
            'Demo',
            'manager@example.com',
            $newPasswordHash
        );

        $managerStatement = $db->prepare(
            'SELECT u.email, u.mot_de_passe, r.nom AS role
             FROM utilisateur u
             INNER JOIN role r ON r.id = u.role_id
             WHERE u.id = :id'
        );
        $managerStatement->execute([':id' => $managerId]);
        $manager = $managerStatement->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($manager);
        self::assertSame('manager@example.com', $manager['email']);
        self::assertSame('GESTIONNAIRE', $manager['role']);
        self::assertTrue(password_verify('strong-manager-password', $manager['mot_de_passe']));

        try {
            $model->creerGestionnaire(
                'Modified',
                'Account',
                'existing@example.com',
                password_hash('another-password', PASSWORD_DEFAULT)
            );
            self::fail('An existing account must never be overwritten.');
        } catch (DomainException $exception) {
            self::assertSame('Cet e-mail est déjà utilisé.', $exception->getMessage());
        }

        $existingStatement = $db->query(
            "SELECT nom, prenom, email, mot_de_passe, role_id
             FROM utilisateur WHERE email = 'existing@example.com'"
        );
        self::assertNotFalse($existingStatement);
        $existing = $existingStatement->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($existing);
        self::assertSame('Client', $existing['nom']);
        self::assertSame('Existant', $existing['prenom']);
        self::assertSame('old-hash', $existing['mot_de_passe']);
        self::assertSame(1, (int) $existing['role_id']);
    }

    public function testFindByEmailReturnsRoleAndTreatsNullRoleAsOrdinaryUser(): void
    {
        $db = $this->createDatabase();
        $db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES
                ('Manager', 'A', 'manager@example.com', 'hash', 2),
                ('Client', 'B', 'client@example.com', 'hash', NULL)"
        );
        $model = new UtilisateurModel($db);

        $manager = $model->findByEmail('manager@example.com');
        $client = $model->findByEmail('client@example.com');
        self::assertIsArray($manager);
        self::assertIsArray($client);
        self::assertSame('GESTIONNAIRE', $manager['role']);
        self::assertSame('USER', $client['role']);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
>>>>>>> origin/Tsiky
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL UNIQUE
            )'
        );
<<<<<<< HEAD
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
=======
        $db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER'), (2, 'GESTIONNAIRE')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                role_id INTEGER
            )'
        );

        return $db;
>>>>>>> origin/Tsiky
    }
}
