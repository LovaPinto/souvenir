<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\GestionnaireCategorieProduitController;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class GestionnaireCategorieProduitControllerTest extends TestCase
{
    public function testInvalidCsrfTokenStopsCategoryCreation(): void
    {
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'nom' => 'Albums',
                    'description' => '',
                    'csrf' => 'wrong-token',
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Formulaire invalide. Rechargez la page et réessayez.');

        $session = $this->createMock(Session::class);
        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->with('wrong-token')->willReturn(false);

        $controller = new GestionnaireCategorieProduitController(
            $app,
            $this->database(),
            $session,
            $csrfToken
        );
        $controller->enregistrer();
    }

    public function testValidPostCreatesCategoryAndRedirectsToItsList(): void
    {
        $request = new class {
            /** @var \ArrayObject<string, string> */
            public $data;

            public function __construct()
            {
                $this->data = new \ArrayObject([
                    'nom' => 'Albums',
                    'description' => 'Livres photo',
                    'csrf' => 'valid-token',
                ]);
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->onlyMethods(['get'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->with('flight.base_url')->willReturn('/myapp/');
        $app->expects($this->once())
            ->method('redirect')
            ->with('/myapp/gestionnaire/categories-produits');

        $session = $this->createMock(Session::class);
        $session->expects($this->once())
            ->method('set')
            ->with('categorie_produit_success', 'La catégorie a été ajoutée.');
        $csrfToken = $this->createMock(CsrfToken::class);
        $csrfToken->method('isValid')->with('valid-token')->willReturn(true);

        $db = $this->database();
        $controller = new GestionnaireCategorieProduitController(
            $app,
            $db,
            $session,
            $csrfToken
        );
        $controller->enregistrer();

        $statement = $db->query(
            "SELECT nom, description FROM categorie_produit WHERE nom = 'Albums'"
        );
        self::assertNotFalse($statement);
        $category = $statement->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($category);
        self::assertSame('Albums', $category['nom']);
        self::assertSame('Livres photo', $category['description']);
    }

    public function testAddEditAndDeleteFormsDoNotBuildProtocolRelativeUrls(): void
    {
        $twig = new Environment(
            new FilesystemLoader(dirname(__DIR__, 2) . '/app/views')
        );
        $base = [
            'title' => 'Catégories de produits',
            'heading' => 'Catégories de produits',
            'active_section' => 'categories-produits',
            'menu_items' => [],
            'utilisateur' => [],
            'csrf_token' => 'csrf-value',
            'base_path' => 'gestionnaire/categories-produits',
            'base_url' => '/',
            'nom' => 'Albums',
            'description' => '',
            'error' => '',
        ];

        $addHtml = $twig->render(
            'gestionnaire/categories-produits/formulaire.twig',
            $base + ['est_modification' => false, 'categorie' => null]
        );
        self::assertStringContainsString(
            'action="/gestionnaire/categories-produits/ajouter"',
            $addHtml
        );

        $category = [
            'id' => 3,
            'nom' => 'Albums',
            'description' => null,
            'date_creation' => '2026-12-11',
            'nombre_produits' => 0,
        ];
        $editHtml = $twig->render(
            'gestionnaire/categories-produits/formulaire.twig',
            array_merge($base, [
                'base_url' => '/myapp/',
                'est_modification' => true,
                'categorie' => $category,
            ])
        );
        self::assertStringContainsString(
            'action="/myapp/gestionnaire/categories-produits/3/modifier"',
            $editHtml
        );

        $deleteHtml = $twig->render(
            'gestionnaire/categories-produits/supprimer.twig',
            array_merge($base, [
                'base_url' => '/myapp/',
                'categorie' => $category,
            ])
        );
        self::assertStringContainsString(
            'action="/myapp/gestionnaire/categories-produits/3/supprimer"',
            $deleteHtml
        );
        self::assertStringNotContainsString('action="//', $addHtml . $editHtml . $deleteHtml);
    }

    private function database(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE categorie_produit (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
                description TEXT,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TEXT
            )'
        );
        $db->exec('CREATE TABLE produit (id INTEGER PRIMARY KEY, categorie_produit_id INTEGER)');

        return $db;
    }
}
