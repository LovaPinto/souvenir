<?php

declare(strict_types=1);

namespace App\api\v2;

use App\Model\Commande;
use App\api\Reponse;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use DomainException;
use PDOException;

class CommandeControllerV2
{
    private Engine $app;
    private Commande $model;
    private Session $session;
    private CsrfToken $csrfToken;
    private FormToken $formToken;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        $this->app = $app;
        $this->model = new Commande($db);
        $this->session = $session;
        $this->csrfToken = $csrfToken;
        $this->formToken = $formToken;
    }

    // GET : Liste avec pagination et filtre
    public function lister(): void
    {
        $page = filter_var(
            $_GET['page'] ?? '1',
            FILTER_VALIDATE_INT
        );

        $limite = filter_var(
            $_GET['limite'] ?? '10',
            FILTER_VALIDATE_INT
        );

        $statut = $_GET['statut'] ?? '';

        $erreurs = [];

        if ($page === false || $page < 1) {
            $erreurs['page'] = 'entier positif attendu';
        }

        if ($limite === false || $limite < 1 || $limite > 100) {
            $erreurs['limite'] = 'entier entre 1 et 100 attendu';
        }

        $statutsAutorises = [
            '',
            'draft',
            'validated',
            'delivered',
            'cancelled'
        ];

        if (!in_array($statut, $statutsAutorises, true)) {
            $erreurs['statut'] = 'statut invalide';
        }

        if ($erreurs !== []) {
            $this->erreur(
                'VALIDATION',
                'Paramètres invalides',
                400,
                $erreurs
            );

            return;
        }

        if (($page - 1) > intdiv(PHP_INT_MAX, $limite)) {
            $this->erreur(
                'VALIDATION',
                'Paramètres invalides',
                400,
                ['page' => 'page trop élevée']
            );

            return;
        }

        $offset = ($page - 1) * $limite;

        try {
            $commandes = $this->model->lister(
                '',
                $statut,
                0,
                'date_desc',
                $limite,
                $offset
            );

            $total = $this->model->compter(
                '',
                $statut,
                0
            );

            Reponse::ok(
                $this->app,
                [
                    'data' => array_map(
                        [CommandePresenterV2::class, 'presenter'],
                        $commandes
                    ),
                    'meta' => [
                        'page' => $page,
                        'limite' => $limite,
                        'total' => $total
                    ]
                ]
            );

        } catch (PDOException $e) {
            error_log($e->getMessage());

            $this->erreur(
                'INTERNAL_ERROR',
                'Impossible de lister les commandes',
                500
            );
        }
    }

    // GET : Consulter une commande
    public function lire(string $id): void
    {
        $commande = $this->model->getById((int) $id);

        if ($commande === null) {
            $this->erreur(
                'NOT_FOUND',
                'Commande introuvable',
                404
            );

            return;
        }

        Reponse::ok(
            $this->app,
            CommandePresenterV2::presenter($commande)
        );
    }

    // POST : Créer une commande
    public function creer(): void
    {
        $utilisateurId = $this->autoriserEcriture();

        if ($utilisateurId === null) {
            return;
        }

        $data = $this->lireJson();

        if ($data === null) {
            return;
        }

        try {
            $erreurs = $this->model->validerCreation($data);

            if ($erreurs !== []) {
                $this->erreur(
                    'VALIDATION',
                    'Données de commande invalides',
                    400,
                    $erreurs
                );

                return;
            }

            $formToken = $_SERVER['HTTP_X_FORM_TOKEN'] ?? null;

            if (!$this->formToken->consume(
                'commande_ajouter',
                $formToken
            )) {
                $this->erreur(
                    'FORBIDDEN',
                    'Jeton de formulaire invalide ou déjà utilisé',
                    403
                );

                return;
            }

            $lignes = [];

            foreach ($data['lignes'] as $ligne) {
                $lignes[] = [
                    'produit_id' => $ligne['produit_id'],
                    'quantite' => $ligne['quantite']
                ];
            }

            $id = $this->model->creer(
                $data['client_id'],
                trim($data['adresse_livraison']),
                $lignes,
                $utilisateurId
            );

            $this->app->response()->header(
                'Location',
                '/api/v2/commandes/' . $id
            );

            Reponse::ok(
                $this->app,
                ['id' => $id],
                201
            );

        } catch (DomainException $e) {
            $this->erreur(
                'VALIDATION',
                $e->getMessage(),
                400
            );

        } catch (PDOException $e) {
            error_log($e->getMessage());

            $this->erreur(
                'INTERNAL_ERROR',
                'Impossible de créer la commande',
                500
            );
        }
    }

    // PUT : Modifier une commande
    public function modifier(string $id): void
    {
        if ($this->autoriserEcriture() === null) {
            return;
        }

        $commande = $this->model->getById((int) $id);

        if ($commande === null) {
            $this->erreur(
                'NOT_FOUND',
                'Commande introuvable',
                404
            );

            return;
        }

        $data = $this->lireJson();

        if ($data === null) {
            return;
        }

        $erreurs = Commande::validerDonnees($data, true);

        if ($erreurs !== []) {
            $this->erreur(
                'VALIDATION',
                'Données de commande invalides',
                400,
                $erreurs
            );

            return;
        }

        $adresse = trim($data['adresse_livraison']);

        try {
            $resultat = $this->model->modifierAdresse(
                (int) $id,
                $adresse
            );

            if (!$resultat) {
                $this->erreur(
                    'CONFLICT',
                    'Impossible de modifier la commande',
                    409
                );

                return;
            }

            Reponse::ok(
                $this->app,
                [
                    'id' => (int) $id,
                    'adresse_livraison' => $adresse,
                    'message' => 'Commande modifiée'
                ],
                200
            );

        } catch (DomainException $e) {
            $this->erreur(
                'VALIDATION',
                $e->getMessage(),
                400
            );

        } catch (PDOException $e) {
            error_log($e->getMessage());

            $this->erreur(
                'INTERNAL_ERROR',
                'Impossible de modifier la commande',
                500
            );
        }
    }

    // DELETE : Annuler une commande
    public function supprimer(string $id): void
    {
        $utilisateurId = $this->autoriserEcriture();

        if ($utilisateurId === null) {
            return;
        }

        $commande = $this->model->getById((int) $id);

        if ($commande === null) {
            $this->erreur(
                'NOT_FOUND',
                'Commande introuvable',
                404
            );

            return;
        }

        if ($commande['statut'] === 'cancelled') {
            $this->app->halt(204, '');
            return;
        }

        try {
            $resultat = $this->model->annuler(
                (int) $id,
                $utilisateurId,
                'Annulation depuis API v2'
            );

            if (!$resultat) {
                $this->erreur(
                    'CONFLICT',
                    'Impossible d’annuler la commande',
                    409
                );

                return;
            }

            $this->app->halt(204, '');

        } catch (DomainException $e) {
            $this->erreur(
                'VALIDATION',
                $e->getMessage(),
                400
            );

        } catch (PDOException $e) {
            error_log($e->getMessage());

            $this->erreur(
                'INTERNAL_ERROR',
                'Impossible d’annuler la commande',
                500
            );
        }
    }

    // Authentification et protection CSRF
    private function autoriserEcriture(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        $id = is_array($utilisateur)
            ? filter_var(
                $utilisateur['id'] ?? null,
                FILTER_VALIDATE_INT
            )
            : false;

        if ($id === false || $id <= 0) {
            $this->erreur(
                'UNAUTHORIZED',
                'Authentification requise',
                401
            );

            return null;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!$this->csrfToken->isValid($token)) {
            $this->erreur(
                'FORBIDDEN',
                'Jeton CSRF invalide',
                403
            );

            return null;
        }

        return $id;
    }

    // Lecture du corps JSON
    private function lireJson(): ?array
    {
        $type = strtolower(trim(explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0]));

        if ($type !== 'application/json') {
            $this->erreur(
                'VALIDATION',
                'Content-Type application/json requis',
                400
            );

            return null;
        }

        $data = json_decode(
            $this->app->request()->getBody(),
            true
        );

        if (!is_array($data) || array_is_list($data)) {
            $this->erreur(
                'VALIDATION',
                'Corps JSON invalide',
                400
            );

            return null;
        }

        return $data;
    }

    // Format d'erreur v2
    private function erreur(
        string $code,
        string $message,
        int $httpCode,
        array $champs = []
    ): void {
        Reponse::ok(
            $this->app,
            [
                'erreur' => [
                    'code' => $code,
                    'message' => $message,
                    'champs' => (object) $champs
                ]
            ],
            $httpCode
        );
    }
}
