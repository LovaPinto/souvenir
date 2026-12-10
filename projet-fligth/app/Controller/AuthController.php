<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\LoginTentativeModel;
use App\Model\UtilisateurModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var UtilisateurModel */
    private $utilisateurModel;

    /** @var LoginTentativeModel */
    private $tentativeModel;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
        $this->utilisateurModel = new UtilisateurModel($db);
        $this->tentativeModel = new LoginTentativeModel($db);
    }

    // =================================
    // AFFICHER LA PAGE DE CONNEXION
    // =================================

    public function showLogin(): void
    {
        $this->app->render('login', [
            'title' => 'Connexion',
            'error' => $this->session->get('login_error'),
        ]);

        $this->session->delete('login_error');
    }

    // =================================
    // AFFICHER LA PAGE D'INSCRIPTION
    // =================================

    public function showRegister(): void
    {
        $this->app->render('register', [
            'title' => 'Inscription',
            'error' => $this->session->get('register_error'),
        ]);

        $this->session->delete('register_error');
    }

    // =================================
    // INSCRIPTION
    // =================================

    public function register(): void
    {
        $request = $this->app->request();

        $nom = trim((string) ($request->data['nom'] ?? ''));
        $prenom = trim((string) ($request->data['prenom'] ?? ''));
        $email = strtolower(trim((string) ($request->data['email'] ?? '')));
        $password = (string) ($request->data['mot_de_passe'] ?? '');
        $confirmation = (string) ($request->data['confirmation'] ?? '');

        $registerUrl = $this->baseUrl() . 'inscription';

        // Validation des données
        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set('register_error', 'Veuillez renseigner des informations valides.');
            $this->app->redirect($registerUrl);
            return;
        }

        if (strlen($password) < 8) {
            $this->session->set('register_error', 'Le mot de passe doit contenir au moins 8 caractères.');
            $this->app->redirect($registerUrl);
            return;
        }

        if ($password !== $confirmation) {
            $this->session->set('register_error', 'Les mots de passe ne correspondent pas.');
            $this->app->redirect($registerUrl);
            return;
        }

        // Vérifier que l'email n'est pas déjà utilisé
        if ($this->utilisateurModel->emailExiste($email)) {
            $this->session->set('register_error', 'Cet e-mail est déjà utilisé.');
            $this->app->redirect($registerUrl);
            return;
        }

        // Hachage du mot de passe
        $motDePasseHash = password_hash($password, PASSWORD_DEFAULT);

        // Création de l'utilisateur avec le rôle USER par défaut
        $this->utilisateurModel->creer($nom, $prenom, $email, $motDePasseHash);

        $this->app->redirect($this->baseUrl() . 'login');
    }

    // =================================
    // CONNEXION
    // =================================

    public function login(): void
    {
        $request = $this->app->request();

        $email = strtolower(trim((string) ($request->data['email'] ?? '')));
        $password = (string) ($request->data['mot_de_passe'] ?? '');

        $loginUrl = $this->baseUrl() . 'login';

        // Validation des données
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $password === ''
        ) {
            $this->session->set('login_error', 'Identifiants incorrects.');
            $this->app->redirect($loginUrl);
            return;
        }

        $ip = $request->ip;

        // Vérifier le nombre de tentatives
        if ($this->tentativeModel->tropDeTentatives($email, $ip)) {
            $this->session->set('login_error', 'Trop de tentatives. Réessayez dans 15 minutes.');
            $this->app->redirect($loginUrl);
            return;
        }

        // Rechercher l'utilisateur
        $utilisateur = $this->utilisateurModel->findByEmail($email);

        // Vérifier le mot de passe
        if (
            !$utilisateur ||
            !password_verify($password, (string) $utilisateur['mot_de_passe'])
        ) {
            // Enregistrer la tentative échouée
            $this->tentativeModel->enregistrerTentative($email, $ip);

            $this->session->set('login_error', 'Identifiants incorrects.');
            $this->app->redirect($loginUrl);
            return;
        }

        // Supprimer les tentatives après une connexion réussie
        $this->tentativeModel->supprimerTentatives($email, $ip);

        // Renouveler l'identifiant de session
        $this->session->regenerate(true);

        // Enregistrer l'utilisateur et son rôle dans la session
        $this->session->set('utilisateur', [
            'id' => $utilisateur['id'],
            'nom' => $utilisateur['nom'],
            'prenom' => $utilisateur['prenom'],
            'email' => $utilisateur['email'],
            'role_id' => $utilisateur['role_id'] ?? null,
            'role' => $utilisateur['role'] ?? 'USER',
        ]);

        // Redirection selon le rôle : les admins vont au tableau de bord,
        // les utilisateurs standards vers les souvenirs.
        $role = strtoupper((string) ($utilisateur['role'] ?? 'USER'));
        $destination = $role === 'ADMIN' ? 'dashboard' : 'souvenirs';

        $this->app->redirect($this->baseUrl() . $destination);
    }

    // =================================
    // DECONNEXION
    // =================================

    public function logout(): void
    {
        $this->session->clear();
        $this->session->regenerate(true);

        $this->app->redirect($this->baseUrl() . 'login');
    }

    // =================================
    // UTILISATEUR CONNECTÉ
    // =================================

    public function me(): void
    {
        $utilisateur = $this->session->get('utilisateur');

        if ($utilisateur === null) {
            $this->app->json([
                'success' => false,
                'message' => 'Utilisateur non connecté.',
            ], 401);

            return;
        }

        $this->app->json([
            'success' => true,
            'utilisateur' => $utilisateur,
        ]);
    }

    private function baseUrl(): string
    {
        return (string) $this->app->get('flight.base_url');
    }
}
