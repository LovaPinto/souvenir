<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CategorieProduit;
use App\Model\Produit;
use App\Model\Souvenir;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class BoutiqueController extends UtilisateurBaseController
{
    private Produit $produitModel;
    private CategorieProduit $categorieModel;
    private Souvenir $souvenirModel;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        parent::__construct($app, $db, $session, $csrfToken, $formToken);
        $this->produitModel = new Produit($db);
        $this->categorieModel = new CategorieProduit($db);
        $this->souvenirModel = new Souvenir($db);
    }

    public function index(): void
    {
        if (!$this->catalogueReady()) {
            $this->renderUnavailable();
            return;
        }

        $query = $this->app->request()->query;
        $recherche = substr(trim((string) ($query['recherche'] ?? '')), 0, 100);
        $categories = $this->categorieModel->toutesActives();
        $categorieId = max(0, $this->readInt($query['categorie'] ?? 0));
        $categoryIds = array_column($categories, 'id');
        if (!in_array($categorieId, $categoryIds, true)) {
            $categorieId = 0;
        }

        $tri = (string) ($query['tri'] ?? 'nom_asc');
        if (!in_array($tri, ['nom_asc', 'prix_asc', 'prix_desc'], true)) {
            $tri = 'nom_asc';
        }

        $parPage = 12;
        $total = $this->produitModel->compter(
            $recherche,
            $categorieId,
            'disponible',
            'actif',
            ''
        );
        $nombrePages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $this->readInt($query['page'] ?? 1, 1)), $nombrePages);
        $filters = [
            'recherche' => $recherche,
            'categorie' => $categorieId > 0 ? $categorieId : '',
            'tri' => $tri,
        ];

        $data = [
            'catalogue_disponible' => true,
            'produits' => $this->produitModel->lister(
                $recherche,
                $categorieId,
                'disponible',
                'actif',
                '',
                $tri,
                $parPage,
                ($page - 1) * $parPage
            ),
            'categories' => $categories,
            'recherche' => $recherche,
            'categorie_id' => $categorieId,
            'tri' => $tri,
            'page' => $page,
            'nombre_pages' => $nombrePages,
            'total' => $total,
            'liens_pages' => $this->paginationLinks($page, $nombrePages, $filters),
            'lien_precedent' => $page > 1
                ? $this->pageQuery($filters, $page - 1)
                : null,
            'lien_suivant' => $page < $nombrePages
                ? $this->pageQuery($filters, $page + 1)
                : null,
        ];

        if ($this->isLoggedIn()) {
            $this->render('boutique/index', 'Boutique', 'boutique', $data);
            return;
        }

        $this->app->render('visiteur/boutique', array_merge([
            'title' => 'Boutique — My Memories',
            'utilisateur' => null,
            'csrf_token' => $this->csrfToken->generate(),
            'success' => $this->consumeMessage('user_success'),
            'error' => $this->consumeMessage('user_error'),
        ], $data));
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        if (!$this->catalogueReady()) {
            $this->renderUnavailable();
            return;
        }

        $productId = filter_var($id, FILTER_VALIDATE_INT);
        $produit = is_int($productId) && $productId > 0
            ? $this->produitModel->getById($productId)
            : null;
        if (
            $produit === null
            || (int) ($produit['actif'] ?? 0) !== 1
        ) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $userId = $this->utilisateurId();
        $souvenirs = $userId > 0
            ? $this->souvenirModel->optionsPourUtilisateur($userId)
            : [];
        $disponible = (int) ($produit['disponible'] ?? 0) === 1
            && (int) ($produit['stock'] ?? 0) > 0;

        $data = [
            'produit' => $produit,
            'souvenirs' => $souvenirs,
            'disponible' => $disponible,
            'form_token' => $disponible && $userId > 0
                ? $this->formToken->generate('panier_ajouter_' . $productId)
                : null,
        ];

        if ($this->isLoggedIn()) {
            $this->render(
                'boutique/detail',
                (string) $produit['nom'] . ' — Boutique',
                'boutique',
                $data
            );
            return;
        }

        $this->app->render('visiteur/produit', array_merge([
            'title' => (string) $produit['nom'] . ' — Boutique My Memories',
            'utilisateur' => null,
            'csrf_token' => $this->csrfToken->generate(),
            'success' => $this->consumeMessage('user_success'),
            'error' => $this->consumeMessage('user_error'),
        ], $data));
    }

    private function renderUnavailable(): void
    {
        $data = ['catalogue_disponible' => false];

        if ($this->isLoggedIn()) {
            $this->render('boutique/index', 'Boutique', 'boutique', $data);
            return;
        }

        $this->app->render('visiteur/boutique', array_merge([
            'title' => 'Boutique — My Memories',
            'utilisateur' => null,
            'csrf_token' => $this->csrfToken->generate(),
            'success' => $this->consumeMessage('user_success'),
            'error' => $this->consumeMessage('user_error'),
        ], $data));
    }

    private function catalogueReady(): bool
    {
        $statement = $this->db->query(
            "SELECT COUNT(*) FROM sqlite_master
             WHERE type = 'table'
               AND name IN ('produit', 'categorie_produit')"
        );

        return $statement !== false && (int) $statement->fetchColumn() === 2;
    }

    private function isLoggedIn(): bool
    {
        return $this->utilisateurId() > 0;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function pageQuery(array $filters, int $page): string
    {
        $filters['page'] = $page;

        return http_build_query($filters);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array{number: int, query: string}>
     */
    private function paginationLinks(int $page, int $nombrePages, array $filters): array
    {
        $links = [];
        for ($number = max(1, $page - 2); $number <= min($nombrePages, $page + 2); $number++) {
            $links[] = [
                'number' => $number,
                'query' => $this->pageQuery($filters, $number),
            ];
        }

        return $links;
    }
}
