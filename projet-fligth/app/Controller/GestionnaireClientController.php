<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Commande;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class GestionnaireClientController extends GestionnaireBaseController
{
    private const BASE_PATH = 'gestionnaire/clients';

    private const PAGE_SIZES = [10, 25, 50];

    private Client $clientModel;

    private Commande $commandeModel;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        parent::__construct($app, $session, $csrfToken, $formToken);
        $this->clientModel = new Client($db);
        $this->commandeModel = new Commande($db);
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->readString($query['recherche'] ?? '');
        $tri = $this->readString($query['tri'] ?? 'nom_asc');
        if (!isset(Client::tris()[$tri])) {
            $tri = 'nom_asc';
        }

        $filtre = $this->readString($query['filtre'] ?? 'tous');
        if (!in_array($filtre, Client::filtresValides(), true)) {
            $filtre = 'tous';
        }

        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->clientModel->compter($recherche, $filtre);
        $pagination = $this->paginationData(
            $page,
            $parPage,
            $total,
            [
                'recherche' => $recherche,
                'tri' => $tri,
                'filtre' => $filtre,
                'par_page' => $parPage,
            ]
        );
        $page = (int) $pagination['page'];

        $this->render('clients/index', 'Gestion des clients', 'clients', array_merge(
            $pagination,
            [
                'clients' => $this->clientModel->lister(
                    $recherche,
                    $tri,
                    $filtre,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'recherche' => $recherche,
                'tri' => $tri,
                'tris' => Client::tris(),
                'filtre' => $filtre,
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    public function ajouter(): void
    {
        $this->renderForm('Ajouter un client', [], [], false, null);
    }

    public function enregistrer(): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('client_ajouter')) {
            return;
        }

        $values = $this->formValues();
        $errors = $this->validate($values, null);
        if ($errors !== []) {
            $this->renderForm('Ajouter un client', $values, $errors, false, null);
            return;
        }

        try {
            $id = $this->clientModel->ajouter(
                $values['nom'],
                $values['prenom'],
                $values['email'],
                $values['telephone'],
                $values['adresse'],
                $values['ville'],
                $values['notes']
            );
        } catch (DomainException $exception) {
            $errors['email'] = $exception->getMessage();
            $this->renderForm('Ajouter un client', $values, $errors, false, null);
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                'Ajouter un client',
                $values,
                ['general' => 'Le client n’a pas pu être enregistré. Réessayez.'],
                false,
                null
            );
            return;
        }

        $this->success('Le client a été ajouté.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH . '/' . $id));
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $clientId = (int) $client['id'];
        $this->render('clients/detail', (string) $client['prenom'] . ' ' . $client['nom'], 'clients', [
            'client' => $client,
            'commandes' => $this->commandeModel->lister(
                '',
                '',
                $clientId,
                'date_desc',
                20,
                0
            ),
            'statuts' => Commande::statuts(),
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function modifier($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $values = [
            'nom' => (string) $client['nom'],
            'prenom' => (string) $client['prenom'],
            'email' => (string) ($client['email'] ?? ''),
            'telephone' => (string) ($client['telephone'] ?? ''),
            'adresse' => (string) $client['adresse'],
            'ville' => (string) ($client['ville'] ?? ''),
            'notes' => (string) ($client['notes'] ?? ''),
        ];

        $this->renderForm('Modifier un client', $values, [], true, $client);
    }

    /**
     * @param string|int $id
     */
    public function mettreAJour($id): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('client_modifier_' . (int) $id)) {
            return;
        }

        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $clientId = (int) $client['id'];
        $values = $this->formValues();
        $errors = $this->validate($values, $clientId);
        if ($errors !== []) {
            $this->renderForm('Modifier un client', $values, $errors, true, $client);
            return;
        }

        try {
            $updated = $this->clientModel->modifier(
                $clientId,
                $values['nom'],
                $values['prenom'],
                $values['email'],
                $values['telephone'],
                $values['adresse'],
                $values['ville'],
                $values['notes']
            );
        } catch (DomainException $exception) {
            $errors['email'] = $exception->getMessage();
            $this->renderForm('Modifier un client', $values, $errors, true, $client);
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                'Modifier un client',
                $values,
                ['general' => 'Le client n’a pas pu être modifié. Réessayez.'],
                true,
                $client
            );
            return;
        }

        if (!$updated) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->success('Le client a été modifié.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH . '/' . $clientId));
    }

    /**
     * @param string|int $id
     */
    public function confirmerSuppression($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->render('clients/supprimer', 'Supprimer un client', 'clients', [
            'client' => $client,
            'form_token' => $this->formToken->generate('client_supprimer_' . (int) $client['id']),
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('client_supprimer_' . (int) $id)) {
            return;
        }

        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        if (!$this->clientModel->supprimerLogiquement((int) $client['id'])) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->success('Le client a été supprimé logiquement. Ses commandes sont conservées.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH));
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $client
     */
    private function renderForm(
        string $heading,
        array $values,
        array $errors,
        bool $modification,
        ?array $client
    ): void {
        $defaults = [
            'nom' => '',
            'prenom' => '',
            'email' => '',
            'telephone' => '',
            'adresse' => '',
            'ville' => '',
            'notes' => '',
        ];

        $this->render('clients/formulaire', $heading, 'clients', [
            'valeurs' => array_merge($defaults, $values),
            'erreurs' => $errors,
            'est_modification' => $modification,
            'client' => $client,
            'form_token' => $this->formToken->generate(
                $modification && $client !== null
                    ? 'client_modifier_' . (int) $client['id']
                    : 'client_ajouter'
            ),
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function formValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom' => $this->readString($data['nom'] ?? ''),
            'prenom' => $this->readString($data['prenom'] ?? ''),
            'email' => mb_strtolower($this->readString($data['email'] ?? '')),
            'telephone' => $this->readString($data['telephone'] ?? ''),
            'adresse' => $this->readString($data['adresse'] ?? ''),
            'ville' => $this->readString($data['ville'] ?? ''),
            'notes' => $this->readString($data['notes'] ?? ''),
        ];
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validate(array $values, ?int $excludeId): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($values['nom']) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($values['prenom'] === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($values['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($values['email'] !== '') {
            if (
                !filter_var($values['email'], FILTER_VALIDATE_EMAIL)
                || mb_strlen($values['email']) > 180
            ) {
                $errors['email'] = 'L’adresse e-mail est invalide.';
            } elseif ($this->clientModel->emailExiste($values['email'], $excludeId)) {
                $errors['email'] = 'Un client actif utilise déjà cette adresse e-mail.';
            }
        }

        if (mb_strlen($values['telephone']) > 30) {
            $errors['telephone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
        }

        if ($values['adresse'] === '') {
            $errors['adresse'] = 'L’adresse est obligatoire.';
        } elseif (mb_strlen($values['adresse']) > 255) {
            $errors['adresse'] = 'L’adresse ne doit pas dépasser 255 caractères.';
        }

        if (mb_strlen($values['ville']) > 100) {
            $errors['ville'] = 'La ville ne doit pas dépasser 100 caractères.';
        }

        if (mb_strlen($values['notes']) > 2000) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 2 000 caractères.';
        }

        return $errors;
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findClient($id): ?array
    {
        $clientId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($clientId) || $clientId < 1) {
            return null;
        }

        return $this->clientModel->getById($clientId);
    }
}
