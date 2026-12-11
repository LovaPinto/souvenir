<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Souvenir;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class SouvenirModelTest extends TestCase
{
    private SimplePdo $db;
    private Souvenir $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE categorie (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE souvenir (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                titre TEXT NOT NULL,
                description TEXT NOT NULL,
                lieu TEXT,
                date_souvenir TEXT NOT NULL,
                categorie_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                favori INTEGER NOT NULL DEFAULT 0,
                date_creation TEXT,
                date_modification TEXT,
                deleted_at TEXT
            )'
        );

        $this->db->exec(
            "INSERT INTO categorie (id, nom) VALUES
                (1, 'Famille'),
                (2, 'Voyage'),
                (3, 'Vide')"
        );

        $insert = $this->db->prepare(
            'INSERT INTO souvenir
                (titre, description, date_souvenir, categorie_id, utilisateur_id, favori, deleted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute(['A', 'desc', '2026-01-01', 1, 1, 1, null]);
        $insert->execute(['B', 'desc', '2026-02-01', 1, 1, 0, null]);
        $insert->execute(['C', 'desc', '2026-03-01', 2, 1, 0, null]);
        $insert->execute(['D', 'desc', '2026-04-01', 2, 1, 1, '2026-04-02']);

        $this->model = new Souvenir($this->db);
    }

    public function testCompterTousIgnoresDeletedSouvenirs(): void
    {
        $this->assertSame(3, $this->model->compterTous(1));
    }

    public function testCompterFavorisIgnoresDeletedSouvenirs(): void
    {
        $this->assertSame(1, $this->model->compterFavoris(1));
    }

    public function testCompterParCategorieReturnsOnlyUsedCategories(): void
    {
        $rows = $this->model->compterParCategorie(1);

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['categorie_nom']] = (int) $row['nombre'];
        }

        $this->assertSame(['Famille' => 2, 'Voyage' => 1], $counts);
    }

    public function testGetDerniersReturnsMostRecentFirstWithLimit(): void
    {
        $rows = $this->model->getDerniers(1, 2);

        $this->assertCount(2, $rows);
        $this->assertSame('C', $rows[0]['titre']);
        $this->assertSame('B', $rows[1]['titre']);
    }
}
