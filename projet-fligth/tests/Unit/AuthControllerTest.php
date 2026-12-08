<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testShowLoginRendersLoginView(): void
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'login',
                $this->callback(static function (array $data): bool {
                    return array_key_exists('title', $data)
                        && array_key_exists('error', $data);
                })
            );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->method('get')->willReturn(null);
        $session->expects($this->once())
            ->method('delete')
            ->with('login_error');

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new AuthController($app, $db, $session);
        $controller->showLogin();
    }
}
