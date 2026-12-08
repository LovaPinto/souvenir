<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Souvenir;
use App\Model\Categorie;
use flight\Session;
use PDO;
use PDOException;

class SouvenirController
{
    private Souvenir $model;
    private Categorie $categorieModel;
    private Session $session;

    // Utilisateur fictif pour les tests locaux
    private int $utilisateurId = 1;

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

        $db = new PDO(
        'sqlite:' . __DIR__ . '/../database/database.sqlite'
        );

        $db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $db->exec('PRAGMA foreign_keys = ON');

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
    // LISTE DES SOUVENIRS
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

        $limite = 5;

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

        $souvenirs = $this->model->getAll(
            $this->utilisateurId,
            $recherche,
            $categorieId,
            $tri,
            $limite,
            $offset
        );

        $categories = $this->categorieModel->getAll(
            $this->utilisateurId
        );

        require __DIR__ . '/../views/souvenirs/index.php';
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

        $categories = $this->categorieModel->getAll(
            $this->utilisateurId
        );

        require __DIR__ . '/../views/souvenirs/ajouter.php';
    }

    // ==========================================
    // LECTURE DES CHAMPS
    // ==========================================

    private function lireChamp(string $champ): string
    {
        $valeur = $_POST[$champ] ?? '';

        return is_string($valeur)
            ? trim($valeur)
            : '';
    }

    // ==========================================
    // ENREGISTRER UN SOUVENIR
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

        $categories = $this->categorieModel->getAll(
            $this->utilisateurId
        );

        $erreur = '';

        // VALIDATION DES INFORMATIONS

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

        } elseif ($categorieId <= 0) {

            $erreur = 'Veuillez sélectionner une catégorie.';

        } elseif (
            $this->categorieModel->getById(
                $categorieId,
                $this->utilisateurId
            ) === null
        ) {

            $erreur = 'Cette catégorie est invalide.';

        }

        // ENREGISTREMENT DANS SQLITE3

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

private function trouverSouvenir($id): array
{
    if (!ctype_digit((string) $id) || (int) $id <= 0) {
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

public function mettreAJour($id): void
{
    $this->verifierCsrf();

    $this->trouverSouvenir($id);

    $titre = $this->lireChamp('titre');
    $description = $this->lireChamp('description');
    $lieu = $this->lireChamp('lieu');
    $dateSouvenir = $this->lireChamp('date_souvenir');
    $categorieId = (int) $this->lireChamp('categorie_id');

    $csrf = $this->csrfToken();

    $categories = $this->categorieModel->getAll(
        $this->utilisateurId
    );

    $erreur = '';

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
            $categorieId,
            $this->utilisateurId
        ) === null
    ) {

        $erreur = 'Veuillez sélectionner une catégorie valide.';
    }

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




}