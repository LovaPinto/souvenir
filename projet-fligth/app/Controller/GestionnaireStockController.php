<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CategorieProduit;
use App\Model\Produit;
use App\Model\StockMouvement;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class GestionnaireStockController extends GestionnaireBaseController
{
    private const BASE_PATH = 'gestionnaire/stocks';

    private const PAGE_SIZES = [10, 25, 50];

    private Produit $produitModel;

    private CategorieProduit $categorieModel;

    private StockMouvement $stockModel;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        parent::__construct($app, $session, $csrfToken, $formToken);
        $this->produitModel = new Produit($db);
        $this->categorieModel = new CategorieProduit($db);
        $this->stockModel = new StockMouvement($db);
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->readString($query['recherche'] ?? '');
        $categorieId = max(0, $this->readInt($query['categorie'] ?? 0, 0));

        $stockFiltre = $this->readString($query['stock'] ?? '');
        if (!in_array($stockFiltre, ['', 'rupture', 'faible', 'normal'], true)) {
            $stockFiltre = '';
        }

        $tri = $this->readString($query['tri'] ?? 'stock_asc');
        if (!isset(Produit::tris()[$tri])) {
            $tri = 'stock_asc';
        }

        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->produitModel->compter($recherche, $categorieId, '', '', $stockFiltre);
        $pagination = $this->paginationData($page, $parPage, $total, [
            'recherche' => $recherche,
            'categorie' => $categorieId > 0 ? $categorieId : '',
            'stock' => $stockFiltre,
            'tri' => $tri,
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('stocks/index', 'Gestion des stocks', 'stocks', array_merge(
            $pagination,
            [
                'produits' => $this->produitModel->lister(
                    $recherche,
                    $categorieId,
                    '',
                    '',
                    $stockFiltre,
                    $tri,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'categories' => $this->categorieModel->toutesActives(),
                'recherche' => $recherche,
                'categorie' => $categorieId,
                'stock_filtre' => $stockFiltre,
                'tri' => $tri,
                'tris' => Produit::tris(),
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'seuil_stock' => Produit::SEUIL_STOCK_FAIBLE,
                'alertes' => $this->produitModel->alertesStock(),
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    /**
     * @param string|int $id
     */
    public function entree($id): void
    {
        $this->renderMouvementForm($id, 'entree');
    }

    /**
     * @param string|int $id
     */
    public function enregistrerEntree($id): void
    {
        $this->enregistrerMouvement($id, 'entree');
    }

    /**
     * @param string|int $id
     */
    public function sortie($id): void
    {
        $this->renderMouvementForm($id, 'sortie');
    }

    /**
     * @param string|int $id
     */
    public function enregistrerSortie($id): void
    {
        $this->enregistrerMouvement($id, 'sortie');
    }

    /**
     * @param string|int $id
     */
    public function historique($id): void
    {
        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $query = $this->app->request()->query;
        $type = $this->readString($query['type'] ?? '');
        if (!in_array($type, ['', 'entree', 'sortie'], true)) {
            $type = '';
        }

        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->stockModel->compter('', (int) $produit['id'], $type);
        $pagination = $this->paginationData($page, $parPage, $total, [
            'type' => $type,
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('stocks/historique-produit', 'Mouvements de stock — ' . $produit['nom'], 'stocks', array_merge(
            $pagination,
            [
                'produit' => $produit,
                'mouvements' => $this->stockModel->lister(
                    '',
                    (int) $produit['id'],
                    $type,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'type' => $type,
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'seuil_stock' => Produit::SEUIL_STOCK_FAIBLE,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    public function mouvements(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->readString($query['recherche'] ?? '');
        $produitId = max(0, $this->readInt($query['produit'] ?? 0, 0));
        $type = $this->readString($query['type'] ?? '');
        if (!in_array($type, ['', 'entree', 'sortie'], true)) {
            $type = '';
        }

        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->stockModel->compter($recherche, $produitId, $type);
        $pagination = $this->paginationData($page, $parPage, $total, [
            'recherche' => $recherche,
            'produit' => $produitId > 0 ? $produitId : '',
            'type' => $type,
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('stocks/mouvements', 'Historique des mouvements de stock', 'stocks', array_merge(
            $pagination,
            [
                'mouvements' => $this->stockModel->lister(
                    $recherche,
                    $produitId,
                    $type,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'produits' => $this->produitModel->optionsGestion(),
                'recherche' => $recherche,
                'produit_id' => $produitId,
                'type' => $type,
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    /**
     * @param string|int $id
     * @param array<string, string> $errors
     */
    private function renderMouvementForm($id, string $type, array $errors = [], string $quantite = '', string $motif = ''): void
    {
        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $libelle = $type === 'entree' ? 'une entrée' : 'une sortie';
        $this->render('stocks/formulaire', ucfirst($libelle) . ' de stock — ' . $produit['nom'], 'stocks', [
            'produit' => $produit,
            'type' => $type,
            'quantite' => $quantite,
            'motif' => $motif,
            'erreurs' => $errors,
            'form_token' => $this->formToken->generate('stock_' . $type . '_' . (int) $produit['id']),
            'seuil_stock' => Produit::SEUIL_STOCK_FAIBLE,
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @param string|int $id
     */
    private function enregistrerMouvement($id, string $type): void
    {
        $form = 'stock_' . $type . '_' . (int) $id;
        if (!$this->verifyCsrf() || !$this->verifyFormToken($form)) {
            return;
        }

        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $quantite = $this->readInt($data['quantite'] ?? 0, 0);
        $motif = $this->readString($data['motif'] ?? '');
        $errors = [];

        if ($quantite <= 0) {
            $errors['quantite'] = 'La quantité doit être supérieure à zéro.';
        } elseif ($quantite > 1000000) {
            $errors['quantite'] = 'La quantité dépasse la limite autorisée.';
        }
        if (mb_strlen($motif) > 255) {
            $errors['motif'] = 'Le motif ne doit pas dépasser 255 caractères.';
        }

        if ($errors !== []) {
            $this->renderMouvementForm($id, $type, $errors, (string) $quantite, $motif);
            return;
        }

        try {
            $ok = $this->produitModel->ajusterStock(
                (int) $produit['id'],
                $type,
                $quantite,
                $motif,
                $this->utilisateurId()
            );
        } catch (DomainException $exception) {
            $this->renderMouvementForm(
                $id,
                $type,
                ['quantite' => $exception->getMessage()],
                (string) $quantite,
                $motif
            );
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderMouvementForm(
                $id,
                $type,
                ['general' => 'Le mouvement de stock n’a pas pu être enregistré.'],
                (string) $quantite,
                $motif
            );
            return;
        }

        if (!$ok) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->success(
            $type === 'entree'
                ? 'L’entrée de stock a été enregistrée.'
                : 'La sortie de stock a été enregistrée.'
        );
        $this->app->redirect(
            $this->applicationPath(self::BASE_PATH . '/' . (int) $produit['id'] . '/historique')
        );
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findProduit($id): ?array
    {
        $produitId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($produitId) || $produitId < 1) {
            return null;
        }

        return $this->produitModel->getById($produitId);
    }
}
