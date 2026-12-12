<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\GestionnaireMiddleware;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class GestionnaireMiddlewareTest extends TestCase
{
    public function testAnonymousRequestIsRedirectedToLogin(): void
    {
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())
            ->method('header')
            ->with('Location', '/myapp/login')
            ->willReturnSelf();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['response', 'halt'])
            ->getMock();
        $app->method('get')->with('flight.base_url')->willReturn('/myapp/');
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('halt')->with(302);

        $session = $this->createMock(Session::class);
        $session->method('get')->with('utilisateur')->willReturn(null);

        $middleware = new GestionnaireMiddleware(
            $app,
            new SimplePdo('sqlite::memory:'),
            $session
        );
        $middleware->before([]);
    }

    public function testOrdinaryUserIsDenied(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès interdit.');

        $session = $this->createMock(Session::class);
        $session->method('get')
            ->with('utilisateur')
            ->willReturn(['id' => 42]);

        $middleware = new GestionnaireMiddleware(
            $app,
            $this->databaseForRole('USER'),
            $session
        );
        $middleware->before([]);
    }

    public function testManagerRoleIsReadFromTheDatabaseAndAllowed(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $app->expects($this->never())->method('halt');

        $session = $this->createMock(Session::class);
        $session->method('get')
            ->with('utilisateur')
            ->willReturn(['id' => 42, 'role' => 'USER']);

        $middleware = new GestionnaireMiddleware(
            $app,
            $this->databaseForRole('GESTIONNAIRE'),
            $session
        );
        $middleware->before([]);
    }

    private function databaseForRole(string $role): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $db->exec('INSERT INTO role (id, nom) VALUES (1, "USER"), (2, "GESTIONNAIRE")');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                role_id INTEGER NOT NULL
            )'
        );
        $statement = $db->prepare('INSERT INTO utilisateur (id, role_id) VALUES (42, :role_id)');
        $statement->execute([':role_id' => $role === 'GESTIONNAIRE' ? 2 : 1]);

        return $db;
    }
}
