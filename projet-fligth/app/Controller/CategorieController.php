<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Categorie;
<<<<<<< HEAD
use App\Model\AuditLogModel;
use flight\Engine;
=======
use flight\database\SimplePdo;
>>>>>>> origin/Tsiky
use flight\Session;
use PDO;
use PDOException;
use RuntimeException;

class CategorieController
{
    private PDO $db;
    private Categorie $model;
    private AuditLogModel $auditLog;
    private PDO $db;
    private Session $session;
<<<<<<< HEAD
    private Engine $app;
=======

    private int $utilisateurId;
>>>>>>> origin/Tsiky

    // ==========================================
    // CONSTRUCTEUR
    // ==========================================

<<<<<<< HEAD
    public function __construct(Engine $app, Session $session)
=======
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
        $this->db = $db;

<<<<<<< HEAD
        $db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $db->exec('PRAGMA foreign_keys = ON');

        $this->db = $db;
        $this->model = new Categorie($db);
        $this->auditLog = new AuditLogModel($db);
=======
        $this->model = new Categorie($this->db);
>>>>>>> origin/Tsiky
    }

    // ==========================================
    // PROTECTION CSRF
    // ==========================================

    private function csrfToken(): string
    {
        $token = $this->session->get('categorie_csrf');

        if (!is_string($token) || $token === '') {

            $token = bin2hex(random_bytes(32));

            $this->session->set(
                'categorie_csrf',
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
            'categorie_csrf'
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
    // REDIRECTION
    // ==========================================

    private function redirection(string $action): void
    {
        header(
            'Location: /categories?success=' . $action,
            true,
            303
        );

        exit;
    }

    // ==========================================
    // RECHERCHER UNE CATEGORIE PAR ID
    // ==========================================

    /**
     * @return array<string, mixed>
     */
<<<<<<< HEAD
    private function trouverCategorie(int|string $id): array
=======
    private function trouverCategorie(int $id): array
>>>>>>> origin/Tsiky
    {
        $categorie = $this->model->getById((int) $id);

        if ($categorie === null) {
<<<<<<< HEAD

            $this->app->notFound();

            exit;
=======
            http_response_code(404);
            exit('Catégorie introuvable.');
>>>>>>> origin/Tsiky
        }

        return $categorie;
    }

    // ==========================================
    // RECUPERER LE NOM DU FORMULAIRE
    // ==========================================

    private function lireNom(): string
    {
        $nom = $_POST['nom'] ?? '';

        return is_string($nom)
            ? trim($nom)
            : '';
    }

    // ==========================================
    // VALIDATION DU NOM
    // ==========================================

    private function validerNom(string $nom): string
    {
        if ($nom === '') {
            return 'Veuillez saisir le nom de la catégorie.';
        }

        if (mb_strlen($nom) > 100) {
            return 'Le nom ne doit pas dépasser 100 caractères.';
        }

        return '';
    }

    // ==========================================
    // AFFICHER ET RECHERCHER LES CATEGORIES
    // ==========================================

    public function index(): void
    {
        $request = $this->app->request();

<<<<<<< HEAD
        $recherche = $request->query['recherche'] ?? '';

        $recherche = is_string($recherche)
            ? trim($recherche)
            : '';

        $filtre = $request->query['filtre'] ?? 'tous';

        if (
            !is_string($filtre) ||
            !in_array($filtre, ['tous', 'avec', 'sans'], true)
        ) {
            $filtre = 'tous';
        }
=======
        $recherche = is_string($recherche)
            ? trim($recherche)
            : '';
>>>>>>> origin/Tsiky

        $page = max(
            1,
            (int) ($request->query['page'] ?? 1)
        );

        $limite = 10;

        $total = $this->model->compter($recherche, $filtre);

        $nombrePages = max(
            1,
            (int) ceil($total / $limite)
        );

        $page = min($page, $nombrePages);

        $offset = ($page - 1) * $limite;

        $categories = $this->model->getAll(
            $recherche,
            $filtre,
            $limite,
            $offset
        );

        require __DIR__ . '/../views/categories/index.php';
    }

    // ==========================================
    // AFFICHER LE FORMULAIRE D'AJOUT
    // ==========================================

    public function ajouter(): void
    {
        $nom = '';

        $erreur = '';

        $csrf = $this->csrfToken();

        require __DIR__ . '/../views/categories/ajouter.php';
    }

    // ==========================================
    // ENREGISTRER UNE CATEGORIE
    // ==========================================

    public function enregistrer(): void
    {
        $this->verifierCsrf();

        $csrf = $this->csrfToken();

        $nom = $this->lireNom();

        $erreur = $this->validerNom($nom);

        if ($erreur === '') {

            try {

<<<<<<< HEAD
                $this->model->ajouter($nom);
=======
                $resultat = $this->model->ajouter(
                    $nom,
                    $this->utilisateurId
                );
>>>>>>> origin/Tsiky

                if ($resultat) {
                    $this->redirection('ajout');
                }

                $erreur = 'Impossible d’ajouter la catégorie.';

            } catch (PDOException $e) {

                if ((string) $e->getCode() === '23000') {

                    $erreur = 'Cette catégorie existe déjà ou les données sont invalides.';

                } else {

                    $erreur = 'Impossible d’ajouter la catégorie.';
                }
            }
        }

        require __DIR__ . '/../views/categories/ajouter.php';
    }

    // ==========================================
    // FORMULAIRE DE MODIFICATION
    // ==========================================

<<<<<<< HEAD
    public function modifier(int|string $id): void
=======
    /**
     * @param string|int $id
     */
    public function modifier($id): void
>>>>>>> origin/Tsiky
    {
        $categorie = $this->trouverCategorie(
            (int) $id
        );

        $nom = $categorie['nom'];

        $erreur = '';

        $csrf = $this->csrfToken();

        require __DIR__ . '/../views/categories/modifier.php';
    }

    // ==========================================
    // ENREGISTRER LA MODIFICATION
    // ==========================================

<<<<<<< HEAD
    public function mettreAJour(int|string $id): void
=======
    /**
     * @param string|int $id
     */
    public function mettreAJour($id): void
>>>>>>> origin/Tsiky
    {
        $this->verifierCsrf();

        $categorie = $this->trouverCategorie(
            (int) $id
        );

        $csrf = $this->csrfToken();

        $nom = $this->lireNom();

        $erreur = $this->validerNom($nom);

        if ($erreur === '') {

            try {

                $resultat = $this->model->modifier(
                    (int) $id,
                    $nom
                );

                if (
                    $resultat ||
                    $nom === $categorie['nom']
                ) {
                    $this->redirection('modification');
                }

                $erreur = 'La catégorie n’a pas pu être modifiée.';

            } catch (PDOException $e) {

                if ((string) $e->getCode() === '23000') {

                    $erreur = 'Ce nom de catégorie existe déjà ou les données sont invalides.';

                } else {

                    $erreur = 'Impossible de modifier la catégorie.';
                }
            }
        }

        require __DIR__ . '/../views/categories/modifier.php';
    }

    // ==========================================
    // CONFIRMATION DE SUPPRESSION
    // ==========================================

<<<<<<< HEAD
    public function supprimer(int|string $id): void
=======
    /**
     * @param string|int $id
     */
    public function supprimer($id): void
>>>>>>> origin/Tsiky
    {
        $categorie = $this->trouverCategorie(
            (int) $id
        );

        $erreur = '';

        $csrf = $this->csrfToken();

        require __DIR__ . '/../views/categories/supprimer.php';
    }

    // ==========================================
    // CONFIRMER LA SUPPRESSION
    // ==========================================

<<<<<<< HEAD
    public function confirmerSuppression(int|string $id): void
=======
    /**
     * @param string|int $id
     */
    public function confirmerSuppression($id): void
>>>>>>> origin/Tsiky
    {
        $this->verifierCsrf();

        $categorie = $this->trouverCategorie(
            (int) $id
        );

        $csrf = $this->csrfToken();

        $erreur = '';

        try {
            $this->db->beginTransaction();
            $resultat = $this->model->supprimer(
                (int) $id
            );

            if ($resultat) {
<<<<<<< HEAD
                $sessionUser = $this->session->get('utilisateur');
                $actorUserId = is_array($sessionUser)
                    ? (int) ($sessionUser['id'] ?? 0)
                    : 0;
                $this->auditLog->recordPermanentDeletion(
                    $actorUserId > 0 ? $actorUserId : null,
                    'category',
                    (int) $id
                );
                $this->db->commit();
=======
>>>>>>> origin/Tsiky
                $this->redirection('suppression');
            }

            $this->db->rollBack();
            $erreur = 'Cette catégorie contient encore des souvenirs ou ne peut plus être supprimée.';

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $erreur = 'Impossible de supprimer cette catégorie.';
        }

        require __DIR__ . '/../views/categories/supprimer.php';
    }
}