<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Config;
use App\Utils\CsrfToken;
use App\Utils\DevelopmentEmailOutbox;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerCsrfTest extends TestCase
{
    public function testLoginPageProvidesCsrfTokenForForm(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'login',
                $this->callback(static function (array $data): bool {
                    return ($data['csrf_token'] ?? null) === 'auth-csrf-token'
                        && array_key_exists('verification_csrf', $data)
                        && array_key_exists('verification_url', $data);
                })
            );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->method('get')->willReturnCallback(
            static function (string $key) {
                if ($key === 'email_verification_csrf') {
                    return 'verification-csrf-token';
                }

                return null;
            }
        );

        $csrfToken = $this->getMockBuilder(CsrfToken::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['generate'])
            ->getMock();
        $csrfToken->method('generate')->willReturn('auth-csrf-token');

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new AuthController(
            $app,
            $db,
            $session,
            $csrfToken,
            new DevelopmentEmailOutbox(new Config([
                'app' => ['env' => 'development'],
            ]))
        );

        $controller->showLogin();
    }

    public function testSuccessfulManagerLoginRedirectsToManagerSpace(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $db->exec("INSERT INTO role (id, nom) VALUES (1, 'GESTIONNAIRE')");
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL,
                mot_de_passe TEXT NOT NULL,
                role_id INTEGER NOT NULL,
                status TEXT NOT NULL,
                email_verified_at TEXT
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

        $passwordHash = password_hash('correct-password', PASSWORD_DEFAULT);
        $statement = $db->prepare(
            'INSERT INTO utilisateur
                (id, nom, prenom, email, mot_de_passe, role_id, status, email_verified_at)
             VALUES (1, :nom, :prenom, :email, :password, 1, :status, CURRENT_TIMESTAMP)'
        );
        $statement->execute([
            ':nom' => 'Doe',
            ':prenom' => 'Jane',
            ':email' => 'jane@example.com',
            ':password' => $passwordHash,
            ':status' => 'actif',
        ]);

        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            /** @var string */
            public $ip = '127.0.0.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'csrf' => 'valid-csrf-token',
                    'email' => 'jane@example.com',
                    'mot_de_passe' => 'correct-password',
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->onlyMethods(['get'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->with('flight.base_url')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session->expects($this->once())->method('regenerate')->with(true);
        $session->expects($this->once())
            ->method('set')
            ->with(
                'utilisateur',
                $this->callback(static function (array $user): bool {
                    return ($user['role'] ?? null) === 'GESTIONNAIRE'
                        && ($user['id'] ?? null) === 1;
                })
            );

        $csrfToken = $this->getMockBuilder(CsrfToken::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isValid'])
            ->getMock();
        $csrfToken->method('isValid')
            ->with('valid-csrf-token')
            ->willReturn(true);

        $controller = new AuthController(
            $app,
            $db,
            $session,
            $csrfToken,
            new DevelopmentEmailOutbox(new Config([
                'app' => ['env' => 'development'],
            ]))
        );

        $controller->login();
    }
}
