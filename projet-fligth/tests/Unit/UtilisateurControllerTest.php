<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\UtilisateurController;
use App\Utils\AuthContext;
use App\Utils\Config;
use App\Utils\DevelopmentEmailOutbox;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class UtilisateurControllerTest extends TestCase
{
    private SimplePdo $db;

    private Session $session;

    private string $outboxDirectory;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL UNIQUE
            )'
        );
        $this->db->exec(
            "INSERT INTO role (id, nom)
             VALUES (1, 'USER'), (2, 'ADMIN'), (3, 'GESTIONNAIRE')"
        );
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT,
                prenom TEXT,
                email TEXT,
                mot_de_passe TEXT,
                role_id INTEGER,
                status TEXT,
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
        $this->db->exec(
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

        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $this->session->set('utilisateur_csrf', 'csrf-token-test');
        AuthContext::setSession($this->session);

        $this->outboxDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR . 'utilisateur_outbox_' . bin2hex(random_bytes(8));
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

    private function emailOutbox(): DevelopmentEmailOutbox
    {
        return new DevelopmentEmailOutbox(
            new Config(['app' => ['env' => 'development']]),
            $this->outboxDirectory
        );
    }

    /**
     * @param array<string,string> $data
     * @return Engine
     */
    private function mockEngine(array $data, string $redirectUrl): Engine
    {
        $request = new class ($data) {
            /** @var \ArrayObject<string,string> */
            public $data;

            /**
             * @param array<string,string> $data
             */
            public function __construct(array $data)
            {
                $this->data = new \ArrayObject($data);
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

    public function testEnregistrerCreatesAdminAndRedirects(): void
    {
        $app = $this->mockEngine([
            'csrf' => 'csrf-token-test',
            'nom' => 'Doe',
            'prenom' => 'John',
            'email' => 'Admin@Example.com',
            'mot_de_passe' => 'password123',
            'confirmation' => 'password123',
        ], '/utilisateurs/ajouter');

        $controller = new UtilisateurController(
            $app,
            $this->db,
            $this->session,
            $this->emailOutbox()
        );
        $controller->enregistrer();

        $stmt = $this->db->prepare(
            'SELECT email, mot_de_passe, role_id
             FROM utilisateur
             WHERE email = :email'
        );
        $stmt->execute([':email' => 'admin@example.com']);

        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($utilisateur);
        $this->assertSame(2, (int) $utilisateur['role_id']);
        $this->assertTrue(password_verify('password123', (string) $utilisateur['mot_de_passe']));
        $tokens = $this->db->query('SELECT COUNT(*) FROM email_verification_tokens');
        $this->assertNotFalse($tokens);
        $this->assertSame(1, (int) $tokens->fetchColumn());
        $this->assertFileExists(
            $this->outboxDirectory . DIRECTORY_SEPARATOR . 'email-verification-outbox.json'
        );

        $this->assertIsString($this->session->get('utilisateur_success'));
    }

    public function testMettreAJourAcceptsRouteIdAsString(): void
    {
        $this->db->exec("
            INSERT INTO utilisateur
                (id, nom, prenom, email, mot_de_passe, role_id, status, email_verified_at)
            VALUES (1, 'Doe', 'Jane', 'jane@example.com', 'old-hash', 1, 'actif', NULL)
        ");

        $app = $this->mockEngine([
            'csrf' => 'csrf-token-test',
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane.updated@example.com',
            'role' => 'USER',
            'status' => 'actif',
            'mot_de_passe' => '',
            'confirmation' => '',
        ], '/utilisateurs/1/modifier');

        $controller = new UtilisateurController(
            $app,
            $this->db,
            $this->session,
            $this->emailOutbox()
        );
        $controller->mettreAJour('1');

        $stmt = $this->db->prepare('SELECT email FROM utilisateur WHERE id = :id');
        $stmt->execute([':id' => 1]);
        $this->assertSame('jane@example.com', $stmt->fetchColumn());

        $pending = $this->db->query(
            'SELECT pending_email FROM email_change_requests WHERE user_id = 1'
        );
        $this->assertNotFalse($pending);
        $this->assertSame('jane.updated@example.com', $pending->fetchColumn());

        $verificationMail = file_get_contents(
            $this->outboxDirectory . DIRECTORY_SEPARATOR . 'email-verification-outbox.json'
        );
        $this->assertIsString($verificationMail);
        $this->assertStringContainsString('jane.updated@example.com', $verificationMail);
        $this->assertIsString($this->session->get('utilisateur_success'));
        $this->assertNull($this->session->get('utilisateur_warning'));
    }

    public function testRoleChangeIsRecordedWithOldAndNewRole(): void
    {
        $this->db->exec("
            INSERT INTO utilisateur
                (id, nom, prenom, email, mot_de_passe, role_id, status, email_verified_at)
            VALUES
                (1, 'Doe', 'Jane', 'jane@example.com', 'hash', 1, 'actif', CURRENT_TIMESTAMP),
                (2, 'Admin', 'Alice', 'admin@example.com', 'hash', 2, 'actif', CURRENT_TIMESTAMP)
        ");
        $this->session->set('utilisateur', [
            'id' => 2,
            'nom' => 'Admin',
            'prenom' => 'Alice',
            'email' => 'admin@example.com',
            'role' => 'ADMIN',
        ]);

        $app = $this->mockEngine([
            'csrf' => 'csrf-token-test',
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane@example.com',
            'role' => 'GESTIONNAIRE',
            'status' => 'actif',
            'mot_de_passe' => '',
            'confirmation' => '',
        ], '/utilisateurs/1/modifier');

        (new UtilisateurController(
            $app,
            $this->db,
            $this->session,
            $this->emailOutbox()
        ))->mettreAJour('1');

        $entry = $this->db->query(
            'SELECT actor_user_id, subject_user_id, action, details FROM "AuditLog"'
        );
        $this->assertNotFalse($entry);
        $row = $entry->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($row);
        $this->assertSame(2, (int) $row['actor_user_id']);
        $this->assertSame(1, (int) $row['subject_user_id']);
        $this->assertSame('role_changed', $row['action']);
        $this->assertSame(
            ['old_role' => 'USER', 'new_role' => 'GESTIONNAIRE'],
            json_decode((string) $row['details'], true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function testAccountDeactivationIsRecordedAsSoftDeletion(): void
    {
        $this->db->exec("
            INSERT INTO utilisateur
                (id, nom, prenom, email, mot_de_passe, role_id, status, email_verified_at)
            VALUES
                (1, 'Doe', 'Jane', 'jane@example.com', 'hash', 1, 'actif', CURRENT_TIMESTAMP),
                (2, 'Admin', 'Alice', 'admin@example.com', 'hash', 2, 'actif', CURRENT_TIMESTAMP)
        ");
        $this->session->set('utilisateur', [
            'id' => 2,
            'role' => 'ADMIN',
        ]);
        $app = $this->mockEngine(
            ['csrf' => 'csrf-token-test'],
            '/utilisateurs'
        );

        (new UtilisateurController(
            $app,
            $this->db,
            $this->session,
            $this->emailOutbox()
        ))->desactiver('1');

        $entry = $this->db->query(
            'SELECT actor_user_id, subject_user_id, action, target_type
             FROM "AuditLog"'
        );
        $this->assertNotFalse($entry);
        $row = $entry->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($row);
        $this->assertSame(2, (int) $row['actor_user_id']);
        $this->assertSame(1, (int) $row['subject_user_id']);
        $this->assertSame('soft_delete', $row['action']);
        $this->assertSame('user', $row['target_type']);
    }

    public function testModifierRendersNonceProtectedConfirmationPrompt(): void
    {
        $this->db->exec("
            INSERT INTO utilisateur
                (id, nom, prenom, email, mot_de_passe, role_id, status, email_verified_at)
            VALUES (1, 'Doe', 'Jane', 'jane@example.com', 'old-hash', 1, 'actif', CURRENT_TIMESTAMP)
        ");

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('get')->willReturnCallback(static function (string $key): string {
            return $key === 'csp_nonce' ? 'test-csp-nonce' : '/';
        });

        $controller = new UtilisateurController(
            $app,
            $this->db,
            $this->session,
            $this->emailOutbox()
        );

        ob_start();
        try {
            $controller->modifier('1');
            $html = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertStringContainsString('nonce="test-csp-nonce"', $html);
        $this->assertStringContainsString(
            'Êtes-vous sûr de vouloir enregistrer cette modification ?',
            $html
        );
        $this->assertStringContainsString('event.preventDefault()', $html);
        $this->assertStringContainsString('value="GESTIONNAIRE"', $html);
    }

    public function testModifierCannotChangeConnectedUsersRole(): void
    {
        $this->db->exec("
            INSERT INTO utilisateur
                (id, nom, prenom, email, mot_de_passe, role_id, status, email_verified_at)
            VALUES (2, 'Admin', 'Alice', 'admin@example.com', 'hash', 2, 'actif', CURRENT_TIMESTAMP)
        ");
        $this->session->set('utilisateur', [
            'id' => 2,
            'role' => 'ADMIN',
        ]);
        $request = new class ([
            'csrf' => 'csrf-token-test',
            'nom' => 'Admin',
            'prenom' => 'Alice',
            'email' => 'admin@example.com',
            'role' => 'GESTIONNAIRE',
            'status' => 'actif',
            'mot_de_passe' => '',
            'confirmation' => '',
        ]) {
            /** @var \ArrayObject<string,string> */
            public $data;

            /**
             * @param array<string,string> $data
             */
            public function __construct(array $data)
            {
                $this->data = new \ArrayObject($data);
            }
        };
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->onlyMethods(['get'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
        $app->expects($this->never())->method('redirect');

        ob_start();
        try {
            (new UtilisateurController(
                $app,
                $this->db,
                $this->session,
                $this->emailOutbox()
            ))->mettreAJour('2');
            $html = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertStringContainsString(
            'Vous ne pouvez pas modifier votre propre rôle.',
            $html
        );
        $role = $this->db->query(
            'SELECT r.nom FROM utilisateur u JOIN role r ON r.id = u.role_id WHERE u.id = 2'
        );
        $this->assertNotFalse($role);
        $this->assertSame('ADMIN', $role->fetchColumn());
    }
}
