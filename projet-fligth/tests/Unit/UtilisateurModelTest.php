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
                role_id INTEGER
            )'
        );

        return $db;
    }
}
