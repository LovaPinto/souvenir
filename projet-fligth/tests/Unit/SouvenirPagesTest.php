<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Souvenir;
use PDO;
use PHPUnit\Framework\TestCase;

class SouvenirPagesTest extends TestCase
{
    private PDO $db;
    private Souvenir $model;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE categorie (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                utilisateur_id INTEGER NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE souvenir (
                id INTEGER PRIMARY KEY,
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

        $this->model = new Souvenir($this->db);
    }

    public function testDetailViewDisplaysEscapedSouvenirInformation(): void
    {
        $this->db->exec(
            "INSERT INTO categorie (id, nom, utilisateur_id)
             VALUES (3, 'Voyages', 1)"
        );
        $this->db->exec(
            "INSERT INTO souvenir (
                id, titre, description, lieu, date_souvenir,
                categorie_id, utilisateur_id, favori
            ) VALUES (
                12, 'Voyage <script>alert(1)</script>', 'Un beau voyage.',
                'Nosy Be', '2026-07-12', 3, 1, 1
            )"
        );

        $souvenir = $this->model->getById(12, 1);
        if ($souvenir === null) {
            self::fail('Unable to load the souvenir from SQLite.');
        }

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/souvenirs/detail.php';
        $output = (string) ob_get_clean();

        $this->assertStringContainsString(
            'Voyage &lt;script&gt;alert(1)&lt;/script&gt;',
            $output
        );
        $this->assertStringContainsString('Un beau voyage.', $output);
        $this->assertStringContainsString('Nosy Be', $output);
        $this->assertStringContainsString('Voyages', $output);
        $this->assertStringContainsString('2026-07-12', $output);
        $this->assertStringContainsString('>Oui<', $output);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $output);
    }

    public function testDeleteViewPostsCsrfTokenForTheSelectedSouvenir(): void
    {
        /** @var array{id: int, titre: string} $souvenir */
        $souvenir = [
            'id' => 12,
            'titre' => 'Souvenir à supprimer',
        ];
        $csrf = 'test-csrf-token';
        $erreur = '';

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/souvenirs/supprimer.php';
        $output = (string) ob_get_clean();

        $this->assertStringContainsString(
            'action="/souvenirs/12/supprimer"',
            $output
        );
        $this->assertStringContainsString('name="csrf"', $output);
        $this->assertStringContainsString('value="test-csrf-token"', $output);
        $this->assertStringContainsString('method="POST"', $output);
        $this->assertStringContainsString('supprimer définitivement', $output);
    }

    public function testSouvenirListUsesPostAndCsrfForFavoriteButton(): void
    {
        /** @var array<int, array{
         *     id: int,
         *     titre: string,
         *     categorie_nom: string,
         *     date_souvenir: string,
         *     lieu: string,
         *     favori: int
         * }> $souvenirs
         */
        $souvenirs = [[
            'id' => 12,
            'titre' => 'Vacances',
            'categorie_nom' => 'Voyages',
            'date_souvenir' => '2026-07-12',
            'lieu' => 'Nosy Be',
            'favori' => 0,
        ]];
        $recherche = '';
        $categorieId = 0;
        $categories = [];
        $tri = 'recent';
        $total = 1;
        $nombrePages = 1;
        $page = 1;
        $csrf = 'test-csrf-token';

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/souvenirs/index.php';
        $output = (string) ob_get_clean();

        $this->assertStringContainsString('method="POST"', $output);
        $this->assertStringContainsString(
            'action="/souvenirs/12/favori"',
            $output
        );
        $this->assertStringContainsString('value="test-csrf-token"', $output);
        $this->assertStringContainsString('value="souvenirs"', $output);
        $this->assertStringContainsString('♡', $output);
    }

    public function testFavoritesViewShowsCountAndAllowsRemovalWithCsrf(): void
    {
        /** @var array<int, array{
         *     id: int,
         *     titre: string,
         *     categorie_nom: string,
         *     date_souvenir: string,
         *     lieu: string,
         *     favori: int
         * }> $souvenirs
         */
        $souvenirs = [[
            'id' => 12,
            'titre' => 'Vacances',
            'categorie_nom' => 'Voyages',
            'date_souvenir' => '2026-07-12',
            'lieu' => 'Nosy Be',
            'favori' => 1,
        ]];
        $recherche = 'Vacances';
        $total = 1;
        $nombrePages = 1;
        $page = 1;
        $csrf = 'test-csrf-token';

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/favoris/index.php';
        $output = (string) ob_get_clean();

        $this->assertStringContainsString('1 favori(s) trouvé(s)', $output);
        $this->assertStringContainsString('value="Vacances"', $output);
        $this->assertStringContainsString(
            'action="/souvenirs/12/favori"',
            $output
        );
        $this->assertStringContainsString('value="test-csrf-token"', $output);
        $this->assertStringContainsString('value="favoris"', $output);
        $this->assertStringContainsString('♥', $output);
    }

    public function testFavoriteQueriesFilterByStateAndSearchTerm(): void
    {
        $this->db->exec(
            "INSERT INTO categorie (id, nom, utilisateur_id)
             VALUES (3, 'Voyages', 1)"
        );
        $insert = $this->db->prepare(
            'INSERT INTO souvenir (
                id, titre, description, lieu, date_souvenir,
                categorie_id, utilisateur_id, favori
            ) VALUES (
                :id, :titre, :description, :lieu, :date_souvenir,
                3, 1, :favori
            )'
        );

        $insert->execute([
            'id' => 12,
            'titre' => 'Vacances à Nosy Be',
            'description' => 'Plage',
            'lieu' => 'Nosy Be',
            'date_souvenir' => '2026-07-12',
            'favori' => 1,
        ]);
        $insert->execute([
            'id' => 13,
            'titre' => 'Anniversaire',
            'description' => 'Fête',
            'lieu' => 'Antananarivo',
            'date_souvenir' => '2026-08-12',
            'favori' => 1,
        ]);
        $insert->execute([
            'id' => 14,
            'titre' => 'Vacances en famille',
            'description' => 'Balade',
            'lieu' => 'Fianarantsoa',
            'date_souvenir' => '2026-09-12',
            'favori' => 0,
        ]);

        $favoris = $this->model->getAll(
            1,
            'Vacances',
            0,
            'recent',
            5,
            0,
            true
        );

        $this->assertCount(1, $favoris);
        $this->assertSame('Vacances à Nosy Be', $favoris[0]['titre']);
        $this->assertSame(1, $this->model->compter(1, 'Vacances', 0, true));
        $this->assertSame(2, $this->model->compter(1, 'Vacances'));
    }

    public function testFavoriteToggleOnlyChangesTheOwningUsersActiveSouvenir(): void
    {
        $this->db->exec(
            "INSERT INTO categorie (id, nom, utilisateur_id)
             VALUES (3, 'Voyages', 1)"
        );
        $this->db->exec(
            "INSERT INTO souvenir (
                id, titre, description, lieu, date_souvenir,
                categorie_id, utilisateur_id, favori
            ) VALUES (
                12, 'Vacances', 'Plage', 'Nosy Be', '2026-07-12',
                3, 1, 0
            )"
        );

        $this->assertTrue($this->model->basculerFavori(12, 1));
        $this->assertFalse($this->model->basculerFavori(12, 2));
        $this->assertSame(1, $this->getFavoriteState(12));
        $this->assertTrue($this->model->basculerFavori(12, 1));
        $this->assertSame(0, $this->getFavoriteState(12));
    }

    public function testDeletingSouvenirRemovesItFromDatabaseAndMainList(): void
    {
        $this->db->exec(
            "INSERT INTO categorie (id, nom, utilisateur_id)
             VALUES (3, 'Voyages', 1)"
        );
        $this->db->exec(
            "INSERT INTO souvenir (
                id, titre, description, lieu, date_souvenir,
                categorie_id, utilisateur_id
            ) VALUES (
                12, 'Voyage', 'Un beau voyage', 'Nosy Be', '2026-07-12',
                3, 1
            )"
        );

        $this->assertNotNull($this->model->getById(12, 1));
        $this->assertTrue($this->model->supprimer(12, 1));

        $statement = $this->db->query(
            'SELECT COUNT(*) FROM souvenir WHERE id = 12'
        );
        if ($statement === false) {
            self::fail('Unable to verify that the souvenir was removed.');
        }

        $this->assertSame(0, (int) $statement->fetchColumn());
        $this->assertNull($this->model->getById(12, 1));
        $this->assertSame([], $this->model->getAll(1));
        $this->assertSame(0, $this->model->compter(1));
    }

    private function getFavoriteState(int $id): int
    {
        $statement = $this->db->prepare(
            'SELECT favori FROM souvenir WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn();
    }
}
