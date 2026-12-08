<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Categorie;
use flight\Session;
use PDO;
use PDOException;

class CategorieController
{
    private Categorie $model;
    private Session $session;

    // Utilisateur fictif pour les tests
    private int $utilisateurId = 1;

    // ==========================================
    // CONSTRUCTEUR
    // ==========================================

    public function __construct(Session $session)
    {
        $this->session = $session;

        // Autoriser uniquement les tests locaux
        if (
            PHP_SAPI !== 'cli-server' ||
            !in_array(
                $_SERVER['REMOTE_ADDR'] ?? '',
                ['127.0.0.1', '::1'],
                true
            )
        ) {
            http_response_code(403);
            exit('Accès interdit.');
        }

        // Connexion à SQLite3
        $db = new PDO(
        'sqlite:' . __DIR__ . '/../database/database.sqlite');

        $db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $db->exec('PRAGMA foreign_keys = ON');

        $this->model = new Categorie($db);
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

    private function trouverCategorie(int $id): array
    {
        $categorie = $this->model->getById(
            $id,
            $this->utilisateurId
        );

        if ($categorie === null) {

            http_response_code(404);

            exit('Catégorie introuvable.');
        }

        return $categorie;
    }

    // ==========================================
    // RECUPERER LE NOM DU FORMULAIRE
    // ==========================================

    private function lireNom(): string
    {
        $nom = $_POST['nom'] ?? '';

        return is_string($nom) ? trim($nom) : '';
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
        $recherche = $_GET['recherche'] ?? '';

        if (!is_string($recherche)) {

            $recherche = '';
        }

        $categories = $this->model->getAll(
            $this->utilisateurId,
            $recherche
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

                $this->model->ajouter(
                    $nom,
                    $this->utilisateurId
                );

                $this->redirection('ajout');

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
    // AFFICHER LE FORMULAIRE DE MODIFICATION
    // ==========================================

    public function modifier($id): void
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

    public function mettreAJour($id): void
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
                    $nom,
                    $this->utilisateurId
                );

                if ($resultat || $nom === $categorie['nom']) {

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
    // AFFICHER LA CONFIRMATION DE SUPPRESSION
    // ==========================================

    public function supprimer($id): void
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

    public function confirmerSuppression($id): void
    {
        $this->verifierCsrf();

        $categorie = $this->trouverCategorie(
            (int) $id
        );

        $csrf = $this->csrfToken();

        $erreur = '';

        try {

            $resultat = $this->model->supprimer(
                (int) $id,
                $this->utilisateurId
            );

            if ($resultat) {

                $this->redirection('suppression');
            }

            $erreur = 'Cette catégorie contient encore des souvenirs ou ne peut plus être supprimée.';

        } catch (PDOException $e) {

            $erreur = 'Impossible de supprimer cette catégorie.';
        }

        require __DIR__ . '/../views/categories/supprimer.php';
    }
}