<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PanierController;
use App\Controller\MesCommandesController;
use App\Model\Produit;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class PanierControllerTest extends TestCase
{
    public function testPersonalizedCheckoutCreatesOwnedDraftAndConsumesOneTimeTokens(): void
    {
        $db = $this->database();
        $userId = $this->createUser($db, 'aina@example.com');
        $categoryId = $this->createPersonalCategory($db, $userId);
        $souvenirId = $this->createSouvenir($db, $userId, $categoryId);
        $productCategoryId = $this->createProductCategory($db);
        $productId = (new Produit($db))->ajouter(
            'Album personnalisé',
            'Un album de souvenirs',
            $productCategoryId,
            12500,
            4,
            null,
            true,
            $userId
        );

        $session = $this->sessionMock([
            'utilisateur' => [
                'id' => $userId,
                'nom' => 'Rakoto',
                'prenom' => 'Aina',
                'email' => 'aina@example.com',
                'role' => 'USER',
            ],
        ]);
        $csrf = new CsrfToken($session);
        $csrfValue = $csrf->generate();
        $formToken = new FormToken($session);
        $addToken = $formToken->generate('panier_ajouter_' . $productId);
        $addApp = $this->appMock([
            'csrf' => $csrfValue,
            'form_token' => $addToken,
            'quantite' => '2',
            'souvenir_ids' => [(string) $souvenirId],
        ]);
        $addApp->expects($this->once())->method('redirect')->with('/panier');

        $controller = new PanierController(
            $addApp,
            $db,
            $session,
            $csrf,
            $formToken
        );
        $controller->ajouter($productId);

        $cart = $session->get('panier_produits');
        self::assertIsArray($cart);
        self::assertSame(2, $cart[$productId]['quantite']);
        self::assertSame([$souvenirId], $cart[$productId]['souvenir_ids']);

        $replayApp = $this->appMock([
            'csrf' => $csrfValue,
            'form_token' => $addToken,
            'quantite' => '2',
            'souvenir_ids' => [(string) $souvenirId],
        ]);
        $replayApp->expects($this->once())
            ->method('halt')
            ->with(
                403,
                'Ce formulaire a déjà été envoyé ou a expiré. Rechargez la page.'
            );
        $replayController = new PanierController(
            $replayApp,
            $db,
            $session,
            $csrf,
            $formToken
        );
        $replayController->ajouter($productId);
        self::assertSame(2, $session->get('panier_produits')[$productId]['quantite']);

        $checkoutToken = $formToken->generate('commande_personnelle');
        $checkoutApp = $this->appMock([
            'csrf' => $csrfValue,
            'form_token' => $checkoutToken,
            'adresse_livraison' => 'Lot II M 12, Antananarivo',
        ]);
        $checkoutApp->expects($this->once())
            ->method('redirect')
            ->with('/mes-commandes/1');
        (new PanierController(
            $checkoutApp,
            $db,
            $session,
            $csrf,
            $formToken
        ))->creerCommande();

        $orderStatement = $db->query(
            'SELECT utilisateur_id, statut, montant_total, adresse_livraison
             FROM commande WHERE id = 1'
        );
        self::assertNotFalse($orderStatement);
        $order = $orderStatement->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($order);
        self::assertSame($userId, (int) $order['utilisateur_id']);
        self::assertSame('draft', $order['statut']);
        self::assertSame(25000, (int) $order['montant_total']);
        self::assertSame('Lot II M 12, Antananarivo', $order['adresse_livraison']);

        $lineStatement = $db->query(
            'SELECT quantite, prix_unitaire_ariary
             FROM commande_detail WHERE commande_id = 1'
        );
        self::assertNotFalse($lineStatement);
        $line = $lineStatement->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($line);
        self::assertSame(2, (int) $line['quantite']);
        self::assertSame(12500, (int) $line['prix_unitaire_ariary']);

        $souvenirStatement = $db->query(
            'SELECT souvenir_id FROM commande_souvenir WHERE commande_id = 1'
        );
        self::assertNotFalse($souvenirStatement);
        $selectedSouvenir = $souvenirStatement->fetchColumn();
        self::assertSame($souvenirId, (int) $selectedSouvenir);
        self::assertNull($session->get('panier_produits'));

        $otherSession = $this->sessionMock([
            'utilisateur' => ['id' => $userId + 100, 'prenom' => 'Autre'],
        ]);
        $ownershipApp = $this->appMock([]);
        $ownershipApp->expects($this->once())
            ->method('halt')
            ->with(404, 'Commande introuvable.');
        $ownershipApp->expects($this->never())->method('render');
        (new MesCommandesController(
            $ownershipApp,
            $db,
            $otherSession,
            new CsrfToken($otherSession),
            new FormToken($otherSession)
        ))->detail(1);
    }

    /**
     * @param array<string, string|array<int, string>> $data
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function appMock(array $data): Engine
    {
        $request = new class ($data) {
            /** @var \ArrayObject<string, mixed> */
            public $data;

            /** @var \ArrayObject<string, mixed> */
            public $query;

            /**
             * @param array<string, string|array<int, string>> $data
             */
            public function __construct(array $data)
            {
                $this->data = new \ArrayObject($data);
                $this->query = new \ArrayObject([]);
            }
        };
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'redirect', 'halt', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->willReturn('/');
        $app->method('halt')->willReturn(null);
        $app->method('redirect')->willReturn(null);
        $app->method('render')->willReturn(null);

        return $app;
    }

    /**
     * @param array<string, mixed> $values
     */
    private function sessionMock(array $values): Session
    {
        $state = $values;
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();
        $session->method('get')->willReturnCallback(
            static function (string $key) use (&$state) {
                return $state[$key] ?? null;
            }
        );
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

        return $session;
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
             SELECT 'Rakoto', 'Aina', :email, 'hash', id
             FROM role WHERE nom = 'USER' LIMIT 1"
        );
        $statement->execute([':email' => $email]);

        return (int) $db->lastInsertId();
    }

    private function createPersonalCategory(SimplePdo $db, int $userId): int
    {
        $statement = $db->prepare(
            'INSERT INTO categorie (nom, utilisateur_id) VALUES (:nom, :user_id)'
        );
        $statement->execute([':nom' => 'Voyages', ':user_id' => $userId]);

        return (int) $db->lastInsertId();
    }

    private function createSouvenir(SimplePdo $db, int $userId, int $categoryId): int
    {
        $statement = $db->prepare(
            'INSERT INTO souvenir (
                titre, description, lieu, date_souvenir, categorie_id, utilisateur_id
             ) VALUES (
                :titre, :description, :lieu, :date_souvenir, :categorie_id, :user_id
             )'
        );
        $statement->execute([
            ':titre' => 'Voyage familial',
            ':description' => 'Souvenir de vacances',
            ':lieu' => 'Nosy Be',
            ':date_souvenir' => '2026-07-12',
            ':categorie_id' => $categoryId,
            ':user_id' => $userId,
        ]);

        return (int) $db->lastInsertId();
    }

    private function createProductCategory(SimplePdo $db): int
    {
        $statement = $db->prepare(
            'INSERT INTO categorie_produit (nom, description) VALUES (:nom, :description)'
        );
        $statement->execute([':nom' => 'Album', ':description' => 'Albums de test']);

        return (int) $db->lastInsertId();
    }
}
