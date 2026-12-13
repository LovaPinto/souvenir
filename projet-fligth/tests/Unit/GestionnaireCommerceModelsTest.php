<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Client;
use App\Model\Commande;
use App\Model\HistoriqueCommande;
use App\Model\Produit;
use App\Model\ProduitPrixHistorique;
use App\Model\StockMouvement;
use DomainException;
use flight\database\SimplePdo;
use PDO;
use PHPUnit\Framework\TestCase;

class GestionnaireCommerceModelsTest extends TestCase
{
    private SimplePdo $db;

    private Client $clients;

    private Produit $produits;

    private Commande $commandes;

    private HistoriqueCommande $historique;

    private ProduitPrixHistorique $prix;

    private StockMouvement $stocks;

    private int $utilisateurId;

    private int $categorieId;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->applyMigrations();

        $this->db->exec(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             SELECT 'Manager', 'Test', 'manager.test@example.com', 'x', r.id
             FROM role r WHERE r.nom = 'GESTIONNAIRE' LIMIT 1"
        );
        $this->utilisateurId = (int) $this->db->lastInsertId();

        $this->db->exec(
            "INSERT INTO categorie_produit (nom, description)
             VALUES ('Albums photo', 'Catégorie de test')"
        );
        $this->categorieId = (int) $this->db->lastInsertId();

