<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminMiddlewareTest extends TestCase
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

        $middleware = new AdminMiddleware($app, $session);

        $this->assertFalse($middleware->before([]));
    }

    public function testRedirectsNonAdminToDashboard(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('get')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with('/dashboard');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->method('get')->willReturn([
            'id' => 10,
            'prenom' => 'John',
            'role' => 'USER',
        ]);

        $middleware = new AdminMiddleware($app, $session);

        $this->assertFalse($middleware->before([]));
    }

    public function testAllowsAdmin(): void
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
            'prenom' => 'Admin',
            'role' => 'ADMIN',
        ]);

        $middleware = new AdminMiddleware($app, $session);

        $this->assertTrue($middleware->before([]));
    }
}
