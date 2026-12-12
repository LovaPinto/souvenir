<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Utils\AuthContext;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
{
    public function testAdminDashboardAggregatesDataFromAllUsers(): void
    {
        $db = $this->dashboardDatabase();
        $html = $this->renderDashboard($db, 1, 'ADMIN');

        $this->assertStat($html, 3, 'Souvenirs');
        $this->assertStat($html, 2, 'Favoris');
        $this->assertStat($html, 2, 'Catégories');
        $this->assertStringContainsString('vue globale de tous les utilisateurs', $html);
        $this->assertStringContainsString('Souvenir utilisateur 2', $html);
        $this->assertStringContainsString('Autre souvenir utilisateur', $html);
    }

    public function testUserDashboardRemainsScopedToSignedInUser(): void
    {
        $db = $this->dashboardDatabase();
        $html = $this->renderDashboard($db, 1, 'USER');

        $this->assertStat($html, 1, 'Souvenirs');
        $this->assertStat($html, 1, 'Favoris');
        $this->assertStat($html, 2, 'Catégories');
        $this->assertStringContainsString('Souvenir utilisateur 1', $html);
        $this->assertStringNotContainsString('Souvenir utilisateur 2', $html);
    }

    public function testRedirectsToLoginWhenNoUserInSession(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('get')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->method('get')->willReturn(null);

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new DashboardController($app, $session, $db);
        $controller->index();
    }

    private function dashboardDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE categorie (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec(
            'CREATE TABLE souvenir (
                id INTEGER PRIMARY KEY,
                titre TEXT NOT NULL,
                date_souvenir TEXT NOT NULL,
                categorie_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                favori INTEGER NOT NULL DEFAULT 0,
                deleted_at TEXT
            )'
        );
        $db->exec(
            "INSERT INTO categorie (id, nom) VALUES (1, 'Famille'), (2, 'Voyage');
             INSERT INTO souvenir
                (id, titre, date_souvenir, categorie_id, utilisateur_id, favori, deleted_at)
             VALUES
                (1, 'Souvenir utilisateur 1', '2026-12-01', 1, 1, 1, NULL),
                (2, 'Souvenir utilisateur 2', '2026-12-02', 1, 2, 1, NULL),
                (3, 'Autre souvenir utilisateur', '2026-12-03', 2, 3, 0, NULL),
                (4, 'Souvenir supprimé', '2026-12-04', 2, 2, 1, '2026-12-05')"
        );

        return $db;
    }

    private function renderDashboard(SimplePdo $db, int $userId, string $role): string
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $session->set('utilisateur', [
            'id' => $userId,
            'prenom' => $role === 'ADMIN' ? 'Admin' : 'User',
            'nom' => 'Test',
            'role' => $role,
        ]);
        AuthContext::setSession($session);

        ob_start();
        (new DashboardController($app, $session, $db))->index();

        return (string) ob_get_clean();
    }

    private function assertStat(string $html, int $count, string $label): void
    {
        $this->assertMatchesRegularExpression(
            '/<h2>' . $count . '<\/h2>\s*<p>' . preg_quote($label, '/') . '<\/p>/',
            $html
        );
    }
}
