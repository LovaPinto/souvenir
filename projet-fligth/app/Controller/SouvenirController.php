<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Souvenir;
use App\Model\Categorie;
<<<<<<< HEAD
use flight\Engine;
=======
use flight\database\SimplePdo;
>>>>>>> origin/Tsiky
use flight\Session;
use PDOException;
use RuntimeException;

class SouvenirController
{
    private Souvenir $model;
    private Categorie $categorieModel;
    private Session $session;
    private Engine $app;

    private int $utilisateurId;

<<<<<<< HEAD
    public function __construct(Engine $app, Session $session)
=======
    // ==========================================
    // CONSTRUCTEUR ET CONNEXION SQLITE3
    // ==========================================

    public function __construct(Session $session, SimplePdo $db)
>>>>>>> origin/Tsiky
    {
        $this->app = $app;
        $this->session = $session;

        $utilisateur = $session->get('utilisateur');
        $identifiant = is_array($utilisateur)
            ? filter_var($utilisateur['id'] ?? null, FILTER_VALIDATE_INT)
            : false;

        if (!is_int($identifiant) || $identifiant < 1) {
            throw new RuntimeException('Authentification requise.');
        }

        $this->utilisateurId = $identifiant;

        $this->model = new Souvenir($db);

        $this->categorieModel = new Categorie($db);
    }

    // ==========================================
    // PROTECTION CSRF
    // ==========================================

    private function csrfToken(): string
    {
        $token = $this->session->get('souvenir_csrf');

        if (!is_string($token) || $token === '') {

            $token = bin2hex(random_bytes(32));

            $this->session->set(
                'souvenir_csrf',
                $token
            );

            $this->session->commit();
        }

        return $token;
    }

    private function verifierCsrf(): void
    {
        $jeton = $_POST['csrf'] ?? '';

        $tokenSession = $this->session->get(
            'souvenir_csrf'
        );

        if (
            !is_string($jeton) ||
            !is_string($tokenSession) ||
            $tokenSession === '' ||
            !hash_equals($tokenSession, $jeton)
        ) {
            http_response_code(403);
            exit('Formulaire invalide.');
        }
    }

    // ==========================================
    // LECTURE DES CHAMPS DU FORMULAIRE
    // ==========================================

    private function lireChamp(string $champ): string
    {
        $valeur = $_POST[$champ] ?? '';

        return is_string($valeur)
            ? trim($valeur)
            : '';
    }

    // ==========================================
    // RECUPERER UN SOUVENIR
    // ==========================================

    /**
     * @param string|int $id
     * @return array<string, mixed>
     */
    private function trouverSouvenir($id): array
    {
        if (
            !ctype_digit((string) $id) ||
            (int) $id <= 0
        ) {
            http_response_code(404);
            exit('Identifiant invalide.');
        }

        $souvenir = $this->model->getById(
            (int) $id,
            $this->utilisateurId
        );

        if ($souvenir === null) {

            http_response_code(404);

            exit('Souvenir introuvable.');
        }

        return $souvenir;
    }

    // ==========================================
    // VALIDATION DES INFORMATIONS
    // ==========================================

    private function validerSouvenir(
        string $titre,
        string $description,
        string $lieu,
        string $dateSouvenir,
        int $categorieId
    ): string {

        $dateValide = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dateSouvenir
        );

        if ($titre === '') {

            return 'Veuillez saisir un titre.';

        } elseif ($description === '') {

            return 'Veuillez saisir une description.';

        } elseif (mb_strlen($titre) > 150) {

            return 'Le titre est trop long.';

        } elseif (mb_strlen($description) > 5000) {

            return 'La description est trop longue.';

        } elseif (mb_strlen($lieu) > 150) {

            return 'Le nom du lieu est trop long.';

        } elseif (
            !$dateValide ||
            $dateValide->format('Y-m-d') !== $dateSouvenir
        ) {

            return 'Veuillez saisir une date valide.';

        } elseif ($categorieId <= 0) {

            return 'Veuillez sélectionner une catégorie.';

        } elseif (
            $this->categorieModel->getById(
                $categorieId,
                $this->utilisateurId
            ) === null
        ) {

            return 'Cette catégorie est invalide.';
        }

