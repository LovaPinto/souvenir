<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\CsrfToken;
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
                        && array_key_exists('error', $data)
                        && array_key_exists('success', $data);
                })
            );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->method('get')->willReturn(null);
        $session->expects($this->exactly(2))
            ->method('delete')
            ->withConsecutive(['login_error'], ['login_success']);

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new AuthController($app, $db, $session, new CsrfToken($session));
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

        $controller = new AuthController($app, $db, $session, new CsrfToken($session));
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
                    'csrf' => 'valid-token',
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

        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->with('valid-token')->willReturn(true);
        $controller = new AuthController($app, $db, $session, $csrfToken);
        $controller->register();
    }

    public function testSuccessfulLoginRedirectsToThePrivateDashboard(): void
    {
        $this->assertSuccessfulLoginRedirectsTo('USER', '/dashboard');
    }

    public function testSuccessfulManagerLoginRedirectsToTheManagerDashboard(): void
    {
        $this->assertSuccessfulLoginRedirectsTo('GESTIONNAIRE', '/gestionnaire');
    }

    private function assertSuccessfulLoginRedirectsTo(
        string $role,
        string $expectedRedirect
    ): void
    {
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            /** @var string */
            public $ip = '127.0.0.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'email' => 'aina@example.com',
                    'mot_de_passe' => 'correct-password',
                    'csrf' => 'valid-token',
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->onlyMethods(['get'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->with('flight.base_url')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with($expectedRedirect);

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->expects($this->once())->method('regenerate')->with(true);
        $session->expects($this->once())
            ->method('set')
            ->with(
                'utilisateur',
                $this->callback(static function (array $user) use ($role): bool {
                    return $user['id'] === 7
                        && $user['email'] === 'aina@example.com'
                        && $user['role'] === $role;
                })
            );

        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->with('valid-token')->willReturn(true);

        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER'), (2, 'GESTIONNAIRE')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL,
                mot_de_passe TEXT NOT NULL,
                role_id INTEGER
            )'
        );
        $db->exec(
            'CREATE TABLE login_tentatives (
                email TEXT NOT NULL,
                adresse_ip TEXT NOT NULL,
                succes INTEGER NOT NULL DEFAULT 0,
                date_tentative TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $insert = $db->prepare(
            'INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id)
             VALUES (7, :nom, :prenom, :email, :mot_de_passe, :role_id)'
        );
        $insert->execute([
            ':nom' => 'Ranaivo',
            ':prenom' => 'Aina',
            ':email' => 'aina@example.com',
            ':mot_de_passe' => password_hash('correct-password', PASSWORD_DEFAULT),
            ':role_id' => $role === 'GESTIONNAIRE' ? 2 : 1,
        ]);

        (new AuthController($app, $db, $session, $csrfToken))->login();
    }

    public function testRegistrationCreatesAHashedUserAndRedirectsToLogin(): void
    {
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'nom' => 'Ranaivo',
                    'prenom' => 'Aina',
                    'email' => 'aina@example.com',
                    'mot_de_passe' => 'secure-password',
                    'confirmation' => 'secure-password',
                    'csrf' => 'valid-token',
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/login');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->expects($this->once())
            ->method('set')
            ->with(
                'login_success',
                'Votre compte a été créé. Vous pouvez vous connecter.'
            );

        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->with('valid-token')->willReturn(true);

        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                role_id INTEGER
            )'
        );
        $db->exec(
            'CREATE TABLE login_tentatives (
                email TEXT NOT NULL,
                adresse_ip TEXT NOT NULL,
                succes INTEGER NOT NULL DEFAULT 0,
                date_tentative TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        (new AuthController($app, $db, $session, $csrfToken))->register();

        $statement = $db->query(
            "SELECT nom, prenom, email, mot_de_passe, role_id
             FROM utilisateur WHERE email = 'aina@example.com'"
        );
        $this->assertNotFalse($statement);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);

        $this->assertIsArray($user);
        $this->assertSame('Ranaivo', $user['nom']);
        $this->assertSame('Aina', $user['prenom']);
        $this->assertSame(1, (int) $user['role_id']);
        $this->assertTrue(password_verify('secure-password', $user['mot_de_passe']));
    }

    public function testLogoutRedirectsToPublicHome(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->onlyMethods(['get'])
            ->getMock();
        $app->method('get')->with('flight.base_url')->willReturn('/');
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            public function __construct()
            {
                $this->data = new \ArrayObject(['csrf' => 'valid-token']);
            }
        };
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->expects($this->once())->method('clear');
        $session->expects($this->once())->method('regenerate')->with(true);

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->with('valid-token')->willReturn(true);
        (new AuthController($app, $db, $session, $csrfToken))->logout();
    }
}
