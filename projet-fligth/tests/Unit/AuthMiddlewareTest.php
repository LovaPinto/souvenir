<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use flight\Engine;
use flight\Session;
<<<<<<< HEAD
=======
use flight\net\Response;
>>>>>>> origin/Tsiky
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
<<<<<<< HEAD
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
=======
    public function testUnauthenticatedRequestIsRedirectedToLoginAndStopped(): void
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
        $app->method('get')
            ->with('flight.base_url')
            ->willReturn('/myapp/');
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('halt')->with(302);
>>>>>>> origin/Tsiky

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
<<<<<<< HEAD

        $session->method('get')->willReturn(null);

        $middleware = new AuthMiddleware($app, $session);

        $this->assertFalse($middleware->before([]));
    }

    public function testAllowsAccessWhenUserIsLoggedIn(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('get')->willReturn('/');
        $app->expects($this->never())
            ->method('redirect');
=======
        $session->method('get')->with('utilisateur')->willReturn(null);

        $middleware = new AuthMiddleware($app, $session);
        $middleware->before([]);
    }

    public function testAuthenticatedRequestContinuesWithoutRedirect(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response', 'halt'])
            ->getMock();
        $app->expects($this->never())->method('response');
        $app->expects($this->never())->method('halt');
>>>>>>> origin/Tsiky

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
<<<<<<< HEAD

        $session->method('get')->willReturn([
            'id' => 1,
            'prenom' => 'John',
            'role' => 'USER',
        ]);

        $middleware = new AuthMiddleware($app, $session);

        $this->assertTrue($middleware->before([]));
=======
        $session->method('get')
            ->with('utilisateur')
            ->willReturn(['id' => 42]);

        $middleware = new AuthMiddleware($app, $session);
        $middleware->before([]);
>>>>>>> origin/Tsiky
    }
}
