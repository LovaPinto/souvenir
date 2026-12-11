<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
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

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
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

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->method('get')
            ->with('utilisateur')
            ->willReturn(['id' => 42]);

        $middleware = new AuthMiddleware($app, $session);
        $middleware->before([]);
    }
}
