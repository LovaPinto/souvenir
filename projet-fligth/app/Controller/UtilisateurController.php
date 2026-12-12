<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use App\Model\AuditLogModel;
use App\Model\EmailVerificationModel;
use App\Utils\DevelopmentEmailOutbox;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
/**
 * Gestion des utilisateurs (rÃƒÂ©servÃƒÂ©e aux administrateurs).
 */
class UtilisateurController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var UtilisateurModel */
    private $utilisateurModel;

    /** @var EmailVerificationModel */
    private $emailVerificationModel;

    /** @var AuditLogModel */
    private $auditLog;

    /** @var SimplePdo */
    private $db;

    /** @var DevelopmentEmailOutbox */
    private $emailOutbox;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        DevelopmentEmailOutbox $emailOutbox
    )
    {
        $this->app = $app;
        $this->session = $session;
        $this->db = $db;
        $this->utilisateurModel = new UtilisateurModel($db);
        $this->auditLog = new AuditLogModel($db);
        $this->emailVerificationModel = new EmailVerificationModel($db);
        $this->emailOutbox = $emailOutbox;
    }

    public function index(): void
    {
        $csrf = $this->csrfToken();
        $erreur = $this->consommerFlash('utilisateur_error');
        $succes = $this->consommerFlash('utilisateur_success');
        $roles = $this->utilisateurModel->getRoles();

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

        if ($role !== '' && !in_array($role, $roles, true)) {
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
            $erreur = 'Cet e-mail est dÃƒÂ©jÃƒÂ  utilisÃƒÂ©.';
        }

        if ($erreur === '') {
            $this->emailOutbox->assertAvailable();
            $motDePasseHash = password_hash($password, PASSWORD_DEFAULT);

            $userId = $this->utilisateurModel->creerAvecRole(
                $nom,
                $prenom,
                $email,
                $motDePasseHash,
                'ADMIN'
            );

            $this->envoyerLienVerification($userId, $email);
            $this->session->set(
                'utilisateur_success',
                'Le compte administrateur a été créé. Un lien de vérification a été envoyé à son adresse e-mail.'
            );

            $this->app->redirect($this->baseUrl() . 'utilisateurs/ajouter');
            return;
        }

        $csrf = $this->csrfToken();
        $succes = '';

        require __DIR__ . '/../views/utilisateurs/ajouter.php';
    }

    /**
     * DÃƒÂ©sactiver un utilisateur (soft delete). Ne supprime pas la ligne en base.
     */
    public function modifier(int|string $id): void
    {
        $id = (int) $id;

        $utilisateur = $this->utilisateurModel->findById($id);

        if ($utilisateur === null) {
            $this->app->notFound();
            return;
        }

        $csrf = $this->csrfToken();
        $cspNonce = (string) $this->app->get('csp_nonce');
        $erreur = $this->consommerFlash('utilisateur_error');
        $succes = $this->consommerFlash('utilisateur_success');
        $avertissement = $this->consommerFlash('utilisateur_warning');
        $pendingEmail = (string) ($utilisateur['pending_email'] ?? '');
        $roles = $this->utilisateurModel->getRoles();

        $valeurs = [
            'nom' => (string) ($utilisateur['nom'] ?? ''),
            'prenom' => (string) ($utilisateur['prenom'] ?? ''),
            'email' => (string) ($utilisateur['email'] ?? ''),
            'role' => strtoupper((string) ($utilisateur['role'] ?? 'USER')),
            'status' => $this->normaliserStatut((string) ($utilisateur['status'] ?? 'actif')),
        ];

        $utilisateurConnecteId = (int) (($this->session->get('utilisateur')['id'] ?? 0));
        $estMoi = $id === $utilisateurConnecteId;

        require __DIR__ . '/../views/utilisateurs/modifier.php';
    }

    public function mettreAJour(int|string $id): void
    {
        $id = (int) $id;

        $this->verifierCsrf();

        $existant = $this->utilisateurModel->findById($id);
        if ($existant === null) {
            $this->app->notFound();
            return;
        }

        $roles = $this->utilisateurModel->getRoles();
        $request = $this->app->request();
        $nom = trim((string) ($request->data['nom'] ?? ''));
        $prenom = trim((string) ($request->data['prenom'] ?? ''));
        $email = strtolower(trim((string) ($request->data['email'] ?? '')));
        $role = strtoupper((string) ($request->data['role'] ?? 'USER'));
        $status = $this->normaliserStatut((string) ($request->data['status'] ?? 'actif'));
        $password = (string) ($request->data['mot_de_passe'] ?? '');
        $confirmation = (string) ($request->data['confirmation'] ?? '');

        $utilisateurConnecteId = (int) (($this->session->get('utilisateur')['id'] ?? 0));
        $estMoi = $id === $utilisateurConnecteId;

        $valeurs = [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'role' => $role,
            'status' => $status,
        ];

        $roleExistant = strtoupper((string) ($existant['role'] ?? 'USER'));
        $erreur = $estMoi && $role !== $roleExistant
            ? 'Vous ne pouvez pas modifier votre propre rôle.'
            : $this->validerModification(
                $nom,
                $prenom,
                $email,
                $role,
                $roles,
                $status,
                $password,
                $confirmation,
                $estMoi
            );

        if ($erreur === '' && $this->utilisateurModel->emailExistePourAutre($email, $id)) {
            $erreur = 'Cet e-mail est dÃ©jÃ  utilisÃ© par un autre utilisateur.';
        }

        if ($erreur === '') {
            $emailExistant = (string) ($existant['email'] ?? '');
            $changementEmail = $email !== $emailExistant;
            $changementRole = $role !== $roleExistant;
            if ($changementEmail) {
                $this->emailOutbox->assertAvailable();
            }

            $hash = ($password !== '') ? password_hash($password, PASSWORD_DEFAULT) : null;
            $this->db->beginTransaction();
            try {
                $modifie = $this->utilisateurModel->mettreAJour(
                    $id,
                    $nom,
                    $prenom,
                    $role,
                    $status,
                    $hash
                );

                if ($changementEmail) {
                    $this->utilisateurModel->setPendingEmail($id, $email);
                }

                if ($changementRole && $modifie) {
                    $this->auditLog->recordRoleChange(
                        $utilisateurConnecteId,
                        $id,
                        $roleExistant,
                        $role
                    );
                }

                $this->db->commit();
            } catch (\Throwable $error) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }

                throw $error;
            }

            if ($changementEmail) {
                $this->envoyerLienVerification($id, $email);
                $modifie = true;
            }

            if ($changementEmail) {
                $message = 'Utilisateur modifié. Un lien de confirmation a été envoyé à la nouvelle adresse ; l’ancienne adresse reste active jusqu’à confirmation.';
            } else {
                $message = $modifie
                    ? 'Utilisateur modifié avec succès. Vérifiez les informations avant de continuer.'
                    : 'Aucune modification détectée, mais les informations ont été vérifiées.';
            }

            if ($estMoi) {
                $sessionUser = $this->session->get('utilisateur');
                if (is_array($sessionUser)) {
                    $sessionUser['nom'] = $nom;
                    $sessionUser['prenom'] = $prenom;
                    $sessionUser['email'] = $emailExistant;
                    $sessionUser['role'] = $role;
                    $sessionUser['status'] = $status;
                    $this->session->set('utilisateur', $sessionUser);
                    $this->session->commit();
                }
            }

            $typeMessage = $modifie ? 'utilisateur_success' : 'utilisateur_warning';
            $this->session->set($typeMessage, $message);
            $this->app->redirect($this->baseUrl() . 'utilisateurs/' . $id . '/modifier');
            return;
        }

        $csrf = $this->csrfToken();
        $cspNonce = (string) $this->app->get('csp_nonce');
        $succes = '';
        $avertissement = '';
        $pendingEmail = (string) ($existant['pending_email'] ?? '');
        require __DIR__ . '/../views/utilisateurs/modifier.php';
    }

    public function desactiver(int|string $id): void
    {
        $id = (int) $id;

        $this->verifierCsrf();

        $utilisateurConnecteId = (int) (($this->session->get('utilisateur')['id'] ?? 0));

        if ($id === $utilisateurConnecteId) {
            $this->session->set('utilisateur_error', 'Vous ne pouvez pas dÃ©sactiver votre propre compte.');
            $this->app->redirect($this->baseUrl() . 'utilisateurs');
            return;
        }

        $this->db->beginTransaction();
        try {
            $ok = $this->utilisateurModel->desactiver($id);
            if ($ok) {
                $this->auditLog->recordSoftDeletion(
                    $utilisateurConnecteId,
                    'user',
                    $id,
                    $id
                );
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }

        if ($ok) {
            $this->session->set('utilisateur_success', 'Utilisateur dÃ©sactivÃ© avec succÃ¨s.');
        } else {
            $this->session->set('utilisateur_error', 'Utilisateur introuvable ou dÃ©jÃ  inactif.');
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
            return 'Le mot de passe doit contenir au moins 8 caractÃ¨res.';
        }

        if ($password !== $confirmation) {
            return 'Les mots de passe ne correspondent pas.';
        }

        return '';
    }

    /**
     * @param array<int, string> $roles
     */
    private function validerModification(
        string $nom,
        string $prenom,
        string $email,
        string $role,
        array $roles,
        string $status,
        string $password,
        string $confirmation,
        bool $estMoi
    ): string {
        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Veuillez renseigner des informations valides.';
        }

        if (!in_array($role, $roles, true)) {
            return 'Rôle invalide.';
        }

        if (!in_array($status, ['actif', 'inactif'], true)) {
            return 'Statut invalide.';
        }

        if ($estMoi && $status !== 'actif') {
            return 'Vous ne pouvez pas dÃ©sactiver votre propre compte.';
        }

        if ($password !== '' || $confirmation !== '') {
            if (strlen($password) < 8) {
                return 'Le mot de passe doit contenir au moins 8 caractÃ¨res.';
            }
            if ($password !== $confirmation) {
                return 'Les mots de passe ne correspondent pas.';
            }
        }

        return '';
    }

    private function normaliserStatut(string $status): string
    {
        $status = strtolower(trim($status));
        if (in_array($status, ['actif', 'active'], true)) {
            return 'actif';
        }
        if (in_array($status, ['inactif', 'inactive'], true)) {
            return 'inactif';
        }
        return $status;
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

    private function envoyerLienVerification(int $userId, string $email): void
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
    }
}