        $this->clients = new Client($this->db);
        $this->produits = new Produit($this->db);
        $this->commandes = new Commande($this->db);
        $this->historique = new HistoriqueCommande($this->db);
        $this->prix = new ProduitPrixHistorique($this->db);
        $this->stocks = new StockMouvement($this->db);
    }

    public function testAllMigrationsApplyCleanlyAndKeepReferentialIntegrity(): void
    {
        $tables = $this->queryAll(
            "SELECT name FROM sqlite_master WHERE type = 'table'",
            PDO::FETCH_COLUMN
        );

        foreach ([
            'client',
            'produit',
            'produit_prix_historique',
            'stock_mouvement',
            'commande',
            'commande_detail',
            'historique_commande',
        ] as $table) {
            self::assertContains($table, $tables);
        }

        self::assertSame([], $this->queryAll('PRAGMA foreign_key_check', PDO::FETCH_ASSOC));
    }

    public function testClientCreationSearchSoftDeleteAndDuplicateEmail(): void
    {
        $id = $this->clients->ajouter(
            'Rakoto',
            'Aina',
            'aina.rakoto@example.com',
            '0340000000',
            'Lot II M 12',
            'Antananarivo',
            'Cliente de test'
        );

        self::assertGreaterThan(0, $id);
        self::assertNotNull($this->clients->getById($id));
        self::assertTrue($this->clients->emailExiste('AINA.RAKOTO@example.com'));
        self::assertSame(1, $this->clients->compter('Rakoto', 'tous'));

        $this->expectException(DomainException::class);
        $this->clients->ajouter('Autre', 'Client', 'aina.rakoto@example.com', null, 'Adresse', null, null);
    }

    public function testProductPriceAndStockHistory(): void
    {
        $produitId = $this->produits->ajouter(
            'Album photo cuir',
            'Album relié en cuir',
            $this->categorieId,
            85000,
            10,
            null,
            true,
            $this->utilisateurId
        );

        self::assertSame(1, $this->prix->compter('', $produitId));
        self::assertSame(1, $this->stocks->compter('', $produitId, 'entree'));

        self::assertTrue($this->produits->changerPrix($produitId, 90000, 'Hausse', $this->utilisateurId));
        self::assertSame(2, $this->prix->compter('', $produitId));

        $produit = $this->produits->getById($produitId);
        self::assertIsArray($produit);
        self::assertSame(90000, (int) $produit['prix_ariary']);

        self::assertTrue($this->produits->ajusterStock($produitId, 'entree', 5, 'Réappro', $this->utilisateurId));
        self::assertTrue($this->produits->ajusterStock($produitId, 'sortie', 8, 'Vente', $this->utilisateurId));

        $produit = $this->produits->getById($produitId);
        self::assertIsArray($produit);
        self::assertSame(7, (int) $produit['stock']);

        $this->expectException(DomainException::class);
        $this->produits->ajusterStock($produitId, 'sortie', 999, 'Trop', $this->utilisateurId);
    }

    public function testOrderTransitionsMoveStockExactlyOnceAndRestoreOnCancellation(): void
    {
        $produitId = $this->createProduct(10, 1500);
        $clientId = $this->createClient('client.commande@example.com');

        $commandeId = $this->commandes->creer(
            $clientId,
            'Adresse de livraison',
            [['produit_id' => $produitId, 'quantite' => 2]],
            $this->utilisateurId
        );

        $commande = $this->commandes->getById($commandeId);
        self::assertIsArray($commande);
        self::assertSame('draft', $commande['statut']);
        self::assertSame(3000, (int) $commande['montant_total']);

        $lignes = $this->commandes->lignes($commandeId);
        self::assertCount(1, $lignes);
        self::assertSame(1500, (int) $lignes[0]['prix_unitaire_ariary']);

        self::assertTrue($this->commandes->valider($commandeId, $this->utilisateurId));
        self::assertSame(8, $this->productStock($produitId));

        try {
            $this->commandes->valider($commandeId, $this->utilisateurId);
            self::fail('A validated order must not be validated twice.');
        } catch (DomainException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }

        self::assertCount(1, $this->orderMovements($produitId, $commandeId, 'sortie'));

        self::assertTrue($this->commandes->livrer($commandeId, $this->utilisateurId));

        try {
            $this->commandes->annuler($commandeId, $this->utilisateurId);
            self::fail('A delivered order must not be cancelled.');
        } catch (DomainException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }

        $commande2 = $this->commandes->creer(
            $clientId,
            'Seconde adresse',
            [['produit_id' => $produitId, 'quantite' => 3]],
            $this->utilisateurId
        );
        self::assertTrue($this->commandes->valider($commande2, $this->utilisateurId));
        self::assertSame(5, $this->productStock($produitId));

        self::assertTrue($this->commandes->annuler($commande2, $this->utilisateurId, 'Client absent'));
        self::assertSame(8, $this->productStock($produitId));
        self::assertCount(1, $this->orderMovements($produitId, $commande2, 'entree'));

        try {
            $this->commandes->annuler($commande2, $this->utilisateurId);
            self::fail('A cancelled order must not be cancelled twice.');
        } catch (DomainException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }

        self::assertGreaterThanOrEqual(6, $this->historique->compter('', '', $clientId));
        self::assertGreaterThanOrEqual(3, count($this->historique->pourCommande($commandeId)));
    }

    public function testSoftDeletedClientKeepsItsOrders(): void
    {
        $clientId = $this->createClient('client.supprime@example.com');
        $produitId = $this->createProduct(5, 2000);

        $commandeId = $this->commandes->creer(
            $clientId,
            'Adresse conservée',
            [['produit_id' => $produitId, 'quantite' => 1]],
            $this->utilisateurId
        );

        self::assertTrue($this->clients->supprimerLogiquement($clientId));
        self::assertNull($this->clients->getById($clientId));
        self::assertNotNull($this->commandes->getById($commandeId));
    }

    public function testPersonalizedOrdersKeepPriceSnapshotsAndAreScopedToTheirOwner(): void
    {
        $userId = $this->createUser('client-owner@example.com');
        $otherUserId = $this->createUser('other-owner@example.com');
        $souvenirCategoryId = $this->createPersonalCategory($userId);
        $souvenirId = $this->createPersonalSouvenir($userId, $souvenirCategoryId);
        $otherCategoryId = $this->createPersonalCategory($otherUserId);
        $otherSouvenirId = $this->createPersonalSouvenir($otherUserId, $otherCategoryId);
        $productId = $this->createProduct(8, 12500);
        $clientId = $this->clients->ajouter(
            'Rakoto',
            'Aina',
            'client-owner@example.com',
            null,
            'Adresse propriétaire',
            null,
            null,
            $userId
        );
        $otherClientId = $this->clients->ajouter(
            'Autre',
            'Client',
            'other-owner@example.com',
            null,
            'Autre adresse',
            null,
            null,
            $otherUserId
        );

        $orderId = $this->commandes->creer(
            $clientId,
            'Adresse de livraison',
            [[
                'produit_id' => $productId,
                'quantite' => 2,
                'souvenir_ids' => [$souvenirId],
            ]],
            $userId
        );
        $otherOrderId = $this->commandes->creer(
            $otherClientId,
            'Autre adresse',
            [['produit_id' => $productId, 'quantite' => 1]],
            $otherUserId
        );

        self::assertCount(1, $this->commandes->listerPourUtilisateur($userId, '', 10, 0));
        self::assertCount(1, $this->commandes->listerPourUtilisateur($otherUserId, '', 10, 0));
        self::assertNotNull($this->commandes->getByIdPourUtilisateur($orderId, $userId));
        self::assertNull($this->commandes->getByIdPourUtilisateur($orderId, $otherUserId));
        self::assertNull($this->commandes->getByIdPourUtilisateur($otherOrderId, $userId));

        $line = $this->commandes->lignes($orderId)[0];
        self::assertSame($userId, (int) $line['utilisateur_id']);
        self::assertSame(12500, (int) $line['prix_unitaire_ariary']);
        self::assertSame(
            'Souvenir propriétaire',
            $this->commandes->souvenirsPourLigne((int) $line['id'], $userId)[0]['titre']
        );
        $this->produits->changerPrix($productId, 15000, 'Nouveau prix', $this->utilisateurId);
        self::assertSame(
            12500,
            (int) $this->commandes->lignes($orderId)[0]['prix_unitaire_ariary']
        );

        try {
            $this->commandes->creer(
                $clientId,
                'Adresse de livraison',
                [[
                    'produit_id' => $productId,
                    'quantite' => 1,
                    'souvenir_ids' => [$otherSouvenirId],
                ]],
                $userId
            );
            self::fail('Users must not attach another account’s souvenir to an order.');
        } catch (DomainException $exception) {
            self::assertStringContainsString('ne vous appartient pas', $exception->getMessage());
        }

        self::assertSame(1, $this->commandes->compterPourUtilisateur($userId));
    }

    /**
     * @return array<int, mixed>
     */
    private function queryAll(string $sql, int $fetchMode): array
    {
        $statement = $this->db->query($sql);
        self::assertNotFalse($statement);

        return $statement->fetchAll($fetchMode);
    }

    private function applyMigrations(): void
    {
        $files = glob(dirname(__DIR__, 2) . '/app/migrations/*.sql');
        self::assertNotFalse($files);
        sort($files);

        foreach ($files as $file) {
            $sql = file_get_contents($file);
            if ($sql === false) {
                self::fail('Unable to read migration ' . $file);
            }
            $this->db->exec($sql);
        }
    }

    private function createClient(string $email): int
    {
        return $this->clients->ajouter(
            'Nom',
            'Prénom',
            $email,
            null,
            'Adresse',
            'Ville',
            null
        );
    }

    private function createUser(string $email): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             SELECT 'Client', 'Test', :email, 'hash', id
             FROM role WHERE nom = 'USER' LIMIT 1"
        );
        $statement->execute([':email' => $email]);

        return (int) $this->db->lastInsertId();
    }

    private function createPersonalCategory(int $userId): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO categorie (nom, utilisateur_id) VALUES (:nom, :utilisateur_id)'
        );
        $statement->execute([
            ':nom' => 'Souvenirs de test ' . $userId,
            ':utilisateur_id' => $userId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    private function createPersonalSouvenir(int $userId, int $categoryId): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO souvenir (
                titre, description, lieu, date_souvenir, categorie_id, utilisateur_id
             ) VALUES (
                :titre, :description, :lieu, :date_souvenir, :categorie_id, :utilisateur_id
             )'
        );
        $statement->execute([
            ':titre' => 'Souvenir propriétaire',
            ':description' => 'Souvenir privé',
            ':lieu' => 'Antananarivo',
            ':date_souvenir' => '2026-07-12',
            ':categorie_id' => $categoryId,
            ':utilisateur_id' => $userId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    private function createProduct(int $stock, int $prix): int
    {
        return $this->produits->ajouter(
            'Produit ' . uniqid(),
            'Description',
            $this->categorieId,
            $prix,
            $stock,
            null,
            true,
            $this->utilisateurId
        );
    }

    private function productStock(int $produitId): int
    {
        $produit = $this->produits->getById($produitId);
        self::assertIsArray($produit);

        return (int) $produit['stock'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orderMovements(int $produitId, int $commandeId, string $type): array
    {
        return array_values(array_filter(
            $this->stocks->lister('', $produitId, $type, 100, 0),
            static function (array $row) use ($commandeId): bool {
                return (int) $row['commande_id'] === $commandeId;
            }
        ));
    }
}