        return '';
    }

    // ==========================================
    // LISTE, RECHERCHE, FILTRE, TRI ET PAGINATION
    // ==========================================

    public function index(): void
    {
        $recherche = $_GET['recherche'] ?? '';

        $recherche = is_string($recherche)
            ? trim($recherche)
            : '';

        $categorieId = max(
            0,
            (int) ($_GET['categorie'] ?? 0)
        );

        $tri = $_GET['tri'] ?? 'recent';

        if (!in_array(
            $tri,
            ['recent', 'ancien', 'titre'],
            true
        )) {
            $tri = 'recent';
        }

        $page = max(
            1,
            (int) ($_GET['page'] ?? 1)
        );

        // Nombre de souvenirs par page
        $limite = 5;

        // Nombre total de souvenirs
        $total = $this->model->compter(
            $this->utilisateurId,
            $recherche,
            $categorieId
        );

        $nombrePages = max(
            1,
            (int) ceil($total / $limite)
        );

        $page = min($page, $nombrePages);

        $offset = ($page - 1) * $limite;

        // Recuperer les souvenirs depuis SQLite3
        $souvenirs = $this->model->getAll(
            $this->utilisateurId,
            $recherche,
            $categorieId,
            $tri,
            $limite,
            $offset
        );

<<<<<<< HEAD
        $categories = $this->categorieModel->getAll();
=======
        // Recuperer les categories
        $categories = $this->categorieModel->getAll(
            $this->utilisateurId
        );
>>>>>>> origin/Tsiky

        $csrf = $this->csrfToken();

        require __DIR__ . '/../views/souvenirs/index.php';
    }

    // ==========================================
    // LISTE DES FAVORIS
    // ==========================================

    public function favoris(): void
    {
        $recherche = $_GET['recherche'] ?? '';
        $recherche = is_string($recherche)
            ? trim($recherche)
            : '';

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limite = 5;

        $total = $this->model->compter(
            $this->utilisateurId,
            $recherche,
            0,
            true
        );

        $nombrePages = max(1, (int) ceil($total / $limite));
        $page = min($page, $nombrePages);
        $offset = ($page - 1) * $limite;

        $souvenirs = $this->model->getAll(
            $this->utilisateurId,
            $recherche,
            0,
            'recent',
            $limite,
            $offset,
            true
        );

        $csrf = $this->csrfToken();

        require __DIR__ . '/../views/favoris/index.php';
    }

    // ==========================================
    // AJOUTER OU RETIRER UN FAVORI
    // ==========================================

    /** @param int|string $id */
    public function basculerFavori($id): void
    {
        $this->verifierCsrf();

        $retour = $this->lireChamp('retour');
        if (!in_array($retour, ['souvenirs', 'favoris'], true)) {
            http_response_code(400);
            exit('Destination invalide.');
        }

        $this->trouverSouvenir($id);

        if (!$this->model->basculerFavori(
            (int) $id,
            $this->utilisateurId
        )) {
            http_response_code(404);
            exit('Souvenir introuvable.');
        }

        $destination = $retour === 'favoris'
            ? '/favoris'
            : '/souvenirs';

        header('Location: ' . $destination, true, 303);
        exit;
    }

    // ==========================================
    // CORBEILLE
    // ==========================================

    public function corbeille(): void
    {
        $recherche = $_GET['recherche'] ?? '';
        $recherche = is_string($recherche)
            ? trim($recherche)
            : '';

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limite = 5;
        $total = $this->model->compterCorbeille($this->utilisateurId);
        $totalResultats = $this->model->compterCorbeille(
            $this->utilisateurId,
            $recherche
        );
        $nombrePages = max(1, (int) ceil($totalResultats / $limite));
        $page = min($page, $nombrePages);
        $offset = ($page - 1) * $limite;

        $souvenirs = $this->model->getCorbeille(
            $this->utilisateurId,
            $recherche,
            $limite,
            $offset
        );
        $csrf = $this->csrfToken();

        require __DIR__ . '/../views/corbeille/index.php';
    }

    /**
     * @param int|string $id
     * @return array<string, mixed>
     */
    private function trouverSouvenirCorbeille($id): array
    {
        if (!ctype_digit((string) $id) || (int) $id <= 0) {
            http_response_code(404);
            exit('Identifiant invalide.');
        }

        $souvenir = $this->model->getCorbeilleById(
            (int) $id,
            $this->utilisateurId
        );

        if ($souvenir === null) {
            http_response_code(404);
            exit('Souvenir introuvable dans la corbeille.');
        }

        return $souvenir;
    }

    /** @param int|string $id */
    public function restaurerSouvenir($id): void
    {
        $this->verifierCsrf();
        $this->trouverSouvenirCorbeille($id);

        if (!$this->model->restaurer(
            (int) $id,
            $this->utilisateurId
        )) {
            http_response_code(404);
            exit('Souvenir introuvable dans la corbeille.');
        }

        header('Location: /corbeille?success=restauration', true, 303);
        exit;
    }

    /** @param int|string $id */
    public function confirmerSuppressionDefinitive($id): void
    {
        $souvenir = $this->trouverSouvenirCorbeille($id);
        $csrf = $this->csrfToken();
        $erreur = '';

        require __DIR__ . '/../views/corbeille/supprimer.php';
    }

    /** @param int|string $id */
    public function supprimerDefinitivement($id): void
    {
        $this->verifierCsrf();
        $souvenir = $this->trouverSouvenirCorbeille($id);
        $csrf = $this->csrfToken();
        $erreur = '';

        try {
            if ($this->model->supprimerDefinitivement(
                (int) $id,
                $this->utilisateurId
            )) {
                header(
                    'Location: /corbeille?success=suppression',
                    true,
                    303
                );
                exit;
            }

            $erreur = 'Impossible de supprimer définitivement le souvenir.';
        } catch (PDOException $e) {
            http_response_code(500);
            $erreur = 'Une erreur est survenue pendant la suppression définitive.';
        }

        require __DIR__ . '/../views/corbeille/supprimer.php';
    }

    public function confirmerViderCorbeille(): void
    {
        $total = $this->model->compterCorbeille($this->utilisateurId);
        $csrf = $this->csrfToken();
        $erreur = '';

        require __DIR__ . '/../views/corbeille/vider.php';
    }

    public function viderCorbeille(): void
    {
        $this->verifierCsrf();
        $total = $this->model->compterCorbeille($this->utilisateurId);
        $csrf = $this->csrfToken();
        $erreur = '';

        try {
            $this->model->viderCorbeille($this->utilisateurId);
            header('Location: /corbeille?success=vidage', true, 303);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            $erreur = 'Une erreur est survenue pendant le vidage de la corbeille.';
        }

        require __DIR__ . '/../views/corbeille/vider.php';
    }

    // ==========================================
    // FORMULAIRE D'AJOUT
    // ==========================================

    public function ajouter(): void
    {
        $titre = '';
        $description = '';
        $lieu = '';
        $dateSouvenir = date('Y-m-d');
        $categorieId = 0;
        $erreur = '';

        $csrf = $this->csrfToken();

        $categories = $this->categorieModel->getAll();

        require __DIR__ . '/../views/souvenirs/ajouter.php';
    }

    // ==========================================
    // ENREGISTRER UN NOUVEAU SOUVENIR
    // ==========================================

    public function enregistrer(): void
    {
        $this->verifierCsrf();

        $csrf = $this->csrfToken();

        $titre = $this->lireChamp('titre');

        $description = $this->lireChamp('description');

        $lieu = $this->lireChamp('lieu');

        $dateSouvenir = $this->lireChamp(
            'date_souvenir'
        );

        $categorieId = (int) $this->lireChamp(
            'categorie_id'
        );

        $categories = $this->categorieModel->getAll();

        $erreur = $this->validerSouvenir(
            $titre,
            $description,
            $lieu,
            $dateSouvenir,
            $categorieId
        );

<<<<<<< HEAD
        if ($titre === '') {

            $erreur = 'Veuillez saisir un titre.';

        } elseif ($description === '') {

            $erreur = 'Veuillez saisir une description.';

        } elseif (mb_strlen($titre) > 150) {

            $erreur = 'Le titre est trop long.';

        } elseif (mb_strlen($description) > 5000) {

            $erreur = 'La description est trop longue.';

        } elseif (mb_strlen($lieu) > 150) {

            $erreur = 'Le nom du lieu est trop long.';

        } elseif (
            !$dateValide ||
            $dateValide->format('Y-m-d') !== $dateSouvenir
        ) {

            $erreur = 'Veuillez saisir une date valide.';

        } elseif ($categorieId <= 0) {

            $erreur = 'Veuillez sélectionner une catégorie.';

        } elseif (
            $this->categorieModel->getById(
                $categorieId
            ) === null
        ) {

            $erreur = 'Cette catégorie est invalide.';

        }

        // ENREGISTREMENT DANS SQLITE3

=======
>>>>>>> origin/Tsiky
        if ($erreur === '') {

            try {

                $resultat = $this->model->ajouter(
                    $titre,
                    $description,
                    $lieu,
                    $dateSouvenir,
                    $categorieId,
                    $this->utilisateurId
                );

                if ($resultat) {

                    header(
                        'Location: /souvenirs?success=ajout',
                        true,
                        303
                    );

                    exit;
                }

                $erreur = 'Impossible d’enregistrer le souvenir.';

            } catch (PDOException $e) {

                $erreur = 'Une erreur est survenue pendant l’enregistrement.';
            }
        }

        require __DIR__ . '/../views/souvenirs/ajouter.php';
    }

