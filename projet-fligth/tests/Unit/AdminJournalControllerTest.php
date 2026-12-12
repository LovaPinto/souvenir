<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminJournalController;
use App\Model\AuditLogModel;
use App\Utils\AuthContext;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminJournalControllerTest extends TestCase
{
    private function renderJournal(Engine $app, SimplePdo $db): string
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $session->set('utilisateur', [
            'id' => 1,
            'prenom' => 'Alice',
            'role' => 'ADMIN',
        ]);
        AuthContext::setSession($session);

        ob_start();
        try {
            (new AdminJournalController($app, $db))->index();

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function testIndexAppliesSelectedFiltersAndPassesResultsToView(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL UNIQUE
            )'
        );
        $db->exec(
            "INSERT INTO role (id, nom) VALUES (1, 'USER'), (2, 'ADMIN')"
        );
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO utilisateur (id, nom, prenom)
             VALUES (1, 'Admin', 'Alice'), (2, 'Doe', 'Jane')"
        );
        $db->exec(
            'CREATE TABLE "AuditLog" (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER,
                subject_user_id INTEGER,
                action TEXT NOT NULL,
                target_type TEXT NOT NULL,
                target_id INTEGER,
                details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        (new AuditLogModel($db))->recordRoleChange(1, 2, 'USER', 'ADMIN');

        $today = gmdate('Y-m-d');
        $request = new class ($today) {
            /** @var array<string,string> */
            public $query;

            public function __construct(string $today)
            {
                $this->query = [
                    'action' => 'role_changed',
                    'user_id' => '2',
                    'date_from' => $today,
                    'date_to' => $today,
                    'page' => '1',
                ];
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request'])
            ->getMock();
        $app->method('request')->willReturn($request);

        $html = $this->renderJournal($app, $db);

        $this->assertStringContainsString('class="app-layout"', $html);
        $this->assertStringContainsString('class="sidebar"', $html);
        $this->assertStringContainsString('Journal des actions sensibles', $html);
        $this->assertStringContainsString('Changement de rôle', $html);
        $this->assertStringContainsString('USER → ADMIN', $html);
        $this->assertStringContainsString('name="user_id"', $html);
    }

    public function testInvalidDateFilterIsReportedAndNotUsedInQuery(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE "AuditLog" (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER,
                subject_user_id INTEGER,
                action TEXT NOT NULL,
                target_type TEXT NOT NULL,
                target_id INTEGER,
                details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $request = new class {
            /** @var array<string,string> */
            public $query = ['date_from' => 'not-a-date'];
        };
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request'])
            ->getMock();
        $app->method('request')->willReturn($request);

        $html = $this->renderJournal($app, $db);

        $this->assertStringContainsString('La date de début est invalide.', $html);
        $this->assertStringContainsString('Aucune action ne correspond à ces filtres.', $html);
    }
}
