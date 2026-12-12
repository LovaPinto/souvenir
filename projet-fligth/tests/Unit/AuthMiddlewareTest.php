<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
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

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->method('get')->willReturn([
            'id' => 1,
            'prenom' => 'John',
            'role' => 'USER',
        ]);

        $middleware = new AuthMiddleware($app, $session);

        $this->assertTrue($middleware->before([]));
    }
}
