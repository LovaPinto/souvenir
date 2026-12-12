<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\CategorieProduit;
use DomainException;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class CategorieProduitTest extends TestCase
{
    private SimplePdo $db;

    private CategorieProduit $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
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
        $this->db->exec(
            'CREATE TABLE categorie (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL
            )'
        );
        $this->db->exec("INSERT INTO categorie (id, nom) VALUES (9, 'Souvenirs privés')");

        $commerceMigration = file_get_contents(
            dirname(__DIR__, 2) . '/app/migrations/20261211060700_create_commerce_schema.sql'
        );
        $softDeleteMigration = file_get_contents(
            dirname(__DIR__, 2) . '/app/migrations/20261211095000_add_product_category_soft_delete.sql'
        );
        if ($commerceMigration === false || $softDeleteMigration === false) {
            self::fail('Unable to read product category migrations.');
        }

        $this->db->exec($commerceMigration);
        $this->db->exec($softDeleteMigration);
        $this->model = new CategorieProduit($this->db);
    }

    public function testCategoriesCanBeCreatedUpdatedAndDuplicateNamesAreRejected(): void
    {
        $id = $this->model->ajouter('Albums', 'Albums photo');
        $category = $this->model->getById($id);

        self::assertIsArray($category);
        self::assertSame('Albums', $category['nom']);
        self::assertSame('Albums photo', $category['description']);

        try {
            $this->model->ajouter('albums', null);
            self::fail('Category names must be unique regardless of case.');
        } catch (DomainException $exception) {
            self::assertSame('Une catégorie porte déjà ce nom.', $exception->getMessage());
        }

        self::assertTrue($this->model->modifier($id, 'Livres photo', null));
        $updated = $this->model->getById($id);
        self::assertIsArray($updated);
        self::assertSame('Livres photo', $updated['nom']);
        self::assertNull($updated['description']);

        self::assertSame(
            'Souvenirs privés',
            $this->queryValue("SELECT nom FROM categorie WHERE id = 9")
        );
    }

    public function testSearchSortProductCountsAndPaginationUseOnlyActiveCategories(): void
    {
        $albumId = $this->model->ajouter('Album', 'Livre photo');
        $frameId = $this->model->ajouter('Cadre', null);
        $cardId = $this->model->ajouter('Carte', null);

        $this->addProduct('Album couverture', $albumId);
        $this->addProduct('Album famille', $albumId);
        $this->addProduct('Cadre bois', $frameId);

        $categories = $this->model->lister('', 'produits_desc', 2, 0);
        self::assertCount(2, $categories);
        self::assertSame('Album', $categories[0]['nom']);
        self::assertSame(2, (int) $categories[0]['nombre_produits']);
        self::assertSame(3, $this->model->compterActives());
        self::assertSame(3, $this->model->compterActives('a'));

        $alphabetical = $this->model->lister('a', 'nom_asc', 10, 0);
        self::assertSame(['Album', 'Cadre', 'Carte'], array_column($alphabetical, 'nom'));

        self::assertTrue($this->model->supprimerLogiquementSiInutilisee($cardId));
        self::assertSame(2, $this->model->compterActives());
        self::assertNull($this->model->getById($cardId));
    }

    public function testCategoriesWithProductsCannotBeSoftDeletedOrPhysicallyRemoved(): void
    {
        $categoryId = $this->model->ajouter('Utilisée', null);
        $this->addProduct('Produit lié', $categoryId);

        self::assertFalse($this->model->supprimerLogiquementSiInutilisee($categoryId));

        $category = $this->model->getById($categoryId);
        self::assertIsArray($category);
        self::assertSame(1, (int) $category['nombre_produits']);
        self::assertNull($category['deleted_at']);
        self::assertSame(1, (int) $this->queryValue(
            'SELECT COUNT(*) FROM categorie_produit WHERE id = ' . $categoryId
        ));
    }

    private function addProduct(string $name, int $categoryId): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO produit (
                nom, description, categorie_produit_id, prix_ariary, stock
             ) VALUES (:nom, :description, :categorie_id, 1000, 1)'
        );
        $statement->execute([
            ':nom' => $name,
            ':description' => 'Produit de test',
            ':categorie_id' => $categoryId,
        ]);
    }

    /**
     * @return mixed
     */
    private function queryValue(string $sql)
    {
        $statement = $this->db->query($sql);
        self::assertNotFalse($statement);

        return $statement->fetchColumn();
    }
}
