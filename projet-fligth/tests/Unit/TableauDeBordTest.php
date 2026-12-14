<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Client;
use App\Model\Commande;
use App\Model\Historique;
use App\Model\Produit;
use App\Model\TableauDeBord;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class TableauDeBordTest extends TestCase
{
    public function testDashboardKeepsPersonalStatisticsAndSharedCategoryTotals(): void
    {
        $db = $this->database();
        $userId = $this->createUser($db, 'dashboard-owner@example.com');
        $otherUserId = $this->createUser($db, 'dashboard-other@example.com');
        $userCategoryId = $this->createPersonalCategory($db, $userId, 'Mes voyages');
        $otherCategoryId = $this->createPersonalCategory($db, $otherUserId, 'Autres voyages');
        $this->createSouvenir($db, $userId, $userCategoryId, 'Mon souvenir', true);
        $this->createSouvenir($db, $otherUserId, $otherCategoryId, 'Souvenir privé', false);

        $productCategoryId = $this->createProductCategory($db);
        $productId = (new Produit($db))->ajouter(
            'Produit',
            'Description',
            $productCategoryId,
            3000,
            8,
            null,
            true,
            $userId
        );
        $clients = new Client($db);
        $userClientId = $clients->ajouter(
            'Owner',
            'User',
            'dashboard-owner@example.com',
            null,
            'Adresse',
            null,
            null,
            $userId
        );
        $otherClientId = $clients->ajouter(
            'Other',
            'User',
            'dashboard-other@example.com',
            null,
            'Adresse',
            null,
            null,
            $otherUserId
        );
        $orders = new Commande($db);
        $orders->creer($userClientId, 'Adresse', [
            ['produit_id' => $productId, 'quantite' => 1],
        ], $userId);
        $otherOrderId = $orders->creer($otherClientId, 'Adresse', [
            ['produit_id' => $productId, 'quantite' => 1],
        ], $otherUserId);
        $orders->annuler($otherOrderId, $otherUserId);

        $activities = new Historique($db);
        $activities->enregistrer($userId, 'Action privée');
        $activities->enregistrer($otherUserId, 'Action d’un autre compte');

        $dashboard = new TableauDeBord($db);
        self::assertSame([
            'souvenirs' => 1,
            'favoris' => 1,
            'categories' => 2,
            'commandes' => 1,
            'commandes_en_cours' => 1,
        ], $dashboard->statistiques($userId));
        self::assertSame([
            'souvenirs' => 1,
            'favoris' => 0,
            'categories' => 2,
            'commandes' => 1,
            'commandes_en_cours' => 0,
        ], $dashboard->statistiques($otherUserId));

        $distribution = $dashboard->souvenirsParCategorie($userId);
        self::assertCount(2, $distribution);
        self::assertSame('Mes voyages', $distribution[0]['nom']);
        self::assertSame(1, $distribution[0]['nombre_souvenirs']);
        self::assertSame(0, $distribution[1]['nombre_souvenirs']);
        self::assertSame('Mon souvenir', $dashboard->derniersSouvenirs($userId)[0]['titre']);
        self::assertSame('Action privée', $activities->derniersPour($userId)[0]['action']);
    }

    public function testDashboardQueriesWorkWithLegacySharedCategorySchema(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE categorie (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE souvenir (
                id INTEGER PRIMARY KEY,
                titre TEXT NOT NULL,
                date_souvenir TEXT NOT NULL,
                lieu TEXT,
                categorie_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                favori INTEGER NOT NULL DEFAULT 0,
                deleted_at TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE commande (
                id INTEGER PRIMARY KEY,
                utilisateur_id INTEGER NOT NULL,
                statut TEXT NOT NULL
            )'
        );
        $db->exec("INSERT INTO categorie (id, nom) VALUES (1, 'Album'), (2, 'Cadre')");
        $db->exec(
            "INSERT INTO souvenir (
                id, titre, date_souvenir, lieu, categorie_id, utilisateur_id, favori
             ) VALUES
                (1, 'Souvenir A', '2026-01-01', 'Paris', 1, 5, 1),
                (2, 'Souvenir B', '2026-01-02', 'Lyon', 2, 9, 0)"
        );
        $db->exec(
            "INSERT INTO commande (id, utilisateur_id, statut) VALUES
                (1, 5, 'validated'),
                (2, 9, 'draft')"
        );

        $dashboard = new TableauDeBord($db);

        self::assertSame([
            'souvenirs' => 1,
            'favoris' => 1,
            'categories' => 2,
            'commandes' => 1,
            'commandes_en_cours' => 1,
        ], $dashboard->statistiques(5));

        $distribution = $dashboard->souvenirsParCategorie(5);
        self::assertCount(2, $distribution);
        self::assertSame('Album', $distribution[0]['nom']);
        self::assertSame(1, $distribution[0]['nombre_souvenirs']);
        self::assertSame(0, $distribution[1]['nombre_souvenirs']);
        self::assertSame('Souvenir A', $dashboard->derniersSouvenirs(5)[0]['titre']);
    }

    private function database(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $files = glob(dirname(__DIR__, 2) . '/app/migrations/*.sql');
        self::assertNotFalse($files);
        sort($files);
        foreach ($files as $file) {
            $sql = file_get_contents($file);
            self::assertNotFalse($sql);
            $db->exec($sql);
        }

        return $db;
    }

    private function createUser(SimplePdo $db, string $email): int
    {
        $statement = $db->prepare(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             SELECT 'Test', 'User', :email, 'hash', id
             FROM role WHERE nom = 'USER' LIMIT 1"
        );
        $statement->execute([':email' => $email]);

        return (int) $db->lastInsertId();
    }

    private function createPersonalCategory(SimplePdo $db, int $userId, string $name): int
    {
        $statement = $db->prepare(
            'INSERT INTO categorie (nom, utilisateur_id) VALUES (:nom, :utilisateur_id)'
        );
        $statement->execute([':nom' => $name, ':utilisateur_id' => $userId]);

        return (int) $db->lastInsertId();
    }

    private function createSouvenir(
        SimplePdo $db,
        int $userId,
        int $categoryId,
        string $title,
        bool $favorite
    ): void {
        $statement = $db->prepare(
            'INSERT INTO souvenir (
                titre, description, lieu, date_souvenir, categorie_id,
                utilisateur_id, favori
             ) VALUES (
                :titre, :description, :lieu, :date_souvenir, :categorie_id,
                :utilisateur_id, :favori
             )'
        );
        $statement->execute([
            ':titre' => $title,
            ':description' => 'Description',
            ':lieu' => 'Antananarivo',
            ':date_souvenir' => '2026-07-12',
            ':categorie_id' => $categoryId,
            ':utilisateur_id' => $userId,
            ':favori' => $favorite ? 1 : 0,
        ]);
    }

    private function createProductCategory(SimplePdo $db): int
    {
        $statement = $db->prepare(
            'INSERT INTO categorie_produit (nom, description) VALUES (:nom, :description)'
        );
        $statement->execute([':nom' => 'Test', ':description' => 'Test']);

        return (int) $db->lastInsertId();
    }
}
