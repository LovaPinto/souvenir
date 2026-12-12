<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\LoginTentativeModel;
use App\Model\AuditLogModel;
use App\Model\EmailVerificationModel;
use App\Model\PasswordResetModel;
use App\Model\UtilisateurModel;
<<<<<<< HEAD
use App\Utils\DevelopmentEmailOutbox;
=======
use App\Utils\CsrfToken;
>>>>>>> origin/Tsiky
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

<<<<<<< HEAD
    /** @var PasswordResetModel */
    private $passwordResetModel;

    /** @var EmailVerificationModel */
    private $emailVerificationModel;

    /** @var AuditLogModel */
    private $auditLog;

    /** @var DevelopmentEmailOutbox */
    private $emailOutbox;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        DevelopmentEmailOutbox $emailOutbox
    ) {
=======
    /** @var CsrfToken */
    private $csrfToken;

    public function __construct(Engine $app, SimplePdo $db, Session $session, CsrfToken $csrfToken)
    {
>>>>>>> origin/Tsiky
        $this->app = $app;
        $this->session = $session;
        $this->utilisateurModel = new UtilisateurModel($db);
        $this->tentativeModel = new LoginTentativeModel($db);
<<<<<<< HEAD
        $this->passwordResetModel = new PasswordResetModel($db);
        $this->emailVerificationModel = new EmailVerificationModel($db);
        $this->auditLog = new AuditLogModel($db);
        $this->emailOutbox = $emailOutbox;
=======
        $this->csrfToken = $csrfToken;
>>>>>>> origin/Tsiky
    }

    // =================================
    // AFFICHER LA PAGE DE CONNEXION
    // =================================

    public function showLogin(): void
    {
        $verificationMessage = $this->session->get('email_verification_message');
        $verificationUrl = $this->session->get('email_verification_url');
        $success = $this->session->get('password_reset_success');
        if (is_string($verificationMessage) && $verificationMessage !== '') {
            $success = $verificationMessage;
        }

        $this->app->render('login', [
            'title' => 'Connexion',
            'error' => $this->session->get('login_error'),
<<<<<<< HEAD
            'success' => $success,
            'verification_needed' => $this->session->get('email_verification_needed') === true,
            'verification_csrf' => $this->emailVerificationCsrfToken(),
            'verification_url' => is_string($verificationUrl) ? $verificationUrl : '',
        ]);

        $this->session->delete('login_error');
        $this->session->delete('password_reset_success');
        $this->session->delete('email_verification_message');
        $this->session->delete('email_verification_needed');
        $this->session->delete('email_verification_url');
    }

    public function showPasswordResetRequest(): void
    {
        $this->emailOutbox->assertAvailable();

        $csrf = $this->csrfToken();
        $message = $this->session->get('password_reset_message');
        $this->session->delete('password_reset_message');

        $this->app->render('password_reset_request', [
            'title' => 'Mot de passe oublié',
            'csrf' => $csrf,
            'message' => is_string($message) ? $message : '',
        ]);
    }

    public function requestPasswordReset(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $this->emailOutbox->assertAvailable();

        $request = $this->app->request();
        $emailInput = $request->data['email'] ?? '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $ipInput = $request->ip ?? '';
        $ip = is_string($ipInput) ? trim($ipInput) : '';
        if ($ip === '') {
            $ip = 'unknown';
        }

        if (
            $this->passwordResetModel->registerRequest($ip) &&
            filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $userId = $this->passwordResetModel->findActiveUserIdByEmail($email);

            if ($userId !== null) {
                $token = bin2hex(random_bytes(32));
                $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800);
                $this->passwordResetModel->createToken(
                    $userId,
                    hash('sha256', $token),
                    $expiresAt
                );

                $resetUrl = $this->baseUrl()
                    . 'mot-de-passe-reinitialiser?token='
                    . rawurlencode($token);
                $this->emailOutbox->deliverPasswordReset($email, $resetUrl, $expiresAt);
            }
        }

        $this->session->set(
            'password_reset_message',
            'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.'
        );
        $this->app->redirect($this->baseUrl() . 'mot-de-passe-oublie');
    }

    public function showPasswordResetForm(): void
    {
        $this->emailOutbox->assertAvailable();

        $request = $this->app->request();
        $token = $request->query['token'] ?? '';
        $token = is_string($token) ? $token : '';
        $userId = $this->findValidResetTokenUser($token);

        $this->renderPasswordResetForm(
            $token,
            $userId !== null,
            $userId === null ? 'Ce lien est invalide ou expiré. Demandez-en un nouveau.' : ''
        );
    }

    public function resetPassword(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $this->emailOutbox->assertAvailable();

        $request = $this->app->request();
        $token = $request->data['token'] ?? '';
        $token = is_string($token) ? $token : '';
        $userId = $this->findValidResetTokenUser($token);

        if ($userId === null) {
            $this->renderPasswordResetForm(
                $token,
                false,
                'Ce lien est invalide ou expiré. Demandez-en un nouveau.'
            );
            return;
        }

        $passwordInput = $request->data['mot_de_passe'] ?? '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $confirmationInput = $request->data['confirmation'] ?? '';
        $confirmation = is_string($confirmationInput) ? $confirmationInput : '';

        if (strlen($password) < 8) {
            $this->renderPasswordResetForm(
                $token,
                true,
                'Le mot de passe doit contenir au moins 8 caractères.'
            );
            return;
        }

        if ($password !== $confirmation) {
            $this->renderPasswordResetForm(
                $token,
                true,
                'Les mots de passe ne correspondent pas.'
            );
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            throw new \RuntimeException('Impossible de sécuriser le nouveau mot de passe.');
        }

        $reset = $this->passwordResetModel->resetPassword(
            hash('sha256', $token),
            $passwordHash,
            gmdate('Y-m-d H:i:s')
        );

        if (!$reset) {
            $this->renderPasswordResetForm(
                $token,
                false,
                'Ce lien est invalide ou expiré. Demandez-en un nouveau.'
            );
            return;
        }

        $this->session->set(
            'password_reset_success',
            'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.'
        );
        $this->app->redirect($this->baseUrl() . 'login');
=======
            'success' => $this->session->get('login_success'),
            'csrf_token' => $this->csrfToken->generate(),
        ]);

        $this->session->delete('login_error');
        $this->session->delete('login_success');
