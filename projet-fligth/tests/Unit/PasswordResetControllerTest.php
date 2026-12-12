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

class PasswordResetControllerTest extends TestCase
{
    private SimplePdo $db;

    private Session $session;

    private string $outboxDirectory;

    private DevelopmentEmailOutbox $outbox;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                email TEXT NOT NULL,
                mot_de_passe TEXT NOT NULL,
                status TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE password_reset_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                used_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $this->db->exec(
            'CREATE TABLE password_reset_rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_ip TEXT NOT NULL,
                requested_at TEXT NOT NULL
            )'
        );

        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $this->session->set('password_reset_csrf', 'csrf-token-test');

        $this->outboxDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR . 'password_reset_message_' . bin2hex(random_bytes(8));
        mkdir($this->outboxDirectory, 0775, true);
        $this->outbox = new DevelopmentEmailOutbox(
            new Config(['app' => ['env' => 'development']]),
            $this->outboxDirectory
        );
    }

    protected function tearDown(): void
    {
        $outboxPath = $this->outboxDirectory
            . DIRECTORY_SEPARATOR . 'password-reset-outbox.json';
        if (is_file($outboxPath)) {
            unlink($outboxPath);
        }
        if (is_dir($this->outboxDirectory)) {
            rmdir($this->outboxDirectory);
        }
    }

    public function testRequestUsesSameMessageForKnownAndUnknownEmails(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (id, email, mot_de_passe, status)
             VALUES (1, 'known@example.com', 'old-hash', 'actif')"
        );

        $knownController = new AuthController(
            $this->makeApp([
                'csrf' => 'csrf-token-test',
                'email' => 'known@example.com',
            ], '192.0.2.10'),
            $this->db,
            $this->session,
            new CsrfToken($this->session),
            $this->outbox
        );
        $knownController->requestPasswordReset();
        $knownMessage = $this->session->get('password_reset_message');

        $mailContents = file_get_contents(
            $this->outboxDirectory . DIRECTORY_SEPARATOR . 'password-reset-outbox.json'
        );
        $this->assertIsString($mailContents);
        $mail = json_decode($mailContents, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('known@example.com', $mail['to']);

        $unknownSession = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $unknownSession->set('password_reset_csrf', 'csrf-token-test');

        $unknownController = new AuthController(
            $this->makeApp([
                'csrf' => 'csrf-token-test',
                'email' => 'unknown@example.com',
            ], '192.0.2.11'),
            $this->db,
            $unknownSession,
            new CsrfToken($unknownSession),
            $this->outbox
        );
        $unknownController->requestPasswordReset();

        $this->assertSame($knownMessage, $unknownSession->get('password_reset_message'));
        $this->assertSame(
            'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.',
            $knownMessage
        );
    }

    public function testResetPasswordUpdatesPasswordAndRedirectsToLogin(): void
    {
        $this->db->exec(
            "INSERT INTO utilisateur (id, email, mot_de_passe, status)
             VALUES (1, 'user@example.com', 'old-hash', 'actif')"
        );

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $insert = $this->db->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (1, :token_hash, :expires_at)'
        );
        $insert->execute([
            ':token_hash' => $tokenHash,
            ':expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
        ]);

        $controller = new AuthController(
            $this->makeApp([
                'csrf' => 'csrf-token-test',
                'token' => $rawToken,
                'mot_de_passe' => 'new-password-123',
                'confirmation' => 'new-password-123',
            ], '192.0.2.12', '/login'),
            $this->db,
            $this->session,
            new CsrfToken($this->session),
            $this->outbox
        );
        $controller->resetPassword();

        $stmt = $this->db->prepare(
            'SELECT mot_de_passe FROM utilisateur WHERE id = :id'
        );
        $stmt->execute([':id' => 1]);
        $passwordHash = $stmt->fetchColumn();

        $this->assertIsString($passwordHash);
        $this->assertTrue(password_verify('new-password-123', $passwordHash));
        $this->assertIsString($this->session->get('password_reset_success'));
    }

    /**
     * @param array<string,string> $data
     */
    private function makeApp(
        array $data,
        string $ip,
        string $redirectUrl = '/mot-de-passe-oublie'
    ): Engine
    {
        $request = new class ($data, $ip) {
            /** @var \ArrayObject<string,string> */
            public $data;

            /** @var string */
            public $ip;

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
