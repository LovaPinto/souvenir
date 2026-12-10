<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Categorie;
use flight\database\SimplePdo;
use PDOException;
use PHPUnit\Framework\TestCase;

class CategorieModelTest extends TestCase
{
    private SimplePdo $db;
    private Categorie $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            "CREATE TABLE categorie (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )"
        );
        $this->db->exec(
            'CREATE TABLE souvenir (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categorie_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                deleted_at TEXT
            )'
        );

        $this->model = new Categorie($this->db);
    }

    public function testAjouterAndGetAllCountsSouvenirs(): void
    {
        $this->assertTrue($this->model->ajouter('Famille'));
        $familleId = (int) $this->db->lastInsertId();

        $insert = $this->db->prepare(
            'INSERT INTO souvenir (categorie_id, utilisateur_id, deleted_at)
             VALUES (?, ?, ?)'
        );
        $insert->execute([$familleId, 1, null]);
        $insert->execute([$familleId, 1, '2026-01-01']);

        $rows = $this->model->getAll();

        $this->assertCount(1, $rows);
        $this->assertSame('Famille', $rows[0]['nom']);
        $this->assertSame(1, (int) $rows[0]['nombre_souvenirs']);
    }

    public function testAjouterRejectsDuplicateName(): void
    {
        $this->model->ajouter('Voyage');

        $this->expectException(PDOException::class);

        $this->model->ajouter('voyage');
    }

    public function testCompterReturnsNumberOfCategories(): void
    {
        $this->model->ajouter('Famille');
        $this->model->ajouter('Voyage');

        $this->assertSame(2, $this->model->compter());
    }

    public function testGetByIdAndModifier(): void
    {
        $this->model->ajouter('Amis');
        $id = (int) $this->db->lastInsertId();

        $this->assertSame('Amis', $this->model->getById($id)['nom'] ?? null);

        $this->assertTrue($this->model->modifier($id, 'Copains'));
        $this->assertSame('Copains', $this->model->getById($id)['nom'] ?? null);
    }

    public function testSupprimerRefusesCategoryWithSouvenirs(): void
    {
        $this->model->ajouter('Travail');
        $id = (int) $this->db->lastInsertId();

        $insert = $this->db->prepare(
            'INSERT INTO souvenir (categorie_id, utilisateur_id, deleted_at)
             VALUES (?, ?, ?)'
        );
        $insert->execute([$id, 1, null]);

        $this->assertFalse($this->model->supprimer($id));
    }

    public function testSupprimerRemovesEmptyCategory(): void
    {
        $this->model->ajouter('Loisirs');
        $id = (int) $this->db->lastInsertId();

        $this->assertTrue($this->model->supprimer($id));
        $this->assertNull($this->model->getById($id));
    }
}
