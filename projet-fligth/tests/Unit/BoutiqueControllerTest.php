<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\BoutiqueController;
use App\Model\Produit;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class BoutiqueControllerTest extends TestCase
{
    public function testCatalogueSearchesFiltersAndSortsRealAvailableProducts(): void
    {
        $db = $this->database();
        $userId = $this->createUser($db, 'catalogue@example.com');
        $categoryId = $this->createCategory($db, 'Albums');
        $produits = new Produit($db);
        $firstId = $produits->ajouter(
            'Album Z',
            'Couverture bleue',
            $categoryId,
            9000,
            5,
            null,
            true,
            $userId
        );
        $secondId = $produits->ajouter(
            'Album A',
            'Couverture rouge',
            $categoryId,
            4500,
            3,
            null,
            true,
            $userId
        );

        /** @var array<string, mixed>|null $rendered */
        $rendered = null;
        $app = $this->appMock(
            ['recherche' => 'Album', 'categorie' => (string) $categoryId, 'tri' => 'prix_asc'],
            static function (string $view, array $data) use (&$rendered): void {
                self::assertSame('visiteur/boutique', $view);
                $rendered = $data;
            }
        );
        $session = $this->sessionMock(null);

        (new BoutiqueController(
            $app,
            $db,
            $session,
            new CsrfToken($session),
            new FormToken($session)
        ))->index();

        self::assertIsArray($rendered);
        self::assertTrue($rendered['catalogue_disponible']);
        self::assertSame(2, $rendered['total']);
        self::assertSame('prix_asc', $rendered['tri']);
        self::assertSame($secondId, (int) $rendered['produits'][0]['id']);
        self::assertSame($firstId, (int) $rendered['produits'][1]['id']);
        self::assertSame('Albums', $rendered['produits'][0]['categorie_nom']);
    }

    public function testLoggedInUsersSeeTheBoutiqueInsideTheirAccountLayout(): void
    {
        $db = $this->database();
        $userId = $this->createUser($db, 'membre@example.com');
        $categoryId = $this->createCategory($db, 'Albums');
        (new Produit($db))->ajouter(
            'Album personnel',
            'Un album à personnaliser',
            $categoryId,
            7000,
            2,
            null,
            true,
            $userId
        );

        /** @var array<string, mixed>|null $rendered */
        $rendered = null;
        $app = $this->appMock([], static function (string $view, array $data) use (&$rendered): void {
            self::assertSame('utilisateur/boutique/index', $view);
            $rendered = $data;
        });
        $session = $this->sessionMock([
            'id' => $userId,
            'nom' => 'Test',
            'prenom' => 'Membre',
        ]);

        (new BoutiqueController(
            $app,
            $db,
            $session,
            new CsrfToken($session),
            new FormToken($session)
        ))->index();

        self::assertIsArray($rendered);
        self::assertTrue($rendered['catalogue_disponible']);
        self::assertSame('boutique', $rendered['active_section']);
        self::assertSame(1, $rendered['total']);
    }

    public function testUnavailableTablesRenderAnExplicitDependencyInsteadOfFakeProducts(): void    {
        $db = new SimplePdo('sqlite::memory:');
        /** @var array<string, mixed>|null $rendered */
        $rendered = null;
        $app = $this->appMock([], static function (string $view, array $data) use (&$rendered): void {
            self::assertSame('visiteur/boutique', $view);
            $rendered = $data;
        });
        $session = $this->sessionMock(null);

        (new BoutiqueController(
            $app,
            $db,
            $session,
            new CsrfToken($session),
            new FormToken($session)
        ))->index();

        self::assertIsArray($rendered);
        self::assertFalse($rendered['catalogue_disponible']);
        self::assertArrayNotHasKey('produits', $rendered);
    }

    private function database(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $files = glob(dirname(__DIR__, 2) . '/app/migrations/*.sql');
        self::assertNotFalse($files);
        sort($files);
        foreach ($files as $file) {
            $sql = file_get_contents($file);
            self::assertNotFalse($sql);
            $db->exec($sql);
        }

        return $db;
    }

    private function createUser(SimplePdo $db, string $email): int
    {
        $statement = $db->prepare(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             SELECT 'Test', 'User', :email, 'hash', id
             FROM role WHERE nom = 'USER' LIMIT 1"
        );
        $statement->execute([':email' => $email]);

        return (int) $db->lastInsertId();
    }

    private function createCategory(SimplePdo $db, string $name): int
    {
        $statement = $db->prepare(
            'INSERT INTO categorie_produit (nom, description) VALUES (:nom, :description)'
        );
        $statement->execute([':nom' => $name, ':description' => 'Test category']);

        return (int) $db->lastInsertId();
    }

    /**
     * @param array<string, string> $query
     * @param callable(string, array<string, mixed>): void $render
     */
    private function appMock(array $query, callable $render): Engine
    {
        $request = new class ($query) {
            /** @var \ArrayObject<string, string> */
            public $query;

            /** @var \ArrayObject<string, string> */
            public $data;

            /**
             * @param array<string, string> $query
             */
            public function __construct(array $query)
            {
                $this->query = new \ArrayObject($query);
                $this->data = new \ArrayObject([]);
            }
        };
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
        $app->method('render')->willReturnCallback($render);

        return $app;
    }

    /**
     * @param array<string, mixed>|null $user
     */
    private function sessionMock(?array $user): Session
    {
        /** @var array<string, mixed> $state */
        $state = [];
        $state['utilisateur'] = $user;
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();
        $session->method('set')->willReturnCallback(
            static function (string $key, $value) use (&$state, &$session): Session {
                $state[$key] = $value;
                return $session;
            }
        );
        $session->method('delete')->willReturnCallback(
            static function (string $key) use (&$state, &$session): Session {
                unset($state[$key]);
                return $session;
            }
        );
        $session->method('get')->willReturnCallback(
            static function (string $key) use (&$state) {
                return $state[$key] ?? null;
            }
        );

        return $session;
    }
}
