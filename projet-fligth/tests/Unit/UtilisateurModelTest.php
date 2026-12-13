<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;
use DomainException;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class UtilisateurModelTest extends TestCase
{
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

    public function testProfilePreferencesAndPasswordChangesAreValidatedAndPersisted(): void
    {
        $db = $this->createDatabase();
        $passwordHash = password_hash('old-password', PASSWORD_DEFAULT);
        $db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES ('Rakoto', 'Aina', 'aina@example.com', "
             . $db->quote($passwordHash) . ', 1)'
        );
        $model = new UtilisateurModel($db);
        $id = (int) $db->lastInsertId();

        $model->modifierProfil(
            $id,
            'Rakoto',
            'Aina',
            'Aina.Rakoto@example.com',
            '0340000000',
            'Lot II M 12',
            'Antananarivo'
        );
        $profile = $model->findById($id);
        self::assertIsArray($profile);
        self::assertSame('aina.rakoto@example.com', $profile['email']);
        self::assertSame('Antananarivo', $profile['ville']);

        $model->enregistrerPreferences($id, false, 'mg');
        $profile = $model->findById($id);
        self::assertIsArray($profile);
        self::assertSame(0, (int) $profile['notifications_email']);
        self::assertSame('mg', $profile['langue']);

        $model->changerMotDePasse(
            $id,
            'old-password',
            'new-password-123',
            'new-password-123'
        );
        $account = $model->findByEmail('aina.rakoto@example.com');
        self::assertIsArray($account);
        self::assertTrue(password_verify('new-password-123', $account['mot_de_passe']));

        $this->expectException(DomainException::class);
        $model->enregistrerPreferences($id, true, 'invalid');
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL UNIQUE
            )'
        );
        $db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER'), (2, 'GESTIONNAIRE')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                role_id INTEGER,
                telephone TEXT,
                adresse TEXT,
                ville TEXT,
                notifications_email INTEGER NOT NULL DEFAULT 1,
                langue TEXT NOT NULL DEFAULT \'fr\',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        return $db;
    }
}
