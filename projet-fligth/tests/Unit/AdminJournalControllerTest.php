<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminJournalController;
use App\Model\AuditLogModel;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class AdminJournalControllerTest extends TestCase
{
    public function testIndexAppliesSelectedFiltersAndPassesResultsToView(): void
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
            ->addMethods(['request', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/journal',
                $this->callback(static function (array $data): bool {
                    return $data['filters']['action'] === 'role_changed'
                        && $data['filters']['user_id'] === 2
                        && $data['total'] === 1
                        && $data['entries'][0]['action_label'] === 'Changement de rôle'
                        && $data['entries'][0]['details_summary'] === 'USER → ADMIN';
                })
            );

        (new AdminJournalController($app, $db))->index();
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
            ->addMethods(['request', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/journal',
                $this->callback(static function (array $data): bool {
                    return $data['total'] === 0
                        && count($data['errors']) === 1
                        && $data['filters']['date_from'] === '';
                })
            );

        (new AdminJournalController($app, $db))->index();
    }
}
