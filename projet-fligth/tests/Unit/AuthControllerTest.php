<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
<<<<<<< HEAD
use App\Utils\Config;
use App\Utils\DevelopmentEmailOutbox;
=======
use App\Utils\CsrfToken;
>>>>>>> origin/Tsiky
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    private function createAuditLogTable(SimplePdo $db): void
    {
        $db->exec(
            'CREATE TABLE "AuditLog" (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER,
                subject_user_id INTEGER,
                action TEXT NOT NULL,
                target_type TEXT NOT NULL,
                target_id INTEGER,
                details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    private function emailOutbox(): DevelopmentEmailOutbox
    {
        return new DevelopmentEmailOutbox(new Config([
            'app' => ['env' => 'development'],
        ]));
    }

    public function testShowLoginRendersLoginView(): void
    {
        $verificationUrl = 'http://localhost/email-verifier?token=development-token';

        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'login',
                $this->callback(static function (array $data) use ($verificationUrl): bool {
                    return array_key_exists('title', $data)
                        && array_key_exists('error', $data)
<<<<<<< HEAD
                        && array_key_exists('success', $data)
                        && array_key_exists('verification_csrf', $data)
                        && $data['verification_url'] === $verificationUrl;
=======
                        && array_key_exists('success', $data);
>>>>>>> origin/Tsiky
                })
            );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

<<<<<<< HEAD
        $session->method('get')->willReturnCallback(
            static function (string $key) use ($verificationUrl) {
                return $key === 'email_verification_url' ? $verificationUrl : null;
            }
        );
        $session->expects($this->exactly(5))
            ->method('delete')
            ->withConsecutive(
                ['login_error'],
                ['password_reset_success'],
                ['email_verification_message'],
                ['email_verification_needed'],
                ['email_verification_url']
            );
=======
        $session->method('get')->willReturn(null);
        $session->expects($this->exactly(2))
            ->method('delete')
            ->withConsecutive(['login_error'], ['login_success']);
>>>>>>> origin/Tsiky

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();

<<<<<<< HEAD
        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
=======
        $controller = new AuthController($app, $db, $session, new CsrfToken($session));
>>>>>>> origin/Tsiky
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

<<<<<<< HEAD
        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
=======
        $controller = new AuthController($app, $db, $session, new CsrfToken($session));
>>>>>>> origin/Tsiky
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
<<<<<<< HEAD
                    'csrf' => 'csrf-token',
=======
                    'csrf' => 'valid-token',
>>>>>>> origin/Tsiky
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

<<<<<<< HEAD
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
        $this->createAuditLogTable($db);

=======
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
>>>>>>> origin/Tsiky
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            /** @var string */
            public $ip = '127.0.0.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
<<<<<<< HEAD
                    'email' => 'john@example.com',
                    'mot_de_passe' => 'password123',
=======
                    'email' => 'aina@example.com',
                    'mot_de_passe' => 'correct-password',
                    'csrf' => 'valid-token',
>>>>>>> origin/Tsiky
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
            ->onlyMethods(['get'])
            ->getMock();
<<<<<<< HEAD

        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
=======
        $app->method('request')->willReturn($request);
        $app->method('get')->with('flight.base_url')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with($expectedRedirect);
>>>>>>> origin/Tsiky

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
<<<<<<< HEAD

        $session->expects($this->once())
            ->method('regenerate')
            ->with(true);

=======
        $session->expects($this->once())->method('regenerate')->with(true);
>>>>>>> origin/Tsiky
        $session->expects($this->once())
            ->method('set')
            ->with(
                'utilisateur',
<<<<<<< HEAD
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

    public function testWrongPasswordIsRecordedWithoutEmailOrPassword(): void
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
        $hash = password_hash('correct-password', PASSWORD_DEFAULT);
        $stmt = $db->prepare(
            'INSERT INTO utilisateur
                (id, nom, prenom, email, mot_de_passe, role_id, email_verified_at)
             VALUES (1, ?, ?, ?, ?, 1, CURRENT_TIMESTAMP)'
        );
        $stmt->execute(['Doe', 'Jane', 'jane@example.com', $hash]);
        $db->exec(
            'CREATE TABLE login_tentatives (
                email TEXT,
                adresse_ip TEXT,
                succes INTEGER,
                date_tentative TEXT
            )'
        );
        $this->createAuditLogTable($db);

        $request = new class {
            /** @var \ArrayObject<string,string> */
            public $data;

            /** @var string */
            public $ip = '192.0.2.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'email' => 'jane@example.com',
                    'mot_de_passe' => 'incorrect-password',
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

        (new AuthController($app, $db, $session, $this->emailOutbox()))->login();

        $entry = $db->query('SELECT * FROM "AuditLog"');
        $this->assertNotFalse($entry);
        $row = $entry->fetch(\PDO::FETCH_ASSOC);
        $this->assertIsArray($row);
        $this->assertSame('login_failed', $row['action']);
        $this->assertSame(1, (int) $row['subject_user_id']);
        $this->assertNull($row['details']);
        $this->assertArrayNotHasKey('email', $row);
        $this->assertArrayNotHasKey('mot_de_passe', $row);
        $this->assertArrayNotHasKey('adresse_ip', $row);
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
        $db->exec(
            'CREATE TABLE email_verification_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                email TEXT NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec(
            'CREATE TABLE email_verification_rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_ip TEXT NOT NULL,
                requested_at TEXT NOT NULL
            )'
        );
        $this->createAuditLogTable($db);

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
        $session->expects($this->once())
            ->method('delete')
            ->with('email_verification_url');
        $verificationUrl = '';
        $session->expects($this->exactly(2))
            ->method('set')
            ->withConsecutive(
                ['email_verification_url', $this->callback(
                    static function ($url) use (&$verificationUrl): bool {
                        return is_string($url) && $url === $verificationUrl;
                    }
                )],
                ['email_verification_needed', true]
            );

        $emailOutbox = $this->getMockBuilder(DevelopmentEmailOutbox::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['deliverEmailVerification'])
            ->getMock();
        $emailOutbox->expects($this->once())
            ->method('deliverEmailVerification')
            ->with(
                'unverified@example.com',
                $this->callback(
                    static function ($url) use (&$verificationUrl): bool {
                        if (
                            !is_string($url)
                            || preg_match(
                                '~\A/email-verifier\?token=[a-f0-9]{64}\z~',
                                $url
                            ) !== 1
                        ) {
                            return false;
                        }

                        $verificationUrl = $url;
                        return true;
                    }
                ),
                $this->isType('string')
            );

        $controller = new AuthController($app, $db, $session, $emailOutbox);
        $controller->login();

        $auditEntry = $db->query(
            'SELECT action, subject_user_id, details FROM "AuditLog"'
        );
        $this->assertNotFalse($auditEntry);
        $auditRow = $auditEntry->fetch(\PDO::FETCH_ASSOC);
        $this->assertIsArray($auditRow);
        $this->assertSame('login_failed', $auditRow['action']);
        $this->assertSame(1, (int) $auditRow['subject_user_id']);
        $this->assertNull($auditRow['details']);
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

=======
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
>>>>>>> origin/Tsiky
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

<<<<<<< HEAD
            /** @var string */
            public $ip = '127.0.0.1';

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'email' => 'admin@example.com',
                    'mot_de_passe' => 'password123',
=======
            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'nom' => 'Ranaivo',
                    'prenom' => 'Aina',
                    'email' => 'aina@example.com',
                    'mot_de_passe' => 'secure-password',
                    'confirmation' => 'secure-password',
                    'csrf' => 'valid-token',
>>>>>>> origin/Tsiky
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])
<<<<<<< HEAD
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
=======
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/login');
>>>>>>> origin/Tsiky

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();
<<<<<<< HEAD

        $app->expects($this->once())
            ->method('redirect')
            ->with('/dashboard');

        $controller = new AuthController($app, $db, $session, $this->emailOutbox());
        $controller->login();
=======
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
>>>>>>> origin/Tsiky
    }
}
