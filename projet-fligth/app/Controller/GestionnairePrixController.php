<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CategorieProduit;
use App\Model\Produit;
use App\Model\ProduitPrixHistorique;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class GestionnairePrixController extends GestionnaireBaseController
{
    private const BASE_PATH = 'gestionnaire/prix';

    private const PAGE_SIZES = [10, 25, 50];

    private Produit $produitModel;

    private CategorieProduit $categorieModel;

    private ProduitPrixHistorique $prixModel;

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
        $this->prixModel = new ProduitPrixHistorique($db);
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->readString($query['recherche'] ?? '');
        $tri = $this->readString($query['tri'] ?? 'nom_asc');
        if (!isset(Produit::tris()[$tri])) {
            $tri = 'nom_asc';
        }

        $categorieId = max(0, $this->readInt($query['categorie'] ?? 0, 0));
        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->produitModel->compter($recherche, $categorieId, '', '', '');
        $pagination = $this->paginationData($page, $parPage, $total, [
            'recherche' => $recherche,
            'categorie' => $categorieId > 0 ? $categorieId : '',
            'tri' => $tri,
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('prix/index', 'Gestion des prix', 'prix', array_merge(
            $pagination,
            [
                'produits' => $this->produitModel->lister(
                    $recherche,
                    $categorieId,
                    '',
                    '',
                    '',
                    $tri,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'categories' => $this->categorieModel->toutesActives(),
                'recherche' => $recherche,
                'categorie' => $categorieId,
                'tri' => $tri,
                'tris' => Produit::tris(),
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->renderForm($produit, '', '');
    }

    /**
     * @param string|int $id
     */
    public function mettreAJour($id): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('prix_modifier_' . (int) $id)) {
            return;
        }

        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $prix = $this->readInt($data['prix_ariary'] ?? 0, 0);
        $commentaire = $this->readString($data['commentaire'] ?? '');
        $errors = [];

        if ($prix <= 0) {
            $errors['prix_ariary'] = 'Le prix doit être supérieur à zéro.';
        } elseif ($prix > 1000000000) {
            $errors['prix_ariary'] = 'Le prix dépasse la limite autorisée.';
        }
        if (mb_strlen($commentaire) > 500) {
            $errors['commentaire'] = 'Le commentaire ne doit pas dépasser 500 caractères.';
        }

        if ($errors !== []) {
            $this->renderForm($produit, (string) $prix, $commentaire, $errors);
            return;
        }

        try {
            $updated = $this->produitModel->changerPrix(
                (int) $produit['id'],
                $prix,
                $commentaire,
                $this->utilisateurId()
            );
        } catch (DomainException $exception) {
            $this->renderForm(
                $produit,
                (string) $prix,
                $commentaire,
                ['prix_ariary' => $exception->getMessage()]
            );
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                $produit,
                (string) $prix,
                $commentaire,
                ['general' => 'Le prix n’a pas pu être modifié. Réessayez.']
            );
            return;
        }

        if (!$updated) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->success('Le prix du produit a été modifié. L’ancien prix est conservé dans l’historique.');
        $this->app->redirect(
            $this->applicationPath(self::BASE_PATH . '/' . (int) $produit['id'] . '/historique')
        );
    }

    public function historique(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->readString($query['recherche'] ?? '');
        $produitId = max(0, $this->readInt($query['produit'] ?? 0, 0));
        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->prixModel->compter($recherche, $produitId);
        $pagination = $this->paginationData($page, $parPage, $total, [
            'recherche' => $recherche,
            'produit' => $produitId > 0 ? $produitId : '',
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('prix/historique', 'Historique des prix', 'prix', array_merge(
            $pagination,
            [
                'historique' => $this->prixModel->lister(
                    $recherche,
                    $produitId,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'produits' => $this->produitModel->optionsGestion(),
                'recherche' => $recherche,
                'produit_id' => $produitId,
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    /**
     * @param string|int $id
     */
    public function historiqueProduit($id): void
    {
        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $query = $this->app->request()->query;
        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->prixModel->compter('', (int) $produit['id']);
        $pagination = $this->paginationData($page, $parPage, $total, [
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('prix/historique-produit', 'Historique du prix — ' . $produit['nom'], 'prix', array_merge(
            $pagination,
            [
                'produit' => $produit,
                'historique' => $this->prixModel->lister(
                    '',
                    (int) $produit['id'],
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    /**
     * @param array<string, mixed> $produit
     * @param array<string, string> $errors
     */
    private function renderForm(
        array $produit,
        string $prix,
        string $commentaire,
        array $errors = []
    ): void {
        $this->render('prix/formulaire', 'Modifier le prix — ' . $produit['nom'], 'prix', [
            'produit' => $produit,
            'prix' => $prix !== '' ? $prix : (string) $produit['prix_ariary'],
            'commentaire' => $commentaire,
            'erreurs' => $errors,
            'prix_recents' => $this->prixModel->pourProduit((int) $produit['id'], 5),
            'form_token' => $this->formToken->generate('prix_modifier_' . (int) $produit['id']),
            'base_path' => self::BASE_PATH,
        ]);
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
