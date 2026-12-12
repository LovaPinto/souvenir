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
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class EmailVerificationControllerTest extends TestCase
{
    private SimplePdo $db;

    private Session $session;

    private string $outboxDirectory;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('CREATE TABLE role (id INTEGER PRIMARY KEY, nom TEXT)');
        $this->db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER')");
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                role_id INTEGER,
                status TEXT NOT NULL DEFAULT \'actif\',
                email_verified_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE email_change_requests (
                user_id INTEGER PRIMARY KEY,
                pending_email TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL
            )'
        );
        $this->db->exec(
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
        $this->db->exec(
            'CREATE TABLE email_verification_rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_ip TEXT NOT NULL,
                requested_at TEXT NOT NULL
            )'
        );

        $this->session = $this->newSession();
        $this->outboxDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR . 'email_verification_' . bin2hex(random_bytes(8));
        mkdir($this->outboxDirectory, 0775, true);
    }

    protected function tearDown(): void
    {
        $files = glob($this->outboxDirectory . DIRECTORY_SEPARATOR . '*');
        if ($files !== false) {
            foreach ($files as $file) {
                unlink($file);
            }
        }

        if (is_dir($this->outboxDirectory)) {
            rmdir($this->outboxDirectory);
        }
    }

    public function testRegistrationCreatesUnverifiedAccountAndDevelopmentLink(): void
    {
        $app = $this->makeApp([
            'csrf' => 'csrf-token-test',
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane@example.com',
            'mot_de_passe' => 'password123',
            'confirmation' => 'password123',
        ], '192.0.2.1', '/login');

        $this->controller($app, $this->session)->register();

        $user = $this->db->query(
            'SELECT id, email_verified_at FROM utilisateur WHERE email = "jane@example.com"'
        );
        $this->assertNotFalse($user);
        $userData = $user->fetch(\PDO::FETCH_ASSOC);
        $this->assertIsArray($userData);
        $this->assertNull($userData['email_verified_at']);

        $mail = file_get_contents(
            $this->outboxDirectory . DIRECTORY_SEPARATOR . 'email-verification-outbox.json'
        );
        $this->assertIsString($mail);
        $message = json_decode($mail, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('jane@example.com', $message['to']);

        $query = parse_url($message['verification_url'], PHP_URL_QUERY);
        $this->assertIsString($query);
        parse_str($query, $parameters);
        $rawToken = $parameters['token'] ?? '';
        $this->assertIsString($rawToken);
        $this->assertSame(64, strlen($rawToken));

        $token = $this->db->query(
            'SELECT token_hash FROM email_verification_tokens WHERE user_id = 1'
        );
        $this->assertNotFalse($token);
        $this->assertSame(hash('sha256', $rawToken), $token->fetchColumn());
        $this->assertIsString($this->session->get('email_verification_message'));
        $this->assertSame(
            $message['verification_url'],
            $this->session->get('email_verification_url')
        );
    }

    public function testLoginPageDisplaysDevelopmentVerificationLink(): void
    {
        $verificationUrl = 'http://localhost/email-verifier?token=development-token';
        $viewsPath = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'app'
            . DIRECTORY_SEPARATOR . 'views';
        $twig = new Environment(new FilesystemLoader($viewsPath));

        $html = $twig->render('login.twig', [
            'title' => 'Connexion',
            'error' => '',
            'success' => '',
            'verification_needed' => true,
            'verification_csrf' => '',
            'verification_url' => $verificationUrl,
            'csp_nonce' => 'test-nonce',
            'base_url' => '/',
        ]);

        $this->assertStringContainsString(
            '<a class="verification-link" href="' . $verificationUrl . '">Vérifier mon adresse e-mail</a>',
            $html
        );
        $this->assertStringContainsString($verificationUrl, $html);
        $this->assertStringNotContainsString('name="mot_de_passe"', $html);
    }

    public function testResendReturnsSameMessageForKnownAndUnknownEmails(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES ('Doe', 'Jane', 'jane@example.com', 'hash', 1)"
        );

        $knownSession = $this->session;
        $this->controller(
            $this->makeApp([
                'csrf' => 'csrf-token-test',
                'email' => 'jane@example.com',
            ], '192.0.2.2'),
            $knownSession
        )->resendEmailVerification();
        $knownMessage = $knownSession->get('email_verification_message');

        $unknownSession = $this->newSession();
        $this->controller(
            $this->makeApp([
                'csrf' => 'csrf-token-test',
                'email' => 'unknown@example.com',
            ], '192.0.2.3'),
            $unknownSession
        )->resendEmailVerification();

        $this->assertSame($knownMessage, $unknownSession->get('email_verification_message'));
        $this->assertSame(
            'Si cette adresse attend une vérification, un nouveau lien a été envoyé.',
            $knownMessage
        );
    }

    private function controller(Engine $app, Session $session): AuthController
    {
        return new AuthController(
            $app,
            $this->db,
            $session,
            new CsrfToken($session),
            new DevelopmentEmailOutbox(
                new Config(['app' => ['env' => 'development']]),
                $this->outboxDirectory
            )
        );
    }

    private function newSession(): Session
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $session->set('auth_csrf', 'csrf-token-test');
        $session->set('email_verification_csrf', 'csrf-token-test');

        return $session;
    }

    /**
     * @param array<string,string> $data
     */
    private function makeApp(
        array $data,
        string $ip,
        string $redirectUrl = '/login'
    ): Engine {
        $request = new class ($data, $ip) {
            /** @var \ArrayObject<string,string> */
            public $data;

            /** @var string */
            public $ip;

            /** @var array<string,string> */
            public $query = [];

            /**
             * @param array<string,string> $data
             */
            public function __construct(array $data, string $ip)
            {
                $this->data = new \ArrayObject($data);
                $this->ip = $ip;
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->onlyMethods(['get'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
        $app->expects($this->once())
            ->method('redirect')
            ->with($redirectUrl);

        return $app;
    }
}
