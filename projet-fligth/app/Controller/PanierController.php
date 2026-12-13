<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Commande;
use App\Model\Historique;
use App\Model\Produit;
use App\Model\Souvenir;
use App\Model\UtilisateurModel;
use DomainException;
use PDOException;

class PanierController extends UtilisateurBaseController
{
    private const CART_KEY = 'panier_produits';

    private Produit $produitModel;
    private Souvenir $souvenirModel;
    private UtilisateurModel $utilisateurModel;
    private Client $clientModel;
    private Commande $commandeModel;
    private Historique $historiqueModel;

    public function __construct(
        \flight\Engine $app,
        \flight\database\SimplePdo $db,
        \flight\Session $session,
        \App\Utils\CsrfToken $csrfToken,
        \App\Utils\FormToken $formToken
    ) {
        parent::__construct($app, $db, $session, $csrfToken, $formToken);
        $this->produitModel = new Produit($db);
        $this->souvenirModel = new Souvenir($db);
        $this->utilisateurModel = new UtilisateurModel($db);
        $this->clientModel = new Client($db);
        $this->commandeModel = new Commande($db);
        $this->historiqueModel = new Historique($db);
    }

    public function index(): void
    {
        $utilisateurId = $this->utilisateurId();
        $items = $this->itemsForCart($this->cart(), $utilisateurId);
        $this->render('panier/index', 'Mon panier', 'panier', [
            'items' => $items,
            'total' => array_sum(array_column($items, 'sous_total')),
            'panier_valide' => $items !== []
                && count(array_filter($items, static fn (array $item): bool => !$item['disponible'])) === 0,
            'token_modification' => $this->tokensForItems($items, 'panier_modifier_'),
            'token_suppression' => $this->tokensForItems($items, 'panier_supprimer_'),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function ajouter($id): void
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($productId) || $productId <= 0) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        if (
            !$this->verifyCsrf()
            || !$this->verifyFormToken('panier_ajouter_' . $productId)
        ) {
            return;
        }

        try {
            $produit = $this->findOrderableProduct($productId);
            $request = $this->app->request();
            $quantite = $this->readInt($request->data['quantite'] ?? 0);
            if ($quantite <= 0 || $quantite > (int) $produit['stock']) {
                throw new DomainException('La quantité demandée dépasse le stock disponible.');
            }

            $souvenirIds = $this->readSouvenirIds($request->data['souvenir_ids'] ?? []);
            $this->validateSouvenirs($souvenirIds, $this->utilisateurId());
            $cart = $this->cart();
            $existing = $cart[$productId] ?? null;
            if ($existing !== null && $existing['souvenir_ids'] !== $souvenirIds) {
                throw new DomainException(
                    'Ce produit est déjà dans le panier avec une autre personnalisation. '
                    . 'Modifiez la ligne existante avant de le rajouter.'
                );
            }

            $newQuantity = $quantite + ($existing['quantite'] ?? 0);
            if ($newQuantity > (int) $produit['stock']) {
                throw new DomainException('La quantité totale dépasse le stock disponible.');
            }

            $cart[$productId] = [
                'quantite' => $newQuantity,
                'souvenir_ids' => $souvenirIds,
            ];
            $this->saveCart($cart);
        } catch (DomainException $exception) {
            $this->failure($exception->getMessage());
            $this->app->redirect($this->applicationPath('boutique/' . $productId));
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->failure('Le produit n’a pas pu être ajouté au panier. Réessayez.');
            $this->app->redirect($this->applicationPath('boutique/' . $productId));
            return;
        }

        $this->success('Le produit a été ajouté au panier.');
        $this->app->redirect($this->applicationPath('panier'));
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($productId) || $productId <= 0) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        if (
            !$this->verifyCsrf()
            || !$this->verifyFormToken('panier_modifier_' . $productId)
        ) {
            return;
        }

        try {
            $cart = $this->cart();
            if (!isset($cart[$productId])) {
                throw new DomainException('Cette ligne ne figure plus dans votre panier.');
            }

            $produit = $this->findOrderableProduct($productId);
            $request = $this->app->request();
            $quantite = $this->readInt($request->data['quantite'] ?? 0);
            if ($quantite <= 0 || $quantite > (int) $produit['stock']) {
                throw new DomainException('La quantité demandée dépasse le stock disponible.');
            }

            $souvenirIds = $this->readSouvenirIds($request->data['souvenir_ids'] ?? []);
            $this->validateSouvenirs($souvenirIds, $this->utilisateurId());
            $cart[$productId] = [
                'quantite' => $quantite,
                'souvenir_ids' => $souvenirIds,
            ];
            $this->saveCart($cart);
        } catch (DomainException $exception) {
            $this->failure($exception->getMessage());
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->failure('La ligne du panier n’a pas pu être modifiée. Réessayez.');
        }

        $this->app->redirect($this->applicationPath('panier'));
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($productId) || $productId <= 0) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        if (
            !$this->verifyCsrf()
            || !$this->verifyFormToken('panier_supprimer_' . $productId)
        ) {
            return;
        }

