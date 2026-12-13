<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PanierController;
use App\Controller\MesCommandesController;
use App\Model\Commande;
use App\Model\Produit;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use DomainException;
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

    public function testMultiProductOrderKeepsEveryLineAndComputesTotalServerSide(): void
    {
        $db = $this->database();
        $userId = $this->createUser($db, 'multi@example.com');
        $categoryId = $this->createPersonalCategory($db, $userId);
        $voyageSouvenir = $this->createSouvenir($db, $userId, $categoryId, 'Voyage à Nosy Be');
        $anniversaireSouvenir = $this->createSouvenir($db, $userId, $categoryId, 'Anniversaire de famille');
        $noelSouvenir = $this->createSouvenir($db, $userId, $categoryId, 'Noël 2025');
        $productCategoryId = $this->createProductCategory($db);
        $livreId = $this->createProduct($db, $productCategoryId, $userId, 'Livre', 10000, 10);
        $mugId = $this->createProduct($db, $productCategoryId, $userId, 'Mug', 15000, 10);
        $cadreId = $this->createProduct($db, $productCategoryId, $userId, 'Cadre', 20000, 10);

        $session = $this->sessionMock([
            'utilisateur' => [
                'id' => $userId,
                'nom' => 'Rakoto',
                'prenom' => 'Aina',
                'email' => 'multi@example.com',
                'role' => 'USER',
            ],
        ]);
        $csrf = new CsrfToken($session);
        $formToken = new FormToken($session);

        $this->addToCart($db, $session, $csrf, $formToken, $livreId, 2, [$voyageSouvenir]);
        $this->addToCart($db, $session, $csrf, $formToken, $mugId, 1, [$anniversaireSouvenir]);
        $this->addToCart($db, $session, $csrf, $formToken, $cadreId, 1, [$noelSouvenir]);

        $cart = $session->get('panier_produits');
        self::assertIsArray($cart);
        self::assertCount(3, $cart);
        self::assertSame(1, $cart[$mugId]['quantite']);

        $this->updateCart($db, $session, $csrf, $formToken, $mugId, 3, [$anniversaireSouvenir]);

        $cart = $session->get('panier_produits');
        self::assertIsArray($cart);
        self::assertCount(3, $cart);
        self::assertSame(2, $cart[$livreId]['quantite']);
        self::assertSame(3, $cart[$mugId]['quantite']);
        self::assertSame(1, $cart[$cadreId]['quantite']);
        self::assertSame([$voyageSouvenir], $cart[$livreId]['souvenir_ids']);
        self::assertSame([$anniversaireSouvenir], $cart[$mugId]['souvenir_ids']);
        self::assertSame([$noelSouvenir], $cart[$cadreId]['souvenir_ids']);

        $checkoutApp = $this->appMock([
            'csrf' => $csrf->generate(),
            'form_token' => $formToken->generate('commande_personnelle'),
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
            'SELECT client_id, statut, montant_total FROM commande ORDER BY id ASC'
        );
        self::assertNotFalse($orderStatement);
        $orders = $orderStatement->fetchAll(\PDO::FETCH_ASSOC);
        self::assertCount(1, $orders);
        $order = $orders[0];
        self::assertSame('draft', $order['statut']);
        self::assertSame(85000, (int) $order['montant_total']);

        $lineStatement = $db->query(
            'SELECT produit_id, quantite, prix_unitaire_ariary
             FROM commande_detail WHERE commande_id = 1 ORDER BY id ASC'
        );
        self::assertNotFalse($lineStatement);
        $lines = $lineStatement->fetchAll(\PDO::FETCH_ASSOC);
        self::assertCount(3, $lines);
        $expectedLines = [
            ['produit_id' => $livreId, 'quantite' => 2, 'prix_unitaire_ariary' => 10000],
            ['produit_id' => $mugId, 'quantite' => 3, 'prix_unitaire_ariary' => 15000],
            ['produit_id' => $cadreId, 'quantite' => 1, 'prix_unitaire_ariary' => 20000],
        ];
        foreach ($expectedLines as $index => $expected) {
            self::assertSame($expected['produit_id'], (int) $lines[$index]['produit_id']);
            self::assertSame($expected['quantite'], (int) $lines[$index]['quantite']);
            self::assertSame(
                $expected['prix_unitaire_ariary'],
                (int) $lines[$index]['prix_unitaire_ariary']
            );
        }
        self::assertSame(
            85000,
            array_sum(array_map(
                static fn (array $line): int => (int) $line['quantite']
                    * (int) $line['prix_unitaire_ariary'],
                $lines
            ))
        );

        $souvenirStatement = $db->query(
            'SELECT cd.produit_id, cs.souvenir_id
             FROM commande_souvenir cs
             INNER JOIN commande_detail cd ON cd.id = cs.commande_detail_id
             WHERE cs.commande_id = 1
             ORDER BY cd.id ASC, cs.id ASC'
        );
        self::assertNotFalse($souvenirStatement);
        $souvenirMapping = [];
        foreach ($souvenirStatement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $souvenirMapping[(int) $row['produit_id']] = (int) $row['souvenir_id'];
        }
        self::assertSame([
            $livreId => $voyageSouvenir,
            $mugId => $anniversaireSouvenir,
            $cadreId => $noelSouvenir,
        ], $souvenirMapping);
        self::assertNull($session->get('panier_produits'));

        $commandes = new Commande($db);
        $orderLines = $commandes->lignes(1);
        self::assertCount(3, $orderLines);
        self::assertSame(6, array_sum(array_map(
            static fn (array $line): int => (int) $line['quantite'],
            $orderLines
        )));
        self::assertSame(
            ['Voyage à Nosy Be'],
            array_column($commandes->souvenirsPourLigne((int) $orderLines[0]['id'], $userId), 'titre')
        );
        self::assertSame(
            ['Anniversaire de famille'],
            array_column($commandes->souvenirsPourLigne((int) $orderLines[1]['id'], $userId), 'titre')
        );
        self::assertSame(
            ['Noël 2025'],
            array_column($commandes->souvenirsPourLigne((int) $orderLines[2]['id'], $userId), 'titre')
        );

        $managerRows = $commandes->lister('', '', 0, 'date_desc', 10, 0);
        self::assertCount(1, $managerRows);
        self::assertSame(3, (int) $managerRows[0]['nombre_lignes']);

        $stockOf = static function (int $productId) use ($db): int {
            $statement = $db->query('SELECT stock FROM produit WHERE id = ' . $productId);
            self::assertNotFalse($statement);

            return (int) $statement->fetchColumn();
        };

        self::assertTrue($commandes->valider(1, $userId));
        self::assertSame(8, $stockOf($livreId));
        self::assertSame(7, $stockOf($mugId));
        self::assertSame(9, $stockOf($cadreId));
        $validatedOrder = $commandes->getById(1);
        self::assertIsArray($validatedOrder);
        self::assertSame('validated', (string) $validatedOrder['statut']);

        self::assertTrue($commandes->annuler(1, $userId));
        self::assertSame(10, $stockOf($livreId));
        self::assertSame(10, $stockOf($mugId));
        self::assertSame(10, $stockOf($cadreId));
        $cancelledOrder = $commandes->getById(1);
        self::assertIsArray($cancelledOrder);
        self::assertSame('cancelled', (string) $cancelledOrder['statut']);

        try {
            $commandes->creer(
                (int) $order['client_id'],
                'Lot II M 12, Antananarivo',
                [
                    ['produit_id' => $livreId, 'quantite' => 1],
                    ['produit_id' => $livreId, 'quantite' => 2],
                ],
                $userId
            );
            self::fail('An order must not contain the same product twice.');
        } catch (DomainException $exception) {
            self::assertStringContainsString('une seule ligne', $exception->getMessage());
        }

        try {
            $commandes->creer(
                (int) $order['client_id'],
                'Lot II M 12, Antananarivo',
                [['produit_id' => $mugId, 'quantite' => 0]],
                $userId
            );
            self::fail('A non-positive quantity must be rejected.');
        } catch (DomainException $exception) {
            self::assertStringContainsString('quantité positive', $exception->getMessage());
        }
    }

    public function testValidationRestoresEveryStockWhenOneLineExceedsStock(): void
    {
        $db = $this->database();
        $userId = $this->createUser($db, 'atomic@example.com');
        $productCategoryId = $this->createProductCategory($db);
        $mugId = $this->createProduct($db, $productCategoryId, $userId, 'Mug', 15000, 10);
        $rareId = $this->createProduct($db, $productCategoryId, $userId, 'Livre rare', 10000, 1);

        $clientStatement = $db->prepare(
            "INSERT INTO client (nom, prenom, email, adresse)
             VALUES ('Rakoto', 'Aina', 'atomic@example.com', 'Lot II M 12')"
        );
        $clientStatement->execute();
        $clientId = (int) $db->lastInsertId();

        $commandes = new Commande($db);
        $orderId = $commandes->creer(
            $clientId,
            'Lot II M 12, Antananarivo',
            [
                ['produit_id' => $mugId, 'quantite' => 3],
                ['produit_id' => $rareId, 'quantite' => 2],
            ],
            $userId
        );

        try {
            $commandes->valider($orderId, $userId);
            self::fail('Validation must fail when one line exceeds the available stock.');
        } catch (DomainException $exception) {
            self::assertStringContainsString('Stock insuffisant', $exception->getMessage());
        }

        $stockOf = static function (int $productId) use ($db): int {
            $statement = $db->query('SELECT stock FROM produit WHERE id = ' . $productId);
            self::assertNotFalse($statement);

            return (int) $statement->fetchColumn();
        };

        self::assertSame(10, $stockOf($mugId));
        self::assertSame(1, $stockOf($rareId));
        $draftOrder = $commandes->getById($orderId);
        self::assertIsArray($draftOrder);
        self::assertSame('draft', (string) $draftOrder['statut']);
    }

    /**
     * @param array<int, int> $souvenirIds
     */
    private function addToCart(
        SimplePdo $db,
        Session $session,
        CsrfToken $csrf,
        FormToken $formToken,
        int $productId,
        int $quantity,
        array $souvenirIds
    ): void {
        $app = $this->appMock([
            'csrf' => $csrf->generate(),
            'form_token' => $formToken->generate('panier_ajouter_' . $productId),
            'quantite' => (string) $quantity,
            'souvenir_ids' => array_map('strval', $souvenirIds),
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/panier');
        (new PanierController($app, $db, $session, $csrf, $formToken))->ajouter($productId);
    }

    /**
     * @param array<int, int> $souvenirIds
     */
    private function updateCart(
        SimplePdo $db,
        Session $session,
        CsrfToken $csrf,
        FormToken $formToken,
        int $productId,
        int $quantity,
        array $souvenirIds
    ): void {
        $app = $this->appMock([
            'csrf' => $csrf->generate(),
            'form_token' => $formToken->generate('panier_modifier_' . $productId),
            'quantite' => (string) $quantity,
            'souvenir_ids' => array_map('strval', $souvenirIds),
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/panier');
        (new PanierController($app, $db, $session, $csrf, $formToken))->modifier($productId);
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

    private function createSouvenir(
        SimplePdo $db,
        int $userId,
        int $categoryId,
        string $titre = 'Voyage familial'
    ): int {
        $statement = $db->prepare(
            'INSERT INTO souvenir (
                titre, description, lieu, date_souvenir, categorie_id, utilisateur_id
             ) VALUES (
                :titre, :description, :lieu, :date_souvenir, :categorie_id, :user_id
             )'
        );
        $statement->execute([
            ':titre' => $titre,
            ':description' => 'Souvenir de vacances',
            ':lieu' => 'Nosy Be',
            ':date_souvenir' => '2026-07-12',
            ':categorie_id' => $categoryId,
            ':user_id' => $userId,
        ]);

        return (int) $db->lastInsertId();
    }

    private function createProduct(
        SimplePdo $db,
        int $categoryId,
        int $userId,
        string $nom,
        int $prix,
        int $stock
    ): int {
        return (new Produit($db))->ajouter(
            $nom,
            'Description de ' . $nom,
            $categoryId,
            $prix,
            $stock,
            null,
            true,
            $userId
        );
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
