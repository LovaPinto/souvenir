<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CategorieProduit;
use App\Model\Produit;
use App\Model\ProduitPrixHistorique;
use App\Model\StockMouvement;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class GestionnaireProduitController extends GestionnaireBaseController
{
    private const BASE_PATH = 'gestionnaire/produits';

    private const PAGE_SIZES = [10, 25, 50];

    private const IMAGE_MAX_SIZE = 2097152;

    private const IMAGE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private Produit $produitModel;

    private CategorieProduit $categorieModel;

    private ProduitPrixHistorique $prixModel;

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
        $this->prixModel = new ProduitPrixHistorique($db);
        $this->stockModel = new StockMouvement($db);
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
        $disponibilite = $this->readString($query['disponibilite'] ?? '');
        if (!in_array($disponibilite, ['', 'disponible', 'indisponible'], true)) {
            $disponibilite = '';
        }

        $actif = $this->readString($query['actif'] ?? '');
        if (!in_array($actif, ['', 'actif', 'inactif'], true)) {
            $actif = '';
        }

        $stockFiltre = $this->readString($query['stock'] ?? '');
        if (!in_array($stockFiltre, ['', 'rupture', 'faible', 'normal'], true)) {
            $stockFiltre = '';
        }

        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->produitModel->compter(
            $recherche,
            $categorieId,
            $disponibilite,
            $actif,
            $stockFiltre
        );

        $filters = [
            'recherche' => $recherche,
            'categorie' => $categorieId > 0 ? $categorieId : '',
            'disponibilite' => $disponibilite,
            'actif' => $actif,
            'stock' => $stockFiltre,
            'tri' => $tri,
            'par_page' => $parPage,
        ];
        $pagination = $this->paginationData($page, $parPage, $total, $filters);
        $page = (int) $pagination['page'];

        $this->render('produits/index', 'Gestion des produits', 'produits', array_merge(
            $pagination,
            [
                'produits' => $this->produitModel->lister(
                    $recherche,
                    $categorieId,
                    $disponibilite,
                    $actif,
                    $stockFiltre,
                    $tri,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'categories' => $this->categorieModel->toutesActives(),
                'recherche' => $recherche,
                'categorie' => $categorieId,
                'disponibilite' => $disponibilite,
                'actif' => $actif,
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

    public function ajouter(): void
    {
        $this->renderForm('Ajouter un produit', $this->emptyValues(), [], false, null);
    }

    public function enregistrer(): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('produit_ajouter')) {
            return;
        }

        $values = $this->formValues();
        $errors = $this->validate($values, true);
        $image = $this->uploadImage($this->uploadedFile(), null);
        if ($image['error'] !== null) {
            $errors['image'] = $image['error'];
        }

        if ($errors !== []) {
            $this->renderForm('Ajouter un produit', $values, $errors, false, null);
            return;
        }

        try {
            $id = $this->produitModel->ajouter(
                $values['nom'],
                $values['description'],
                (int) $values['categorie_produit_id'],
                (int) $values['prix_ariary'],
                (int) $values['stock_initial'],
                $image['image'],
                $values['disponible'] === '1',
                $this->utilisateurId()
            );
        } catch (DomainException $exception) {
            $errors['general'] = $exception->getMessage();
            $this->renderForm('Ajouter un produit', $values, $errors, false, null);
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                'Ajouter un produit',
                $values,
                ['general' => 'Le produit n’a pas pu être enregistré. Réessayez.'],
                false,
                null
            );
            return;
        }

        $this->success('Le produit a été ajouté.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH . '/' . $id));
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $produitId = (int) $produit['id'];
        $this->render('produits/detail', (string) $produit['nom'], 'produits', [
            'produit' => $produit,
            'prix_historique' => $this->prixModel->pourProduit($produitId, 10),
            'stock_mouvements' => $this->stockModel->pourProduit($produitId, 10),
            'seuil_stock' => Produit::SEUIL_STOCK_FAIBLE,
            'base_path' => self::BASE_PATH,
        ]);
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

        $this->renderForm('Modifier un produit', [
            'nom' => (string) $produit['nom'],
            'description' => (string) $produit['description'],
            'categorie_produit_id' => (string) $produit['categorie_produit_id'],
            'prix_ariary' => (string) $produit['prix_ariary'],
            'stock_initial' => (string) $produit['stock'],
            'disponible' => (string) $produit['disponible'],
            'image' => (string) ($produit['image'] ?? ''),
            'supprimer_image' => '0',
        ], [], true, $produit);
    }

    /**
     * @param string|int $id
     */
    public function mettreAJour($id): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('produit_modifier_' . (int) $id)) {
            return;
        }

        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $produitId = (int) $produit['id'];
        $values = $this->formValues();
        $values['image'] = (string) ($produit['image'] ?? '');
        $errors = $this->validate($values, false);

        $imagePath = $produit['image'] !== null ? (string) $produit['image'] : null;
        if ($values['supprimer_image'] === '1') {
            $imagePath = null;
        }
        $upload = $this->uploadImage($this->uploadedFile(), $imagePath);
        if ($upload['error'] !== null) {
            $errors['image'] = $upload['error'];
        }
        $imagePath = $upload['image'];

        if ($errors !== []) {
            $this->renderForm('Modifier un produit', $values, $errors, true, $produit);
            return;
        }

        try {
            $updated = $this->produitModel->modifier(
                $produitId,
                $values['nom'],
                $values['description'],
                (int) $values['categorie_produit_id'],
                (int) $values['prix_ariary'],
                $imagePath,
                $values['disponible'] === '1',
                $this->utilisateurId()
            );
        } catch (DomainException $exception) {
            $errors['general'] = $exception->getMessage();
            $this->renderForm('Modifier un produit', $values, $errors, true, $produit);
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                'Modifier un produit',
                $values,
                ['general' => 'Le produit n’a pas pu être modifié. Réessayez.'],
                true,
                $produit
            );
            return;
        }

        if (!$updated) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->success('Le produit a été modifié.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH . '/' . $produitId));
    }

    /**
     * @param string|int $id
     */
    public function confirmerSuppression($id): void
    {
        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->render('produits/supprimer', 'Supprimer un produit', 'produits', [
            'produit' => $produit,
            'form_token' => $this->formToken->generate('produit_supprimer_' . (int) $produit['id']),
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('produit_supprimer_' . (int) $id)) {
            return;
        }

        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        try {
            $deleted = $this->produitModel->supprimerLogiquement((int) $produit['id']);
        } catch (DomainException $exception) {
            $this->render('produits/supprimer', 'Supprimer un produit', 'produits', [
                'produit' => $produit,
                'error' => $exception->getMessage(),
                'form_token' => $this->formToken->generate('produit_supprimer_' . (int) $produit['id']),
                'base_path' => self::BASE_PATH,
            ]);
            return;
        }

        if (!$deleted) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->success('Le produit a été supprimé logiquement. Les commandes passées sont conservées.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH));
    }

    /**
     * @param string|int $id
     */
    public function activer($id): void
    {
        $this->toggle($id, 'activer');
    }

    /**
     * @param string|int $id
     */
    public function desactiver($id): void
    {
        $this->toggle($id, 'desactiver');
    }

    /**
     * @param string|int $id
     */
    public function rendreDisponible($id): void
    {
        $this->toggle($id, 'rendreDisponible');
    }

    /**
     * @param string|int $id
     */
    public function rendreIndisponible($id): void
    {
        $this->toggle($id, 'rendreIndisponible');
    }

    /**
     * @param string|int $id
     */
    private function toggle($id, string $action): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $produit = $this->findProduit($id);
        if ($produit === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $labels = [
            'activer' => 'Le produit a été activé.',
            'desactiver' => 'Le produit a été désactivé.',
            'rendreDisponible' => 'Le produit est maintenant disponible.',
            'rendreIndisponible' => 'Le produit est maintenant indisponible.',
        ];

        $ok = match ($action) {
            'activer' => $this->produitModel->activer((int) $produit['id']),
            'desactiver' => $this->produitModel->desactiver((int) $produit['id']),
            'rendreDisponible' => $this->produitModel->rendreDisponible((int) $produit['id']),
            'rendreIndisponible' => $this->produitModel->rendreIndisponible((int) $produit['id']),
            default => false,
        };

        if (!$ok) {
            $this->failure('Le produit n’a pas pu être mis à jour.');
        } else {
            $this->success($labels[$action] ?? 'Le produit a été mis à jour.');
        }

        $this->app->redirect($this->applicationPath(self::BASE_PATH . '/' . (int) $produit['id']));
    }

    /**
     * @return array<string, string>
     */
    private function emptyValues(): array
    {
        return [
            'nom' => '',
            'description' => '',
            'categorie_produit_id' => '',
            'prix_ariary' => '',
            'stock_initial' => '0',
            'disponible' => '1',
            'image' => '',
            'supprimer_image' => '0',
        ];
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $produit
     */
    private function renderForm(
        string $heading,
        array $values,
        array $errors,
        bool $modification,
        ?array $produit
    ): void {
        $this->render('produits/formulaire', $heading, 'produits', [
            'valeurs' => array_merge($this->emptyValues(), $values),
            'erreurs' => $errors,
            'est_modification' => $modification,
            'produit' => $produit,
            'categories' => $this->categorieModel->toutesActives(),
            'form_token' => $this->formToken->generate(
                $modification && $produit !== null
                    ? 'produit_modifier_' . (int) $produit['id']
                    : 'produit_ajouter'
            ),
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function formValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom' => $this->readString($data['nom'] ?? ''),
            'description' => $this->readString($data['description'] ?? ''),
            'categorie_produit_id' => (string) $this->readInt($data['categorie_produit_id'] ?? 0, 0),
            'prix_ariary' => (string) $this->readInt($data['prix_ariary'] ?? 0, 0),
            'stock_initial' => (string) $this->readInt($data['stock_initial'] ?? 0, 0),
            'disponible' => $this->readString($data['disponible'] ?? '0') === '1' ? '1' : '0',
            'image' => '',
            'supprimer_image' => $this->readString($data['supprimer_image'] ?? '0') === '1' ? '1' : '0',
        ];
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validate(array $values, bool $creation): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom du produit est obligatoire.';
        } elseif (mb_strlen($values['nom']) > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        if ($values['description'] === '') {
            $errors['description'] = 'La description est obligatoire.';
        } elseif (mb_strlen($values['description']) > 5000) {
            $errors['description'] = 'La description ne doit pas dépasser 5 000 caractères.';
        }

        $categorieId = (int) $values['categorie_produit_id'];
        if ($categorieId <= 0) {
            $errors['categorie_produit_id'] = 'Sélectionnez une catégorie.';
        } elseif ($this->categorieModel->getById($categorieId) === null) {
            $errors['categorie_produit_id'] = 'La catégorie sélectionnée est introuvable.';
        }

        $prix = (int) $values['prix_ariary'];
        if ($prix <= 0) {
            $errors['prix_ariary'] = 'Le prix doit être supérieur à zéro.';
        } elseif ($prix > 1000000000) {
            $errors['prix_ariary'] = 'Le prix dépasse la limite autorisée.';
        }

        if ($creation && (int) $values['stock_initial'] < 0) {
            $errors['stock_initial'] = 'Le stock initial ne peut pas être négatif.';
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function uploadedFile(): ?array
    {
        $request = $this->app->request();
        $file = $request->files['image'] ?? null;

        return is_array($file) ? $file : null;
    }

    /**
     * @param array<string, mixed>|null $file
     * @return array{image: string|null, error: string|null}
     */
    private function uploadImage(?array $file, ?string $existing): array
    {
        if ($file === null) {
            return ['image' => $existing, 'error' => null];
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return ['image' => $existing, 'error' => null];
        }
        if ($error !== UPLOAD_ERR_OK) {
            return ['image' => $existing, 'error' => 'Le téléversement de l’image a échoué.'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['image' => $existing, 'error' => 'Le fichier image est invalide.'];
        }
        if ($size <= 0 || $size > self::IMAGE_MAX_SIZE) {
            return ['image' => $existing, 'error' => 'L’image ne doit pas dépasser 2 Mo.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        if (!is_string($mime) || !isset(self::IMAGE_EXTENSIONS[$mime])) {
            return [
                'image' => $existing,
                'error' => 'Format d’image non supporté (JPG, PNG, WEBP ou GIF attendu).',
            ];
        }

        $directory = dirname(__DIR__, 2) . '/public/uploads/produits';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            return ['image' => $existing, 'error' => 'Le dossier des images est indisponible.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::IMAGE_EXTENSIONS[$mime];
        if (!move_uploaded_file($tmpName, $directory . '/' . $filename)) {
            return ['image' => $existing, 'error' => 'L’image n’a pas pu être enregistrée.'];
        }

        return ['image' => 'uploads/produits/' . $filename, 'error' => null];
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
