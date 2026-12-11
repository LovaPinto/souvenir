<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Config;
use App\Utils\DevelopmentEmailOutbox;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    private function emailOutbox(): DevelopmentEmailOutbox
    {
        return new DevelopmentEmailOutbox(new Config([
            'app' => ['env' => 'development'],
        ]));
    }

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
                        && array_key_exists('success', $data)
                        && array_key_exists('verification_csrf', $data);
                })
            );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->method('get')->willReturn(null);
        $session->expects($this->exactly(4))
            ->method('delete')
            ->withConsecutive(
                ['login_error'],
                ['password_reset_success'],
                ['email_verification_message'],
                ['email_verification_needed']
            );

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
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
                        && array_key_exists('error', $data)
                        && array_key_exists('csrf', $data);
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

        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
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
                    'csrf' => 'csrf-token',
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
        $session->method('get')->willReturnCallback(static function (string $key) {
            return $key === 'email_verification_csrf' ? 'csrf-token' : null;
        });

        $session->expects($this->once())
            ->method('set')
            ->with('register_error', $this->isType('string'));

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
        $controller->register();
    }

    public function testLoginRedirectsUserToSouvenirsAndStoresRoleInSession(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT,
                prenom TEXT,
                email TEXT,
                mot_de_passe TEXT,
                role_id INTEGER,
                status TEXT NOT NULL DEFAULT \'actif\',
                email_verified_at TEXT
            )'
        );
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $insert = $db->prepare(
            'INSERT INTO utilisateur
                (nom, prenom, email, mot_de_passe, role_id, email_verified_at)
             VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)'
        );
        $insert->execute(['Doe', 'John', 'john@example.com', $hash, 1]);
        $db->exec(
            'CREATE TABLE login_tentatives (
                email TEXT,
                adresse_ip TEXT,
                succes INTEGER,
                date_tentative TEXT
            )'
        );

        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            /** @var string */
            public $ip = '127.0.0.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'email' => 'john@example.com',
                    'mot_de_passe' => 'password123',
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

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $session->expects($this->once())
            ->method('regenerate')
            ->with(true);

        $session->expects($this->once())
            ->method('set')
            ->with(
                'utilisateur',
                $this->callback(static function (array $data): bool {
                    return ($data['email'] ?? null) === 'john@example.com'
                        && ($data['role'] ?? null) === 'USER'
                        && ($data['role_id'] ?? null) === 1;
                })
            );

        $app->expects($this->once())
            ->method('redirect')
            ->with('/souvenirs');

        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
        $controller->login();
    }

    public function testLoginRequiresVerifiedEmailBeforeCreatingASession(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT,
                prenom TEXT,
                email TEXT,
                mot_de_passe TEXT,
                role_id INTEGER,
                status TEXT NOT NULL DEFAULT \'actif\',
                email_verified_at TEXT
            )'
        );
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $insert = $db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute(['Doe', 'John', 'unverified@example.com', $hash, 1]);
        $db->exec(
            'CREATE TABLE login_tentatives (
                email TEXT,
                adresse_ip TEXT,
                succes INTEGER,
                date_tentative TEXT
            )'
        );

        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            /** @var string */
            public $ip = '127.0.0.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'email' => 'unverified@example.com',
                    'mot_de_passe' => 'password123',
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
            ->with('/login');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->expects($this->never())
            ->method('regenerate')
            ->with(true);
        $session->expects($this->exactly(2))
            ->method('set')
            ->withConsecutive(
                ['login_error', 'Veuillez vérifier votre adresse e-mail avant de vous connecter.'],
                ['email_verification_needed', true]
            );

        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
        $controller->login();
    }

    public function testLoginRedirectsAdminToDashboard(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec("INSERT INTO role (id, nom) VALUES (2, 'ADMIN')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT,
                prenom TEXT,
                email TEXT,
                mot_de_passe TEXT,
                role_id INTEGER,
                status TEXT NOT NULL DEFAULT \'actif\',
                email_verified_at TEXT
            )'
        );
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $insert = $db->prepare(
            'INSERT INTO utilisateur
                (nom, prenom, email, mot_de_passe, role_id, email_verified_at)
             VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)'
        );
        $insert->execute(['Doe', 'Jane', 'admin@example.com', $hash, 2]);
        $db->exec(
            'CREATE TABLE login_tentatives (
                email TEXT,
                adresse_ip TEXT,
                succes INTEGER,
                date_tentative TEXT
            )'
        );

        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            /** @var string */
            public $ip = '127.0.0.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'email' => 'admin@example.com',
                    'mot_de_passe' => 'password123',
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

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/dashboard');

        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
        $controller->login();
    }
}
