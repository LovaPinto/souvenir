<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

class CommerceMigrationTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY)');
        $this->db->exec(
            'CREATE TABLE souvenir (
                id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                UNIQUE (id, utilisateur_id),
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id)
            )'
        );

        $migration = file_get_contents(
            dirname(__DIR__, 2) . '/app/migrations/20261211060700_create_commerce_schema.sql'
        );
        if ($migration === false) {
            self::fail('Unable to read the commerce migration.');
        }

        $this->db->exec($migration);
    }

    public function testMigrationAddsTablesAndIndexesWithoutReplacingExistingTables(): void
    {
        $migration = file_get_contents(
            dirname(__DIR__, 2) . '/app/migrations/20261211060700_create_commerce_schema.sql'
        );
        if ($migration === false) {
            self::fail('Unable to read the commerce migration.');
        }
        $this->db->exec($migration);

        $tables = $this->queryAll(
            "SELECT name FROM sqlite_master
             WHERE type = 'table' AND name NOT LIKE 'sqlite_%'
             ORDER BY name",
            PDO::FETCH_COLUMN
        );

        foreach ([
            'utilisateur',
            'souvenir',
            'categorie_produit',
            'produit',
            'commande',
            'commande_detail',
            'commande_souvenir',
            'historique_commande',
        ] as $table) {
            $this->assertContains($table, $tables);
        }

        $this->assertSame(
            ['souvenir', 'utilisateur'],
            array_column(
                $this->queryAll(
                    "SELECT name FROM sqlite_master
                     WHERE type = 'table' AND name IN ('utilisateur', 'souvenir')
                     ORDER BY name",
                    PDO::FETCH_ASSOC
                ),
                'name'
            )
        );

        $indexes = $this->queryAll(
            "SELECT name FROM sqlite_master WHERE type = 'index'",
            PDO::FETCH_COLUMN
        );
        $this->assertContains('idx_produit_prix', $indexes);
        $this->assertContains('idx_commande_utilisateur_date', $indexes);
        $this->assertContains('idx_historique_commande_date', $indexes);
    }

    public function testPricesQuantitiesAndStockMustBeValidIntegers(): void
    {
        $this->db->exec("INSERT INTO categorie_produit (nom) VALUES ('Album')");

        $this->assertRejected(
            "INSERT INTO produit (nom, description, categorie_produit_id, prix_ariary, stock)
             VALUES ('Produit', 'Description', 1, 0, 1)"
        );
        $this->assertRejected(
            "INSERT INTO produit (nom, description, categorie_produit_id, prix_ariary, stock)
             VALUES ('Produit', 'Description', 1, -1, 1)"
        );
        $this->assertRejected(
            "INSERT INTO produit (nom, description, categorie_produit_id, prix_ariary, stock)
             VALUES ('Produit', 'Description', 1, 1000, -1)"
        );
        $this->db->exec(
            "INSERT INTO produit (nom, description, categorie_produit_id, prix_ariary, stock)
             VALUES ('Produit valide', 'Description', 1, 1000, 0)"
        );

        $this->db->exec("INSERT INTO utilisateur (id) VALUES (1)");
        $this->db->exec(
            "INSERT INTO commande (reference, utilisateur_id, adresse_livraison)
             VALUES ('CMD-001', 1, 'Antananarivo')"
        );
        $this->assertRejected(
            'INSERT INTO commande_detail (
                commande_id, utilisateur_id, produit_id, quantite, prix_unitaire_ariary
             ) VALUES (1, 1, 1, 0, 1000)'
        );
        $this->assertRejected(
            'INSERT INTO commande_detail (
                commande_id, utilisateur_id, produit_id, quantite, prix_unitaire_ariary
             ) VALUES (1, 1, 1, 1, 0)'
        );
    }

    public function testOrderAndSouvenirForeignKeysEnforceOwnershipAndValidStatuses(): void
    {
        $this->db->exec('INSERT INTO utilisateur (id) VALUES (1), (2)');
        $this->db->exec(
            "INSERT INTO souvenir (id, utilisateur_id) VALUES (10, 1), (20, 2)"
        );
        $this->db->exec("INSERT INTO categorie_produit (nom) VALUES ('Album')");
        $this->db->exec(
            "INSERT INTO produit (nom, description, categorie_produit_id, prix_ariary, stock)
             VALUES ('Album photo', 'Description', 1, 5000, 2)"
        );
        $this->db->exec(
            "INSERT INTO commande (reference, utilisateur_id, adresse_livraison)
             VALUES ('CMD-001', 1, 'Antananarivo')"
        );
        $this->db->exec(
            'INSERT INTO commande_detail (
                commande_id, utilisateur_id, produit_id, quantite, prix_unitaire_ariary
             ) VALUES (1, 1, 1, 1, 5000)'
        );
        $this->db->exec(
            "INSERT INTO commande_souvenir (commande_id, commande_detail_id, utilisateur_id, souvenir_id)
             VALUES (1, 1, 1, 10)"
        );

        $this->assertRejected(
            "INSERT INTO commande (reference, utilisateur_id, adresse_livraison)
             VALUES ('CMD-002', 999, 'Antananarivo')"
        );
        $this->assertRejected(
            "INSERT INTO commande (reference, utilisateur_id, adresse_livraison, statut)
             VALUES ('CMD-003', 1, 'Antananarivo', 'inconnu')"
        );
        $this->assertRejected(
            'INSERT INTO commande_souvenir (commande_id, commande_detail_id, utilisateur_id, souvenir_id)
             VALUES (1, 1, 1, 20)'
        );

        $this->assertSame(
            [],
            $this->queryAll('PRAGMA foreign_key_check', PDO::FETCH_ASSOC)
        );
    }

    private function assertRejected(string $sql): void
    {
        try {
            $this->db->exec($sql);
        } catch (PDOException $exception) {
            $this->assertNotSame('', $exception->getMessage());
            return;
        }

        self::fail('Expected SQLite to reject invalid commerce data.');
    }

    /**
     * @return array<int, mixed>
     */
    private function queryAll(string $sql, int $fetchMode): array
    {
        $statement = $this->db->query($sql);
        if ($statement === false) {
            self::fail('SQLite query failed: ' . $sql);
        }

        return $statement->fetchAll($fetchMode);
    }
}