>>>>>>> origin/Tsiky
    }

    // =================================
    // AFFICHER LA PAGE D'INSCRIPTION
    // =================================

    public function showRegister(): void
    {
        $this->app->render('register', [
            'title' => 'Inscription',
            'error' => $this->session->get('register_error'),
<<<<<<< HEAD
            'csrf' => $this->emailVerificationCsrfToken(),
=======
            'csrf_token' => $this->csrfToken->generate(),
>>>>>>> origin/Tsiky
        ]);

        $this->session->delete('register_error');
    }

    // =================================
    // INSCRIPTION
    // =================================

    public function register(): void
    {
        if (!$this->verifyEmailVerificationCsrf()) {
            return;
        }

        $request = $this->app->request();

        if (!$this->csrfToken->isValid($request->data['csrf'] ?? null)) {
            $this->session->set('register_error', 'Formulaire invalide. Rechargez la page et réessayez.');
            $this->app->redirect('/inscription');
            return;
        }

        $nom = trim((string) ($request->data['nom'] ?? ''));
        $prenom = trim((string) ($request->data['prenom'] ?? ''));
        $email = strtolower(trim((string) ($request->data['email'] ?? '')));
        $password = (string) ($request->data['mot_de_passe'] ?? '');
        $confirmation = (string) ($request->data['confirmation'] ?? '');

        $registerUrl = '/inscription';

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

        $this->emailOutbox->assertAvailable();

        // Hachage du mot de passe
        $motDePasseHash = password_hash($password, PASSWORD_DEFAULT);

        // Création de l'utilisateur avec le rôle USER par défaut
        $userId = $this->utilisateurModel->creer($nom, $prenom, $email, $motDePasseHash);
        $verificationUrl = $this->envoyerLienVerification($userId, $email);

<<<<<<< HEAD
        $this->session->set('email_verification_url', $verificationUrl);
        $this->session->set(
            'email_verification_message',
            'Votre compte est créé. Vérifiez votre adresse e-mail avant de vous connecter.'
        );
        $this->app->redirect($this->baseUrl() . 'login');
=======
        $this->session->set('login_success', 'Votre compte a été créé. Vous pouvez vous connecter.');
        $this->app->redirect('/login');
>>>>>>> origin/Tsiky
    }

    // =================================
    // CONNEXION
    // =================================

    public function login(): void
    {
        $request = $this->app->request();

        if (!$this->csrfToken->isValid($request->data['csrf'] ?? null)) {
            $this->session->set('login_error', 'Formulaire invalide. Rechargez la page et réessayez.');
            $this->app->redirect('/login');
            return;
        }

        $email = strtolower(trim((string) ($request->data['email'] ?? '')));
        $password = (string) ($request->data['mot_de_passe'] ?? '');

        $loginUrl = '/login';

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
            $subjectUserId = is_array($utilisateur)
                ? (int) $utilisateur['id']
                : null;
            $this->auditLog->recordFailedLogin($subjectUserId);

            $this->session->set('login_error', 'Identifiants incorrects.');
            $this->app->redirect($loginUrl);
            return;
        }

        if ($utilisateur['email_verified_at'] === null) {
            $this->auditLog->recordFailedLogin((int) $utilisateur['id']);
            $this->session->delete('email_verification_url');

            if ($this->emailVerificationModel->registerRequest($ip)) {
                $verificationUrl = $this->envoyerLienVerification(
                    (int) $utilisateur['id'],
                    (string) $utilisateur['email']
                );
                $this->session->set('email_verification_url', $verificationUrl);
            } else {
                $this->session->set(
                    'login_error',
                    'Trop de demandes de vérification. Réessayez dans 15 minutes.'
                );
            }

            $this->session->set('email_verification_needed', true);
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
<<<<<<< HEAD
            'role_id' => $utilisateur['role_id'] ?? null,
            'role' => $utilisateur['role'] ?? 'USER',
        ]);

        // Redirection selon le rôle : les admins vont au tableau de bord,
        // les utilisateurs standards vers les souvenirs.
        $role = strtoupper((string) ($utilisateur['role'] ?? 'USER'));
        $destination = $role === 'ADMIN' ? 'dashboard' : 'souvenirs';

        $this->app->redirect($this->baseUrl() . $destination);
    }

    public function verifyEmail(): void
    {
        $request = $this->app->request();
        $token = $request->query['token'] ?? '';
        $token = is_string($token) ? $token : '';

        if (preg_match('/\A[a-f0-9]{64}\z/D', $token) !== 1) {
            $verifiedUser = null;
        } else {
            $verifiedUser = $this->emailVerificationModel->verifyToken(
                hash('sha256', $token),
                gmdate('Y-m-d H:i:s')
            );
        }

        if ($verifiedUser === null) {
            $this->session->set(
                'email_verification_message',
                'Ce lien de vérification est invalide, expiré ou déjà utilisé.'
            );
        } else {
            $this->session->set(
                'email_verification_message',
                'Votre adresse e-mail a été vérifiée. Vous pouvez maintenant vous connecter.'
            );

            $sessionUser = $this->session->get('utilisateur');
            if (
                is_array($sessionUser) &&
                (int) ($sessionUser['id'] ?? 0) === $verifiedUser['id']
            ) {
                $sessionUser['email'] = $verifiedUser['email'];
                $this->session->set('utilisateur', $sessionUser);
            }
        }

        $this->app->redirect($this->baseUrl() . 'login');
    }

    public function resendEmailVerification(): void
    {
        if (!$this->verifyEmailVerificationCsrf()) {
            return;
        }

        $this->emailOutbox->assertAvailable();

        $request = $this->app->request();
        $emailInput = $request->data['email'] ?? '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $ipInput = $request->ip ?? '';
        $ip = is_string($ipInput) ? trim($ipInput) : '';
        if ($ip === '') {
            $ip = 'unknown';
        }

        if (
            $this->emailVerificationModel->registerRequest($ip) &&
            filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $userId = $this->emailVerificationModel->findUserIdForEmail($email);
            if ($userId !== null) {
                $this->envoyerLienVerification($userId, $email);
            }
        }

        $this->session->set(
            'email_verification_message',
            'Si cette adresse attend une vérification, un nouveau lien a été envoyé.'
        );
        $this->app->redirect($this->baseUrl() . 'login');
=======
            'role' => $utilisateur['role'],
        ]);

        $destination = $utilisateur['role'] === UtilisateurModel::ROLE_GESTIONNAIRE
            ? '/gestionnaire'
            : '/dashboard';
        $this->app->redirect($destination);
