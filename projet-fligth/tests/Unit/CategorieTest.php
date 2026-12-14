<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Categorie;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class CategorieTest extends TestCase
{
    public function testLegacySharedCategoriesCanBeReadAndCreated(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE categorie (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL UNIQUE,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec(
            'CREATE TABLE souvenir (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categorie_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                deleted_at TEXT
            )'
        );
        $db->exec("INSERT INTO categorie (nom) VALUES ('Album'), ('Cadre')");
        $db->exec(
            'INSERT INTO souvenir (categorie_id, utilisateur_id) VALUES
                (1, 5),
                (1, 9),
                (2, 9)'
        );

        $model = new Categorie($db);
        $categories = $model->getAll(5);

        self::assertCount(2, $categories);
        self::assertSame(1, (int) $categories[0]['nombre_souvenirs']);
        self::assertSame(0, (int) $categories[1]['nombre_souvenirs']);

        self::assertTrue($model->ajouter('Souvenirs', 5));
        self::assertNotNull($model->getById(3, 9));
        self::assertTrue($model->modifier(3, 'Photos', 9));
        self::assertTrue($model->supprimer(3, 9));
    }

    public function testSharedCategoryCanBeCreatedWhenSchemaHasCreatorColumn(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE categorie (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec(
            'CREATE TABLE souvenir (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categorie_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                deleted_at TEXT
            )'
        );

        $model = new Categorie($db);

        self::assertTrue($model->ajouter('Album', 5));
        self::assertCount(1, $model->getAll(9));
    }
}
