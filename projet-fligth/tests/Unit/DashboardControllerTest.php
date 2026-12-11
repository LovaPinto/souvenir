<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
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

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new DashboardController($app, $session, $db);
        $controller->index();
    }
}
