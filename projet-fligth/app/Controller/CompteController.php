<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Historique;
use App\Model\UtilisateurModel;
use DomainException;
use PDOException;

class CompteController extends UtilisateurBaseController
{
    private const PAGE_SIZE = 20;

    private UtilisateurModel $utilisateurModel;
    private Historique $historiqueModel;

    public function __construct(
        \flight\Engine $app,
        \flight\database\SimplePdo $db,
        \flight\Session $session,
        \App\Utils\CsrfToken $csrfToken,
        \App\Utils\FormToken $formToken
    ) {
        parent::__construct($app, $db, $session, $csrfToken, $formToken);
        $this->utilisateurModel = new UtilisateurModel($db);
        $this->historiqueModel = new Historique($db);
    }

    public function profil(): void
    {
        $utilisateur = $this->findUtilisateur();
        $this->render('profil/index', 'Mon profil', 'profil', [
            'profil' => $utilisateur,
            'valeurs' => $utilisateur,
            'erreurs' => [],
            'form_token' => $this->formToken->generate('profil_modifier'),
        ]);
    }

    public function mettreAJourProfil(): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('profil_modifier')) {
            return;
        }

        $request = $this->app->request();
        $values = [
            'nom' => $this->readString($request->data['nom'] ?? ''),
            'prenom' => $this->readString($request->data['prenom'] ?? ''),
            'email' => strtolower($this->readString($request->data['email'] ?? '')),
            'telephone' => $this->readString($request->data['telephone'] ?? ''),
            'adresse' => $this->readString($request->data['adresse'] ?? ''),
            'ville' => $this->readString($request->data['ville'] ?? ''),
        ];
        $errors = $this->validateProfile($values);
        if ($errors !== []) {
            $this->renderProfileForm($values, $errors);
            return;
        }

        try {
            $this->db->beginTransaction();
            $this->utilisateurModel->modifierProfil(
                $this->utilisateurId(),
                $values['nom'],
                $values['prenom'],
                $values['email'],
                $values['telephone'],
                $values['adresse'],
                $values['ville']
            );
            $this->historiqueModel->enregistrer($this->utilisateurId(), 'Profil modifié');
            $this->db->commit();
        } catch (DomainException $exception) {
            $this->rollback();
            $this->renderProfileForm($values, ['general' => $exception->getMessage()]);
            return;
        } catch (PDOException $exception) {
            $this->rollback();
            error_log($exception->getMessage());
            $this->renderProfileForm(
                $values,
                ['general' => 'Le profil n’a pas pu être enregistré. Réessayez.']
            );
            return;
        }

        $utilisateur = $this->utilisateur();
        $utilisateur['nom'] = $values['nom'];
        $utilisateur['prenom'] = $values['prenom'];
        $utilisateur['email'] = $values['email'];
        $this->session->set('utilisateur', $utilisateur);
        $this->success('Votre profil a été mis à jour.');
        $this->app->redirect($this->applicationPath('profil'));
    }

    public function parametres(): void
    {
        $utilisateur = $this->findUtilisateur();
        $this->render('parametres/index', 'Paramètres', 'parametres', [
            'profil' => $utilisateur,
            'erreurs_preferences' => [],
            'erreurs_mot_de_passe' => [],
            'token_preferences' => $this->formToken->generate('preferences_modifier'),
            'token_mot_de_passe' => $this->formToken->generate('mot_de_passe_modifier'),
        ]);
    }

    public function mettreAJourPreferences(): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('preferences_modifier')) {
            return;
        }

        $request = $this->app->request();
        $langue = $this->readString($request->data['langue'] ?? '');
        $notifications = ($request->data['notifications_email'] ?? null) === '1';
        if (!in_array($langue, ['fr', 'en', 'mg'], true)) {
            $this->renderPreferencesForm(
                ['langue' => $langue, 'notifications_email' => $notifications],
                ['langue' => 'Choisissez une langue proposée.'],
                []
            );
            return;
        }

        try {
            $this->db->beginTransaction();
            $this->utilisateurModel->enregistrerPreferences(
                $this->utilisateurId(),
                $notifications,
                $langue
            );
            $this->historiqueModel->enregistrer(
                $this->utilisateurId(),
                'Préférences mises à jour'
            );
            $this->db->commit();
        } catch (DomainException $exception) {
            $this->rollback();
            $this->renderPreferencesForm(
                ['langue' => $langue, 'notifications_email' => $notifications],
                ['general' => $exception->getMessage()],
                []
            );
            return;
        } catch (PDOException $exception) {
            $this->rollback();
            error_log($exception->getMessage());
            $this->renderPreferencesForm(
                ['langue' => $langue, 'notifications_email' => $notifications],
                ['general' => 'Les préférences n’ont pas pu être enregistrées. Réessayez.'],
                []
            );
            return;
        }

        $this->success('Vos préférences ont été enregistrées.');
        $this->app->redirect($this->applicationPath('parametres'));
    }

    public function changerMotDePasse(): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('mot_de_passe_modifier')) {
            return;
        }

        $request = $this->app->request();
        $ancien = is_string($request->data['ancien_mot_de_passe'] ?? null)
            ? $request->data['ancien_mot_de_passe']
            : '';
        $nouveau = is_string($request->data['nouveau_mot_de_passe'] ?? null)
            ? $request->data['nouveau_mot_de_passe']
            : '';
        $confirmation = is_string($request->data['confirmation'] ?? null)
            ? $request->data['confirmation']
            : '';

        try {
            $this->db->beginTransaction();
            $this->utilisateurModel->changerMotDePasse(
                $this->utilisateurId(),
                $ancien,
                $nouveau,
                $confirmation
            );
            $this->historiqueModel->enregistrer(
                $this->utilisateurId(),
                'Mot de passe modifié'
            );
            $this->db->commit();
        } catch (DomainException $exception) {
            $this->rollback();
            $this->renderPreferencesForm(
                [],
                [],
                ['mot_de_passe' => $exception->getMessage()]
            );
            return;
        } catch (PDOException $exception) {
            $this->rollback();
            error_log($exception->getMessage());
            $this->renderPreferencesForm(
                [],
                [],
                ['mot_de_passe' => 'Le mot de passe n’a pas pu être modifié. Réessayez.']
            );
            return;
        }

        $this->success('Votre mot de passe a été modifié.');
        $this->app->redirect($this->applicationPath('parametres'));
    }

    public function historique(): void
    {
        $utilisateurId = $this->utilisateurId();
        $total = $this->historiqueModel->compterPour($utilisateurId);
        $nombrePages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(
            max(1, $this->readInt($this->app->request()->query['page'] ?? 1, 1)),
            $nombrePages
        );

        $this->render('historique/index', 'Historique personnel', 'historique', [
            'activites' => $this->historiqueModel->listerPour(
                $utilisateurId,
                self::PAGE_SIZE,
                ($page - 1) * self::PAGE_SIZE
            ),
            'page' => $page,
            'nombre_pages' => $nombrePages,
            'liens_pages' => $this->paginationLinks($page, $nombrePages),
        ]);
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validateProfile(array $values): array
    {
        $errors = [];
        if ($values['nom'] === '' || strlen($values['nom']) > 100) {
            $errors['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if ($values['prenom'] === '' || strlen($values['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom est obligatoire (100 caractères maximum).';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (strlen($values['telephone']) > 30) {
            $errors['telephone'] = 'Le numéro de téléphone est trop long.';
        }
        if (strlen($values['adresse']) > 500) {
            $errors['adresse'] = 'L’adresse est trop longue.';
        }
        if (strlen($values['ville']) > 100) {
            $errors['ville'] = 'La ville est trop longue.';
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    private function findUtilisateur(): array
    {
        $utilisateur = $this->utilisateurModel->findById($this->utilisateurId());
        if (!is_array($utilisateur)) {
            $this->app->halt(404, 'Compte utilisateur introuvable.');
            return [];
        }

        return $utilisateur;
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderProfileForm(array $values, array $errors): void
    {
        $this->render('profil/index', 'Mon profil', 'profil', [
            'profil' => $values,
            'valeurs' => $values,
            'erreurs' => $errors,
            'form_token' => $this->formToken->generate('profil_modifier'),
        ]);
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errorsPreferences
     * @param array<string, string> $errorsPassword
     */
    private function renderPreferencesForm(
        array $values,
        array $errorsPreferences,
        array $errorsPassword
    ): void {
        $profil = $this->findUtilisateur();
        $profil = array_merge($profil, $values);
        $this->render('parametres/index', 'Paramètres', 'parametres', [
            'profil' => $profil,
            'erreurs_preferences' => $errorsPreferences,
            'erreurs_mot_de_passe' => $errorsPassword,
            'token_preferences' => $this->formToken->generate('preferences_modifier'),
            'token_mot_de_passe' => $this->formToken->generate('mot_de_passe_modifier'),
        ]);
    }

    /**
     * @return array<int, array{number: int, query: string}>
     */
    private function paginationLinks(int $page, int $nombrePages): array
    {
        $links = [];
        for ($number = max(1, $page - 2); $number <= min($nombrePages, $page + 2); $number++) {
            $links[] = ['number' => $number, 'query' => http_build_query(['page' => $number])];
        }

        return $links;
    }

    private function rollback(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }
}