        $cart = $this->cart();
        unset($cart[$productId]);
        $this->saveCart($cart);
        $this->success('Le produit a été retiré du panier.');
        $this->app->redirect($this->applicationPath('panier'));
    }

    public function commander(): void
    {
        $cart = $this->cart();
        if ($cart === []) {
            $this->failure('Votre panier est vide.');
            $this->app->redirect($this->applicationPath('panier'));
            return;
        }

        $user = $this->utilisateurModel->findById($this->utilisateurId());
        if (!is_array($user)) {
            $this->app->halt(404, 'Compte utilisateur introuvable.');
            return;
        }

        $this->renderCheckout(
            (string) ($user['adresse'] ?? ''),
            null,
            $cart
        );
    }

    public function creerCommande(): void
    {
        if (
            !$this->verifyCsrf()
            || !$this->verifyFormToken('commande_personnelle')
        ) {
            return;
        }

        $cart = $this->cart();
        if ($cart === []) {
            $this->failure('Votre panier est vide.');
            $this->app->redirect($this->applicationPath('panier'));
            return;
        }

        $request = $this->app->request();
        $adresse = $this->readString($request->data['adresse_livraison'] ?? '');
        if ($adresse === '' || strlen($adresse) > 500) {
            $this->renderCheckout($adresse, 'Renseignez une adresse de livraison valide (500 caractères maximum).', $cart);
            return;
        }

        try {
            $utilisateurId = $this->utilisateurId();
            $utilisateur = $this->utilisateurModel->findById($utilisateurId);
            if (!is_array($utilisateur)) {
                $this->app->halt(404, 'Compte utilisateur introuvable.');
                return;
            }

            $lignes = $this->orderLines($cart, $utilisateurId);
            $clientId = $this->clientModel->pourUtilisateur(
                $utilisateurId,
                $utilisateur,
                $adresse
            );
            $commandeId = $this->commandeModel->creer(
                $clientId,
                $adresse,
                $lignes,
                $utilisateurId
            );
            $this->historiqueModel->enregistrer(
                $utilisateurId,
                'Commande ' . $commandeId . ' créée'
            );
            $this->saveCart([]);
        } catch (DomainException $exception) {
            $this->renderCheckout($adresse, $exception->getMessage(), $cart);
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderCheckout(
                $adresse,
                'La commande n’a pas pu être enregistrée. Réessayez.',
                $cart
            );
            return;
        }

        $this->success('Votre commande a été enregistrée au statut brouillon.');
        $this->app->redirect($this->applicationPath('mes-commandes/' . $commandeId));
    }

    /**
     * @param array<int, array{quantite: int, souvenir_ids: array<int, int>}> $cart
     */
    private function renderCheckout(string $adresse, ?string $erreur, array $cart): void
    {
        $userId = $this->utilisateurId();
        $items = $this->itemsForCart($cart, $userId);
        $this->render('panier/commander', 'Confirmer la commande', 'panier', [
            'adresse_livraison' => $adresse,
            'erreur_formulaire' => $erreur,
            'form_token' => $this->formToken->generate('commande_personnelle'),
            'items' => $items,
            'total' => array_sum(array_column($items, 'sous_total')),
            'panier_valide' => $items !== []
                && count(array_filter($items, static fn (array $item): bool => !$item['disponible'])) === 0,
        ]);
    }

    /**
     * @param array<int, array{quantite: int, souvenir_ids: array<int, int>}> $cart
     * @return array<int, array{produit_id: int, quantite: int, souvenir_ids: array<int, int>}>
     */
    private function orderLines(array $cart, int $utilisateurId): array
    {
        $lines = [];
        foreach ($cart as $productId => $item) {
            $produit = $this->findOrderableProduct((int) $productId);
            if ($item['quantite'] > (int) $produit['stock']) {
                throw new DomainException(
                    'Le stock du produit « ' . $produit['nom'] . ' » a changé. Modifiez le panier.'
                );
            }
            $this->validateSouvenirs($item['souvenir_ids'], $utilisateurId);
            $lines[] = [
                'produit_id' => (int) $productId,
                'quantite' => $item['quantite'],
                'souvenir_ids' => $item['souvenir_ids'],
            ];
        }

        return $lines;
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrderableProduct(int $productId): array
    {
        $produit = $this->produitModel->getById($productId);
        if (
            $produit === null
            || (int) ($produit['actif'] ?? 0) !== 1
            || (int) ($produit['disponible'] ?? 0) !== 1
            || (int) ($produit['stock'] ?? 0) <= 0
        ) {
            throw new DomainException('Ce produit n’est plus disponible.');
        }

        return $produit;
    }

    /**
     * @param mixed $value
     * @return array<int, int>
     */
    private function readSouvenirIds($value): array
    {
        if (!is_array($value)) {
            throw new DomainException('La sélection des souvenirs est invalide.');
        }

        $ids = [];
        foreach ($value as $candidate) {
            $id = filter_var($candidate, FILTER_VALIDATE_INT);
            if (!is_int($id) || $id <= 0) {
                throw new DomainException('Un souvenir sélectionné est invalide.');
            }
            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param array<int, int> $souvenirIds
     */
    private function validateSouvenirs(array $souvenirIds, int $utilisateurId): void
    {
        foreach ($souvenirIds as $souvenirId) {
            if ($this->souvenirModel->getById($souvenirId, $utilisateurId) === null) {
                throw new DomainException(
                    'Un souvenir sélectionné est introuvable ou ne vous appartient pas.'
                );
            }
        }
    }

    /**
     * @return array<int, array{quantite: int, souvenir_ids: array<int, int>}>
     */
    private function cart(): array
    {
        $stored = $this->session->get(self::CART_KEY);
        if (!is_array($stored)) {
            return [];
        }

        $cart = [];
        foreach ($stored as $key => $line) {
            $productId = filter_var($key, FILTER_VALIDATE_INT);
            if (!is_int($productId) || $productId <= 0 || !is_array($line)) {
                continue;
            }
            $quantity = filter_var($line['quantite'] ?? null, FILTER_VALIDATE_INT);
            if (!is_int($quantity) || $quantity <= 0) {
                continue;
            }

            $souvenirs = $line['souvenir_ids'] ?? [];
            $souvenirIds = [];
            if (is_array($souvenirs)) {
                foreach ($souvenirs as $souvenirId) {
                    $parsed = filter_var($souvenirId, FILTER_VALIDATE_INT);
                    if (is_int($parsed) && $parsed > 0) {
                        $souvenirIds[] = $parsed;
                    }
                }
            }
            $cart[$productId] = [
                'quantite' => $quantity,
                'souvenir_ids' => array_values(array_unique($souvenirIds)),
            ];
        }

        return $cart;
    }

    /**
     * @param array<int, array{quantite: int, souvenir_ids: array<int, int>}> $cart
     */
    private function saveCart(array $cart): void
    {
        if ($cart === []) {
            $this->session->delete(self::CART_KEY);
            return;
        }

        $this->session->set(self::CART_KEY, $cart);
    }

    /**
     * @param array<int, array{quantite: int, souvenir_ids: array<int, int>}> $cart
     * @return array<int, array<string, mixed>>
     */
    private function itemsForCart(array $cart, int $utilisateurId): array
    {
        $souvenirOptions = $this->souvenirModel->optionsPourUtilisateur($utilisateurId);
        $souvenirsParId = [];
        foreach ($souvenirOptions as $souvenir) {
            $souvenirsParId[$souvenir['id']] = $souvenir;
        }

        $items = [];
        foreach ($cart as $productId => $item) {
            $produit = $this->produitModel->getById((int) $productId);
            $disponible = $produit !== null
                && (int) ($produit['actif'] ?? 0) === 1
                && (int) ($produit['disponible'] ?? 0) === 1
                && (int) ($produit['stock'] ?? 0) >= $item['quantite'];
            $price = $produit !== null ? (int) $produit['prix_ariary'] : 0;
            $selectedSouvenirs = [];
            foreach ($item['souvenir_ids'] as $souvenirId) {
                if (isset($souvenirsParId[$souvenirId])) {
                    $selectedSouvenirs[] = $souvenirsParId[$souvenirId];
                }
            }

            $items[] = [
                'produit_id' => (int) $productId,
                'produit' => $produit,
                'quantite' => $item['quantite'],
                'souvenir_ids' => $item['souvenir_ids'],
                'souvenirs' => $selectedSouvenirs,
                'sous_total' => $price * $item['quantite'],
                'disponible' => $disponible,
                'options_souvenirs' => $souvenirOptions,
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, string>
     */
    private function tokensForItems(array $items, string $prefix): array
    {
        $tokens = [];
        foreach ($items as $item) {
            $productId = (int) ($item['produit_id'] ?? 0);
            if ($productId > 0) {
                $tokens[$productId] = $this->formToken->generate($prefix . $productId);
            }
        }

        return $tokens;
    }
}
