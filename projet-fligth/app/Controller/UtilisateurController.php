<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Gestion des utilisateurs (réservée aux administrateurs).
 */
class UtilisateurController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var UtilisateurModel */
    private $utilisateurModel;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
        $this->utilisateurModel = new UtilisateurModel($db);
    }

    public function index(): void
    {
        $csrf = $this->csrfToken();
        $erreur = $this->consommerFlash('utilisateur_error');
        $succes = $this->consommerFlash('utilisateur_success');

        $request = $this->app->request();

        $recherche = $request->query['recherche'] ?? '';

        $recherche = is_string($recherche)
            ? trim($recherche)
            : '';

        $role = $request->query['role'] ?? '';

        if (!is_string($role)) {
            $role = '';
        }

        $role = strtoupper($role);

        if (!in_array($role, ['', 'ADMIN', 'USER'], true)) {
            $role = '';
        }

        $statut = $request->query['statut'] ?? 'tous';

        if (
            !is_string($statut) ||
            !in_array($statut, ['tous', 'actif', 'inactif'], true)
        ) {
            $statut = 'tous';
        }

        $page = max(
            1,
            (int) ($request->query['page'] ?? 1)
        );

        $limite = 10;

        $total = $this->utilisateurModel->compterRecherche(
            $recherche,
            $role,
            $statut
        );

        $nombrePages = max(
            1,
            (int) ceil($total / $limite)
        );

        $page = min($page, $nombrePages);

        $offset = ($page - 1) * $limite;

        $utilisateurs = $this->utilisateurModel->rechercher(
            $recherche,
            $role,
            $statut,
            $limite,
            $offset
        );

        $utilisateurConnecteId = (int) (($this->session->get('utilisateur')['id'] ?? 0));

        require __DIR__ . '/../views/utilisateurs/index.php';
    }

    public function ajouter(): void
    {
        $csrf = $this->csrfToken();
        $erreur = $this->consommerFlash('utilisateur_error');
        $succes = $this->consommerFlash('utilisateur_success');

        $valeurs = [
            'nom' => '',
            'prenom' => '',
            'email' => '',
        ];

        require __DIR__ . '/../views/utilisateurs/ajouter.php';
    }

    public function enregistrer(): void
    {
        $this->verifierCsrf();

        $request = $this->app->request();

        $nom = trim((string) ($request->data['nom'] ?? ''));
        $prenom = trim((string) ($request->data['prenom'] ?? ''));
        $email = strtolower(trim((string) ($request->data['email'] ?? '')));
        $password = (string) ($request->data['mot_de_passe'] ?? '');
        $confirmation = (string) ($request->data['confirmation'] ?? '');

        $valeurs = [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
        ];

        $erreur = $this->valider($nom, $prenom, $email, $password, $confirmation);

        if ($erreur === '' && $this->utilisateurModel->emailExiste($email)) {
            $erreur = 'Cet e-mail est déjà utilisé.';
        }

        if ($erreur === '') {
            $motDePasseHash = password_hash($password, PASSWORD_DEFAULT);

            $this->utilisateurModel->creerAvecRole(
                $nom,
                $prenom,
                $email,
                $motDePasseHash,
                'ADMIN'
            );

            $this->session->set(
                'utilisateur_success',
                'Le compte administrateur a été créé avec succès.'
            );

            $this->app->redirect($this->baseUrl() . 'utilisateurs/ajouter');
            return;
        }

        $csrf = $this->csrfToken();
        $succes = '';

        require __DIR__ . '/../views/utilisateurs/ajouter.php';
    }

    /**
     * Désactiver un utilisateur (soft delete). Ne supprime pas la ligne en base.
     */
    public function desactiver(int $id): void
    {
        $this->verifierCsrf();

        $utilisateurConnecteId = (int) (($this->session->get('utilisateur')['id'] ?? 0));

        if ($id === $utilisateurConnecteId) {
            $this->session->set('utilisateur_error', 'Vous ne pouvez pas désactiver votre propre compte.');
            $this->app->redirect($this->baseUrl() . 'utilisateurs');
            return;
        }

        $ok = $this->utilisateurModel->desactiver($id);

        if ($ok) {
            $this->session->set('utilisateur_success', 'Utilisateur désactivé avec succès.');
        } else {
            $this->session->set('utilisateur_error', 'Utilisateur introuvable ou déjà inactif.');
        }

        $this->app->redirect($this->baseUrl() . 'utilisateurs');
    }

    private function valider(
        string $nom,
        string $prenom,
        string $email,
        string $password,
        string $confirmation
    ): string {
        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Veuillez renseigner des informations valides.';
        }

        if (strlen($password) < 8) {
            return 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($password !== $confirmation) {
            return 'Les mots de passe ne correspondent pas.';
        }

        return '';
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('utilisateur_csrf');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('utilisateur_csrf', $token);
            $this->session->commit();
        }

        return $token;
    }

    private function verifierCsrf(): void
    {
        $request = $this->app->request();
        $jeton = (string) ($request->data['csrf'] ?? '');
        $tokenSession = $this->session->get('utilisateur_csrf');

        if (
            !is_string($tokenSession) ||
            $tokenSession === '' ||
            !hash_equals($tokenSession, $jeton)
        ) {
            $this->app->halt(403, 'Formulaire invalide.');
        }
    }

    private function consommerFlash(string $key): string
    {
        $value = $this->session->get($key);
        $this->session->delete($key);

        return is_string($value) ? $value : '';
    }

    private function baseUrl(): string
    {
        return (string) $this->app->get('flight.base_url');
    }
}
