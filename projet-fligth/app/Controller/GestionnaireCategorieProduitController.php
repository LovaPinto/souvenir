<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CategorieProduit;
use App\Utils\CsrfToken;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class GestionnaireCategorieProduitController
{
    private const BASE_PATH = 'gestionnaire/categories-produits';

    private const SORTS = [
        'nom_asc' => 'Nom (A à Z)',
        'nom_desc' => 'Nom (Z à A)',
        'date_desc' => 'Plus récentes',
        'date_asc' => 'Plus anciennes',
        'produits_desc' => 'Plus de produits',
        'produits_asc' => 'Moins de produits',
    ];

    private const PAGE_SIZES = [10, 25, 50];

    private Engine $app;

    private CategorieProduit $model;

    private Session $session;

    private CsrfToken $csrfToken;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken
    ) {
        $this->app = $app;
        $this->model = new CategorieProduit($db);
        $this->session = $session;
        $this->csrfToken = $csrfToken;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->readString($query['recherche'] ?? '');
        $tri = $this->readString($query['tri'] ?? 'nom_asc');
        if (!isset(self::SORTS[$tri])) {
            $tri = 'nom_asc';
        }

        $parPage = filter_var($query['par_page'] ?? 10, FILTER_VALIDATE_INT);
        if (!is_int($parPage) || !in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = is_int($page) && $page > 0 ? $page : 1;

        $total = $this->model->compterActives($recherche);
        $nombrePages = max(1, (int) ceil($total / $parPage));
        $page = min($page, $nombrePages);

        $this->render('index', 'Catégories de produits', [
            'categories' => $this->model->lister(
                $recherche,
                $tri,
                $parPage,
                ($page - 1) * $parPage
            ),
            'recherche' => $recherche,
            'tri' => $tri,
            'tris' => self::SORTS,
            'par_page' => $parPage,
            'tailles_page' => self::PAGE_SIZES,
            'page' => $page,
            'nombre_pages' => $nombrePages,
            'total' => $total,
            'liens_pages' => $this->paginationLinks(
                $page,
                $nombrePages,
                $recherche,
                $tri,
                $parPage
            ),
            'lien_precedent' => $page > 1
                ? $this->pageQuery($page - 1, $recherche, $tri, $parPage)
                : null,
            'lien_suivant' => $page < $nombrePages
                ? $this->pageQuery($page + 1, $recherche, $tri, $parPage)
                : null,
            'success' => $this->consumeMessage('categorie_produit_success'),
            'error' => $this->consumeMessage('categorie_produit_error'),
        ]);
    }

    public function ajouter(): void
    {
        $this->renderForm('Ajouter une catégorie', '', '', null, '');
    }

    public function enregistrer(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        [$nom, $description] = $this->formValues();
        $erreur = $this->validate($nom, $description);

        if ($erreur === '' && $this->model->nomExiste($nom)) {
            $erreur = 'Une catégorie porte déjà ce nom.';
        }

        if ($erreur !== '') {
            $this->renderForm('Ajouter une catégorie', $nom, $description, null, $erreur);
            return;
        }

        try {
            $this->model->ajouter($nom, $description);
        } catch (DomainException $exception) {
            $this->renderForm('Ajouter une catégorie', $nom, $description, null, $exception->getMessage());
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                'Ajouter une catégorie',
                $nom,
                $description,
                null,
                'La catégorie n’a pas pu être enregistrée. Vérifiez son nom puis réessayez.'
            );
            return;
        }

        $this->session->set('categorie_produit_success', 'La catégorie a été ajoutée.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH));
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $category = $this->findCategory($id);
        if ($category === null) {
            $this->app->halt(404, 'Catégorie de produit introuvable.');
            return;
        }

        $this->render('detail', (string) $category['nom'], [
            'categorie' => $category,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        $category = $this->findCategory($id);
        if ($category === null) {
            $this->app->halt(404, 'Catégorie de produit introuvable.');
            return;
        }

        $this->renderForm(
            'Modifier une catégorie',
            (string) $category['nom'],
            (string) ($category['description'] ?? ''),
            $category,
            ''
        );
    }

    /**
     * @param string|int $id
     */
    public function mettreAJour($id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $category = $this->findCategory($id);
        if ($category === null) {
            $this->app->halt(404, 'Catégorie de produit introuvable.');
            return;
        }

        [$nom, $description] = $this->formValues();
        $erreur = $this->validate($nom, $description);
        $categoryId = (int) $category['id'];

        if ($erreur === '' && $this->model->nomExiste($nom, $categoryId)) {
            $erreur = 'Une catégorie porte déjà ce nom.';
        }

        if ($erreur !== '') {
            $this->renderForm(
                'Modifier une catégorie',
                $nom,
                $description,
                $category,
                $erreur
            );
            return;
        }

        try {
            $updated = $this->model->modifier($categoryId, $nom, $description);
        } catch (DomainException $exception) {
            $this->renderForm(
                'Modifier une catégorie',
                $nom,
                $description,
                $category,
                $exception->getMessage()
            );
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                'Modifier une catégorie',
                $nom,
                $description,
                $category,
                'La catégorie n’a pas pu être modifiée. Vérifiez son nom puis réessayez.'
            );
            return;
        }

        if (!$updated) {
            $this->app->halt(404, 'Catégorie de produit introuvable.');
            return;
        }

        $this->session->set('categorie_produit_success', 'La catégorie a été modifiée.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH));
    }

    /**
     * @param string|int $id
     */
    public function confirmerSuppression($id): void
    {
        $category = $this->findCategory($id);
        if ($category === null) {
            $this->app->halt(404, 'Catégorie de produit introuvable.');
            return;
        }

        $this->render('supprimer', 'Confirmer la suppression', [
            'categorie' => $category,
            'error' => $this->consumeMessage('categorie_produit_error'),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $category = $this->findCategory($id);
        if ($category === null) {
            $this->app->halt(404, 'Catégorie de produit introuvable.');
            return;
        }

        if (!$this->model->supprimerLogiquementSiInutilisee((int) $category['id'])) {
            $category = $this->findCategory($id);
            if ($category === null) {
                $this->app->halt(404, 'Catégorie de produit introuvable.');
                return;
            }

            $message = (int) $category['nombre_produits'] > 0
                ? 'Cette catégorie contient des produits et ne peut pas être supprimée.'
                : 'La catégorie n’a pas pu être supprimée.';
            $this->render('supprimer', 'Confirmer la suppression', [
                'categorie' => $category,
                'error' => $message,
            ]);
            return;
        }

        $this->session->set(
            'categorie_produit_success',
            'La catégorie a été supprimée logiquement. Ses données sont conservées.'
        );
        $this->app->redirect($this->applicationPath(self::BASE_PATH));
    }

    /**
     * @param array<string, mixed>|null $categorie
     */
    private function renderForm(
        string $heading,
        string $nom,
        string $description,
        ?array $categorie,
        string $error
    ): void {
        $this->render('formulaire', $heading, [
            'nom' => $nom,
            'description' => $description,
            'categorie' => $categorie,
            'error' => $error,
            'est_modification' => $categorie !== null,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $view, string $heading, array $data = []): void
    {
        $utilisateur = $this->session->get('utilisateur');
        $this->app->render(
            'gestionnaire/categories-produits/' . $view,
            array_merge([
                'title' => $heading . ' — Catégories de produits',
                'heading' => $heading,
                'active_section' => 'categories-produits',
                'menu_items' => GestionnaireController::menuItems(),
                'utilisateur' => is_array($utilisateur) ? $utilisateur : [],
                'csrf_token' => $this->csrfToken->generate(),
                'base_path' => self::BASE_PATH,
            ], $data)
        );
    }

    private function verifyCsrf(): bool
    {
        $request = $this->app->request();
        if ($this->csrfToken->isValid($request->data['csrf'] ?? null)) {
            return true;
        }

        $this->app->halt(403, 'Formulaire invalide. Rechargez la page et réessayez.');
        return false;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function formValues(): array
    {
        $data = $this->app->request()->data;

        return [
            $this->readString($data['nom'] ?? ''),
            $this->readString($data['description'] ?? ''),
        ];
    }

    private function validate(string $nom, string $description): string
    {
        if ($nom === '') {
            return 'Le nom de la catégorie est obligatoire.';
        }
        if (mb_strlen($nom) > 100) {
            return 'Le nom ne doit pas dépasser 100 caractères.';
        }
        if (mb_strlen($description) > 2000) {
            return 'La description ne doit pas dépasser 2 000 caractères.';
        }

        return '';
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findCategory($id): ?array
    {
        $categoryId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($categoryId) || $categoryId < 1) {
            return null;
        }

        return $this->model->getById($categoryId);
    }

    private function consumeMessage(string $key): ?string
    {
        $message = $this->session->get($key);
        $this->session->delete($key);

        return is_string($message) ? $message : null;
    }

    private function applicationPath(string $path): string
    {
        $baseUrl = rtrim((string) $this->app->get('flight.base_url'), '/');

        return $baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * @return array<int, array{number: int, query: string}>
     */
    private function paginationLinks(
        int $page,
        int $nombrePages,
        string $recherche,
        string $tri,
        int $parPage
    ): array {
        $links = [];
        for ($number = max(1, $page - 2); $number <= min($nombrePages, $page + 2); $number++) {
            $links[] = [
                'number' => $number,
                'query' => $this->pageQuery($number, $recherche, $tri, $parPage),
            ];
        }

        return $links;
    }

    private function pageQuery(
        int $page,
        string $recherche,
        string $tri,
        int $parPage
    ): string {
        $params = [
            'page' => $page,
            'tri' => $tri,
            'par_page' => $parPage,
        ];
        if ($recherche !== '') {
            $params['recherche'] = $recherche;
        }

        return http_build_query($params);
    }

    /**
     * @param mixed $value
     */
    private function readString($value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
