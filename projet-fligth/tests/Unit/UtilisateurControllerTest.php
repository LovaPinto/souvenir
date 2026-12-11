<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\UtilisateurController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class UtilisateurControllerTest extends TestCase
{
    private SimplePdo $db;

    private Session $session;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE role (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL UNIQUE
            )'
        );
        $this->db->exec("INSERT INTO role (id, nom) VALUES (1, 'USER'), (2, 'ADMIN')");
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT,
                prenom TEXT,
                email TEXT,
                mot_de_passe TEXT,
                role_id INTEGER,
                status TEXT
            )'
        );

        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(8)),
        ]);
        $this->session->set('utilisateur_csrf', 'csrf-token-test');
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

        $controller = new UtilisateurController($app, $this->db, $this->session);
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

        $this->assertIsString($this->session->get('utilisateur_success'));
    }

    public function testMettreAJourAcceptsRouteIdAsString(): void
    {
        $this->db->exec("
            INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id, status)
            VALUES (1, 'Doe', 'Jane', 'jane@example.com', 'old-hash', 1, 'actif')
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

        $controller = new UtilisateurController($app, $this->db, $this->session);
        $controller->mettreAJour('1');

        $stmt = $this->db->prepare('SELECT email FROM utilisateur WHERE id = :id');
        $stmt->execute([':id' => 1]);
        $this->assertSame('jane.updated@example.com', $stmt->fetchColumn());
        $this->assertIsString($this->session->get('utilisateur_success'));
        $this->assertNull($this->session->get('utilisateur_warning'));
    }

    public function testModifierRendersNonceProtectedConfirmationPrompt(): void
    {
        $this->db->exec("
            INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id, status)
            VALUES (1, 'Doe', 'Jane', 'jane@example.com', 'old-hash', 1, 'actif')
        ");

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('get')->willReturnCallback(static function (string $key): string {
            return $key === 'csp_nonce' ? 'test-csp-nonce' : '/';
        });

        $controller = new UtilisateurController($app, $this->db, $this->session);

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
    }
}
