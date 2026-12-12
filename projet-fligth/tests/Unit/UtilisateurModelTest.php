<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;
use DomainException;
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
        $this->db->exec(
            "INSERT INTO role (id, nom)
             VALUES (1, 'USER'), (2, 'ADMIN'), (3, 'GESTIONNAIRE')"
        );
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
        $this->db->exec(
            'CREATE TABLE email_change_requests (
                user_id INTEGER PRIMARY KEY,
                pending_email TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
    }

    public function testManagerAccountCreationUsesRoleAndNeverChangesExistingAccount(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES ('Client', 'Existant', 'existing@example.com', 'old-hash', 1)"
        );
        $model = new UtilisateurModel($this->db);
        $newPasswordHash = password_hash('strong-manager-password', PASSWORD_DEFAULT);

        $managerId = $model->creerGestionnaire(
            'Gestionnaire',
            'Demo',
            'manager@example.com',
            $newPasswordHash
        );

        $managerStatement = $this->db->prepare(
            'SELECT u.email, u.mot_de_passe, r.nom AS role
             FROM utilisateur u
             INNER JOIN role r ON r.id = u.role_id
             WHERE u.id = :id'
        );
        $managerStatement->execute([':id' => $managerId]);
        $manager = $managerStatement->fetch(PDO::FETCH_ASSOC);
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

        $existingStatement = $this->db->query(
            "SELECT nom, prenom, mot_de_passe, role_id
             FROM utilisateur WHERE email = 'existing@example.com'"
        );
        self::assertNotFalse($existingStatement);
        $existing = $existingStatement->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($existing);
        self::assertSame('Client', $existing['nom']);
        self::assertSame('Existant', $existing['prenom']);
        self::assertSame('old-hash', $existing['mot_de_passe']);
        self::assertSame(1, (int) $existing['role_id']);
    }

    public function testFindByEmailReturnsManagerRoleAndNullForRolelessUser(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES
                ('Manager', 'A', 'manager@example.com', 'hash', 3),
                ('Client', 'B', 'client@example.com', 'hash', NULL)"
        );
        $model = new UtilisateurModel($this->db);

        $manager = $model->findByEmail('manager@example.com');
        $client = $model->findByEmail('client@example.com');
        self::assertIsArray($manager);
        self::assertIsArray($client);
        self::assertSame('GESTIONNAIRE', $manager['role']);
        self::assertNull($client['role']);
    }

    public function testCreerAvecRoleAdminStoresAdminRole(): void
    {
        $model = new UtilisateurModel($this->db);
        $id = $model->creerAvecRole('Doe', 'John', 'admin@example.com', 'hash', 'ADMIN');
        $stmt = $this->db->prepare('SELECT role_id FROM utilisateur WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::assertSame(2, (int) $stmt->fetchColumn());
    }

    public function testCreerUsesUserRoleByDefault(): void
    {
        $model = new UtilisateurModel($this->db);
        $id = $model->creer('Doe', 'Jane', 'jane@example.com', 'hash');
        $stmt = $this->db->prepare('SELECT role_id FROM utilisateur WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::assertSame(1, (int) $stmt->fetchColumn());
    }

    public function testCreerAvecRoleRejectsUnknownRole(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new UtilisateurModel($this->db))->creerAvecRole(
            'Doe',
            'John',
            'john@example.com',
            'hash',
            'SUPERADMIN'
        );
    }

    public function testRolesAreLoadedFromDatabaseAndExistingRolesCanBeAssigned(): void
    {
        $model = new UtilisateurModel($this->db);
        self::assertSame(['ADMIN', 'GESTIONNAIRE', 'USER'], $model->getRoles());

        $id = $model->creer('Doe', 'Jane', 'jane@example.com', 'hash');
        self::assertTrue($model->mettreAJour($id, 'Doe', 'Jane', 'GESTIONNAIRE', 'actif'));
        $utilisateur = $model->findById($id);
        self::assertIsArray($utilisateur);
        self::assertSame('GESTIONNAIRE', $utilisateur['role']);
    }

    public function testFindByEmailReturnsActiveUser(): void
    {
        $model = new UtilisateurModel($this->db);
        $model->creer('Doe', 'John', 'active@example.com', 'hash');

        $utilisateur = $model->findByEmail('active@example.com');
        self::assertIsArray($utilisateur);
        self::assertSame('active@example.com', $utilisateur['email']);
        self::assertSame('USER', $utilisateur['role']);
    }

    public function testFindByEmailAcceptsLegacyActiveStatus(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id, status)
             VALUES ('Doe', 'John', 'legacy@example.com', 'hash', 1, 'active')"
        );

        $utilisateur = (new UtilisateurModel($this->db))->findByEmail('legacy@example.com');
        self::assertIsArray($utilisateur);
        self::assertSame('legacy@example.com', $utilisateur['email']);
    }

    public function testFindByEmailIgnoresInactiveUser(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id, status)
             VALUES ('Doe', 'John', 'inactive@example.com', 'hash', 1, 'inactif')"
        );

        self::assertFalse(
            (new UtilisateurModel($this->db))->findByEmail('inactive@example.com')
        );
    }

    public function testDesactiverSetsInactiveStatus(): void
    {
        $model = new UtilisateurModel($this->db);
        $id = $model->creer('Doe', 'John', 'deactivate@example.com', 'hash');

        self::assertTrue($model->desactiver($id));
        self::assertFalse($model->findByEmail('deactivate@example.com'));
    }

    public function testRechercherFiltreParRole(): void
    {
        $model = new UtilisateurModel($this->db);
        $model->creerAvecRole('Admin', 'Alice', 'alice@example.com', 'hash', 'ADMIN');
        $model->creer('User', 'Bob', 'bob@example.com', 'hash');

        $admins = $model->rechercher('', 'ADMIN', 'tous', 10, 0);
        self::assertCount(1, $admins);
        self::assertSame('alice@example.com', $admins[0]['email']);
        self::assertSame(1, $model->compterRecherche('', 'ADMIN', 'tous'));
    }

    public function testRechercherParTexteEtStatut(): void
    {
        $model = new UtilisateurModel($this->db);
        $model->creer('Martin', 'Alice', 'alice@example.com', 'hash');
        $id = (int) $this->db->lastInsertId();
        $model->creer('Durand', 'Bob', 'bob@example.com', 'hash');
        $model->desactiver($id);

        self::assertCount(0, $model->rechercher('Alice', '', 'actif', 10, 0));
        $inactifs = $model->rechercher('Alice', '', 'inactif', 10, 0);
        self::assertCount(1, $inactifs);
        self::assertSame('alice@example.com', $inactifs[0]['email']);
        self::assertSame(1, $model->compterRecherche('Alice', '', 'inactif'));
    }

    public function testRechercherPagination(): void
    {
        $model = new UtilisateurModel($this->db);
        for ($i = 1; $i <= 3; $i++) {
            $model->creer('Nom' . $i, 'Prenom' . $i, 'u' . $i . '@example.com', 'hash');
        }

        self::assertCount(2, $model->rechercher('', '', 'tous', 2, 0));
        self::assertCount(1, $model->rechercher('', '', 'tous', 2, 2));
        self::assertSame(3, $model->compterRecherche('', '', 'tous'));
    }
}
