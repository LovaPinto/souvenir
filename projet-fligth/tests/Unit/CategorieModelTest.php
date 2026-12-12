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
                nom TEXT NOT NULL COLLATE NOCASE,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (nom)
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
        $insert->execute([$familleId, 2, null]);
        $insert->execute([$familleId, 1, '2026-01-01']);

        $rows = $this->model->getAll();

        $this->assertCount(1, $rows);
        $this->assertSame('Famille', $rows[0]['nom']);
        $this->assertSame(2, (int) $rows[0]['nombre_souvenirs']);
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

    public function testGetAllFiltreAvecEtSansSouvenirs(): void
    {
        $this->model->ajouter('Avec');
        $avecId = (int) $this->db->lastInsertId();

        $this->model->ajouter('Sans');

        $insert = $this->db->prepare(
            'INSERT INTO souvenir (categorie_id, utilisateur_id, deleted_at)
             VALUES (?, ?, ?)'
        );
        $insert->execute([$avecId, 1, null]);

        $avec = $this->model->getAll('', 'avec');
        $sans = $this->model->getAll('', 'sans');

        $this->assertSame(['Avec'], array_column($avec, 'nom'));
        $this->assertSame(['Sans'], array_column($sans, 'nom'));
        $this->assertSame(1, $this->model->compter('', 'avec'));
        $this->assertSame(1, $this->model->compter('', 'sans'));
    }

    public function testGetAllPaginationEtCompterFiltre(): void
    {
        $this->model->ajouter('Alpha');
        $this->model->ajouter('Beta');
        $this->model->ajouter('Gamma');

        $this->assertCount(2, $this->model->getAll('', 'tous', 2, 0));
        $this->assertCount(1, $this->model->getAll('', 'tous', 2, 2));

        $this->assertSame(3, $this->model->compter('', 'tous'));
        $this->assertSame(1, $this->model->compter('alph', 'tous'));

        $resultat = $this->model->getAll('alph', 'tous', 10, 0);
        $this->assertSame(['Alpha'], array_column($resultat, 'nom'));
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

    public function testCategoriesAreGlobalAndUniqueAcrossUsers(): void
    {
        $this->model->ajouter('Famille');

        $this->assertSame(1, $this->model->compter());
        $this->assertSame(['Famille'], array_column($this->model->getAll(), 'nom'));
        $this->expectException(PDOException::class);
        $this->model->ajouter('FAMILLE');
    }
}
