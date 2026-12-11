<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Categorie;
use App\Model\AuditLogModel;
use flight\Engine;
use flight\Session;
use PDO;
use PDOException;

class CategorieController
{
    private PDO $db;
    private Categorie $model;
    private AuditLogModel $auditLog;
    private PDO $db;
    private Session $session;
    private Engine $app;

    // ==========================================
    // CONSTRUCTEUR
    // ==========================================

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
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

        // Recuperer le chemin reel de la base
        $chemin = realpath(
            __DIR__ . '/../database/database.sqlite'
        );

        if ($chemin === false) {
            http_response_code(500);
            exit('Base de données introuvable.');
        }

        // Connexion SQLite3
        $this->db = new PDO('sqlite:' . $chemin);

        $this->db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $this->db->exec('PRAGMA foreign_keys = ON');

        $this->db = $db;
        $this->model = new Categorie($db);
        $this->auditLog = new AuditLogModel($db);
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
    private function trouverCategorie(int|string $id): array
    {
        $categorie = $this->model->getById((int) $id);

        if ($categorie === null) {

            $this->app->notFound();

            exit;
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
    // DIAGNOSTIC TEMPORAIRE SQLITE3
    // ==========================================

    private function diagnostic(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');

        echo "====================================\n";
        echo "DIAGNOSTIC MY MEMORIES\n";
        echo "====================================\n\n";

        echo "1. CONTROLEUR UTILISE\n";

        echo __FILE__ . "\n\n";


        echo "2. MODELE UTILISE\n";

        echo (new \ReflectionClass($this->model))
            ->getFileName() . "\n\n";


        echo "3. FICHIER SQLITE UTILISE\n";

        print_r(
            $this->db->query('PRAGMA database_list')
                ->fetchAll(PDO::FETCH_ASSOC)
        );


        echo "\n4. UTILISATEUR ACTUEL\n";

        echo $this->utilisateurId . "\n";


        echo "\n5. UTILISATEURS DANS LA BASE\n";

        print_r(
            $this->db->query(
                'SELECT id, nom FROM utilisateur'
            )->fetchAll(PDO::FETCH_ASSOC)
        );


        echo "\n6. TOUTES LES CATEGORIES DANS LA BASE\n";

        $categoriesBase = $this->db->query(
            'SELECT * FROM categorie'
        )->fetchAll(PDO::FETCH_ASSOC);

        print_r($categoriesBase);

        echo "Nombre total de catégories : ";
        echo count($categoriesBase) . "\n";


        echo "\n7. CATEGORIES DE L'UTILISATEUR 1\n";

        $stmt = $this->db->prepare(
            'SELECT * FROM categorie
             WHERE utilisateur_id = :id'
        );

        $stmt->bindValue(
            ':id',
            $this->utilisateurId,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $categoriesUtilisateur = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        print_r($categoriesUtilisateur);

        echo "Nombre de catégories utilisateur : ";
        echo count($categoriesUtilisateur) . "\n";


        echo "\n8. SOUVENIRS DANS LA BASE\n";

        print_r(
            $this->db->query(
                'SELECT id, titre, categorie_id, utilisateur_id
                 FROM souvenir'
            )->fetchAll(PDO::FETCH_ASSOC)
        );


        echo "\n9. RESULTAT DE LA METHODE getAll()\n";

        $categoriesModele = $this->model->getAll(
            $this->utilisateurId,
            ''
        );

        print_r($categoriesModele);

        echo "Nombre de catégories retournées par le modèle : ";

        echo count($categoriesModele) . "\n";


        echo "\n10. VERIFICATION DES CLES ETRANGERES\n";

        print_r(
            $this->db->query('PRAGMA foreign_key_check')
                ->fetchAll(PDO::FETCH_ASSOC)
        );

        echo "\n====================================\n";
        echo "FIN DU DIAGNOSTIC\n";
        echo "====================================\n";

        exit;
    }

    // ==========================================
    // AFFICHER ET RECHERCHER LES CATEGORIES
    // ==========================================

    public function index(): void
    {
        $request = $this->app->request();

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

                $this->model->ajouter($nom);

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

    public function modifier(int|string $id): void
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

    public function mettreAJour(int|string $id): void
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

    public function supprimer(int|string $id): void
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

    public function confirmerSuppression(int|string $id): void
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