<<<<<<< HEAD
/**
 * @return array<string, mixed>
 */
private function trouverSouvenir(int|string $id): array
{
    if (!ctype_digit((string) $id) || (int) $id <= 0) {
        $this->app->notFound();
        exit;
=======
    // ==========================================
    // VOIR LE DETAIL D'UN SOUVENIR
    // ==========================================

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $souvenir = $this->trouverSouvenir($id);

        require __DIR__ . '/../views/souvenirs/detail.php';
>>>>>>> origin/Tsiky
    }

    // ==========================================
    // FORMULAIRE DE MODIFICATION
    // ==========================================

<<<<<<< HEAD
    if ($souvenir === null) {
        $this->app->notFound();
        exit;
    }
=======
    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        $souvenir = $this->trouverSouvenir($id);
>>>>>>> origin/Tsiky

        // Recuperer les anciennes informations
        $titre = $souvenir['titre'];

<<<<<<< HEAD
public function mettreAJour(int|string $id): void
{
    $this->verifierCsrf();
=======
        $description = $souvenir['description'];
>>>>>>> origin/Tsiky

        $lieu = $souvenir['lieu'] ?? '';

        $dateSouvenir = $souvenir['date_souvenir'];

        $categorieId = (int) $souvenir['categorie_id'];

<<<<<<< HEAD
    $categories = $this->categorieModel->getAll();
=======
        $erreur = '';
>>>>>>> origin/Tsiky

        $csrf = $this->csrfToken();

<<<<<<< HEAD
    $dateValide = \DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dateSouvenir
    );

    if ($titre === '') {

        $erreur = 'Veuillez saisir un titre.';

    } elseif ($description === '') {

        $erreur = 'Veuillez saisir une description.';

    } elseif (mb_strlen($titre) > 150) {

        $erreur = 'Le titre est trop long.';

    } elseif (mb_strlen($description) > 5000) {

        $erreur = 'La description est trop longue.';

    } elseif (mb_strlen($lieu) > 150) {

        $erreur = 'Le nom du lieu est trop long.';

    } elseif (
        !$dateValide ||
        $dateValide->format('Y-m-d') !== $dateSouvenir
    ) {

        $erreur = 'Veuillez saisir une date valide.';

    } elseif (
        $categorieId <= 0 ||
        $this->categorieModel->getById(
            $categorieId
        ) === null
    ) {
=======
        $categories = $this->categorieModel->getAll(
            $this->utilisateurId
        );
>>>>>>> origin/Tsiky

        require __DIR__ . '/../views/souvenirs/modifier.php';
    }

    // ==========================================
    // ENREGISTRER LES MODIFICATIONS
    // ==========================================

    /**
     * @param string|int $id
     */
    public function mettreAJour($id): void
    {
        $this->verifierCsrf();

        $souvenir = $this->trouverSouvenir($id);

        $titre = $this->lireChamp('titre');

        $description = $this->lireChamp('description');

        $lieu = $this->lireChamp('lieu');

        $dateSouvenir = $this->lireChamp(
            'date_souvenir'
        );

        $categorieId = (int) $this->lireChamp(
            'categorie_id'
        );

        $csrf = $this->csrfToken();

        $categories = $this->categorieModel->getAll(
            $this->utilisateurId
        );

        $erreur = $this->validerSouvenir(
            $titre,
            $description,
            $lieu,
            $dateSouvenir,
            $categorieId
        );

        if ($erreur === '') {

            try {

                $resultat = $this->model->modifier(
                    (int) $id,
                    $titre,
                    $description,
                    $lieu,
                    $dateSouvenir,
                    $categorieId,
                    $this->utilisateurId
                );

                if ($resultat) {

                    header(
                        'Location: /souvenirs?success=modification',
                        true,
                        303
                    );

                    exit;
                }

                $erreur = 'Impossible de modifier le souvenir.';

            } catch (PDOException $e) {

                $erreur = 'Une erreur est survenue pendant la modification.';
            }
        }

        require __DIR__ . '/../views/souvenirs/modifier.php';
    }

    // ==========================================
    // FORMULAIRE DE CONFIRMATION DE SUPPRESSION
    // ==========================================

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        $souvenir = $this->trouverSouvenir($id);

        $csrf = $this->csrfToken();

        $erreur = '';

        require __DIR__ . '/../views/souvenirs/supprimer.php';
    }

    // ==========================================
    // DEPLACER UN SOUVENIR DANS LA CORBEILLE
    // ==========================================

    /**
     * @param string|int $id
     */
    public function confirmerSuppression($id): void
    {
        $this->verifierCsrf();

        $souvenir = $this->trouverSouvenir($id);

        $csrf = $this->csrfToken();

        $erreur = '';

        try {

            $resultat = $this->model->supprimer(
                (int) $id,
                $this->utilisateurId
            );

            if ($resultat) {

                header(
                    'Location: /souvenirs?success=suppression',
                    true,
                    303
                );

                exit;
            }

            $erreur = 'Impossible de supprimer le souvenir.';

        } catch (PDOException $e) {

            $erreur = 'Une erreur est survenue pendant la suppression.';
        }

        require __DIR__ . '/../views/souvenirs/supprimer.php';
    }
}