>>>>>>> origin/Tsiky
    }

    // =================================
    // DECONNEXION
    // =================================

    public function logout(): void
    {
        $request = $this->app->request();

        if (!$this->csrfToken->isValid($request->data['csrf'] ?? null)) {
            $this->app->halt(403, 'Formulaire invalide.');
            return;
        }

        $this->session->clear();
        $this->session->regenerate(true);

        $this->app->redirect('/');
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
<<<<<<< HEAD

    private function baseUrl(): string
    {
        return (string) $this->app->get('flight.base_url');
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('password_reset_csrf');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('password_reset_csrf', $token);
            $this->session->commit();
        }

        return $token;
    }

    private function emailVerificationCsrfToken(): string
    {
        $token = $this->session->get('email_verification_csrf');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('email_verification_csrf', $token);
            $this->session->commit();
        }

        return $token;
    }

    private function verifyEmailVerificationCsrf(): bool
    {
        $request = $this->app->request();
        $submittedToken = $request->data['csrf'] ?? '';
        $sessionToken = $this->session->get('email_verification_csrf');

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            $this->app->halt(403, 'Formulaire invalide.');
            return false;
        }

        return true;
    }

    private function envoyerLienVerification(int $userId, string $email): string
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800);
        $this->emailVerificationModel->createToken(
            $userId,
            $email,
            hash('sha256', $token),
            $expiresAt
        );

        $verificationUrl = $this->baseUrl()
            . 'email-verifier?token='
            . rawurlencode($token);
        $this->emailOutbox->deliverEmailVerification($email, $verificationUrl, $expiresAt);

        return $verificationUrl;
    }

    private function verifyCsrf(): bool
    {
        $request = $this->app->request();
        $submittedToken = $request->data['csrf'] ?? '';
        $sessionToken = $this->session->get('password_reset_csrf');

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            $this->app->halt(403, 'Formulaire invalide.');
            return false;
        }

        return true;
    }

    private function findValidResetTokenUser(string $token): ?int
    {
        if (preg_match('/\A[a-f0-9]{64}\z/D', $token) !== 1) {
            return null;
        }

        return $this->passwordResetModel->findValidTokenUserId(
            hash('sha256', $token),
            gmdate('Y-m-d H:i:s')
        );
    }

    private function renderPasswordResetForm(
        string $token,
        bool $tokenIsValid,
        string $error
    ): void {
        $csrf = $this->csrfToken();
        $this->app->render('password_reset_form', [
            'title' => 'Réinitialiser le mot de passe',
            'csrf' => $csrf,
            'token' => $token,
            'token_valid' => $tokenIsValid,
            'error' => $error,
        ]);
    }
=======
>>>>>>> origin/Tsiky
}
