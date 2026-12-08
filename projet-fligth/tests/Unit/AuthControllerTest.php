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

    public function testShowRegisterRendersRegisterView(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'register',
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
            ->with('register_error');

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new AuthController($app, $db, $session);
        $controller->showRegister();
    }

    public function testRegisterRedirectsWhenPasswordsDoNotMatch(): void
    {
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'nom' => 'Doe',
                    'prenom' => 'John',
                    'email' => 'john@example.com',
                    'mot_de_passe' => 'password123',
                    'confirmation' => 'different123',
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with('/inscription');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->expects($this->once())
            ->method('set')
            ->with('register_error', $this->isType('string'));

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new AuthController($app, $db, $session);
        $controller->register();
    }
}
