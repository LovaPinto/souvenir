<?php

declare(strict_types=1);

namespace App\api\v1;

use App\api\Reponse;
use App\Model\Commande;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use DomainException;
use PDOException;

class CommandeControllerV1
{
    private Engine $app;
    private Commande $model;
    private Session $session;
    private CsrfToken $csrfToken;
    private FormToken $formToken;

    // ==========================================
    // CONSTRUCTEUR
    // ==========================================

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

    // ==========================================
    // GET : LISTER LES COMMANDES
    // ==========================================

    public function lister(): void
    {
        $total = $this->model->compter('', '', 0);

        $commandes = $this->model->lister(
            '',
            '',
            0,
            'date_desc',
            max(1, $total),
            0
        );

        Reponse::ok(
            $this->app,
            array_map([$this, 'presenter'], $commandes)
        );
    }

    // ==========================================
    // GET : CONSULTER UNE COMMANDE
    // ==========================================

    public function lire(string $id): void
    {
        $commande = $this->model->getById((int) $id);

        if ($commande === null) {

            Reponse::erreur(
                $this->app,
                'Commande introuvable',
                404
            );

            return;
        }

        Reponse::ok(
            $this->app,
            $this->presenter($commande)
        );
    }

    // ==========================================
    // POST : CREER UNE COMMANDE
    // ==========================================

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

        $clientId = $data['client_id'] ?? null;

        $adresse = is_string(
            $data['adresse_livraison'] ?? null
        )
            ? trim($data['adresse_livraison'])
            : '';

        $lignes = $data['lignes'] ?? null;

        // Validation des informations

        if (
            !is_int($clientId) ||
            $clientId <= 0 ||
            $adresse === '' ||
            mb_strlen($adresse) > 255 ||
            !is_array($lignes) ||
            !array_is_list($lignes) ||
            count($lignes) < 1 ||
            count($lignes) > 8
        ) {
            Reponse::erreur(
                $this->app,
                'Données de commande invalides',
                400
            );

            return;
        }

        $lignesValides = [];

        foreach ($lignes as $ligne) {

            if (
                !is_array($ligne) ||
                !is_int($ligne['produit_id'] ?? null) ||
                !is_int($ligne['quantite'] ?? null) ||
                $ligne['produit_id'] <= 0 ||
                $ligne['quantite'] <= 0
            ) {
                Reponse::erreur(
                    $this->app,
                    'Produit ou quantité invalide',
                    400
                );

                return;
            }

            $lignesValides[] = [
                'produit_id' => $ligne['produit_id'],
                'quantite' => $ligne['quantite']
            ];
        }

        // Protection contre le double envoi

        $formToken = $_SERVER['HTTP_X_FORM_TOKEN'] ?? null;

        if (!$this->formToken->consume(
            'commande_ajouter',
            $formToken
        )) {
            Reponse::erreur(
                $this->app,
                'Jeton de formulaire invalide ou déjà utilisé',
                403
            );

            return;
        }

        try {

            $id = $this->model->creer(
                $clientId,
                $adresse,
                $lignesValides,
                $utilisateurId
            );

            // Adresse de la ressource créée

            $this->app->response()->header(
                'Location',
                '/api/v1/commandes/' . $id
            );

            Reponse::ok(
                $this->app,
                ['id' => $id],
                201
            );

        } catch (DomainException $e) {

            Reponse::erreur(
                $this->app,
                $e->getMessage(),
                400
            );

        } catch (PDOException $e) {

            error_log($e->getMessage());

            Reponse::erreur(
                $this->app,
                'Impossible de créer la commande',
                500
            );
        }
    }

    // ==========================================
    // PUT : MODIFIER UNE COMMANDE
    // ==========================================

    public function modifier(string $id): void
    {
        if ($this->autoriserEcriture() === null) {
            return;
        }

        $commande = $this->model->getById((int) $id);

        if ($commande === null) {

            Reponse::erreur(
                $this->app,
                'Commande introuvable',
                404
            );

            return;
        }

        $data = $this->lireJson();

        if ($data === null) {
            return;
        }

        $adresse = is_string(
            $data['adresse_livraison'] ?? null
        )
            ? trim($data['adresse_livraison'])
            : '';

        if (
            $adresse === '' ||
            mb_strlen($adresse) > 255 ||
            array_diff(
                array_keys($data),
                ['adresse_livraison']
            ) !== []
        ) {
            Reponse::erreur(
                $this->app,
                'Adresse invalide ou champ non modifiable',
                400
            );

            return;
        }

        try {

            $resultat = $this->model->modifierAdresse(
                (int) $id,
                $adresse
            );

            if (!$resultat) {

                Reponse::erreur(
                    $this->app,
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

            Reponse::erreur(
                $this->app,
                $e->getMessage(),
                400
            );

        } catch (PDOException $e) {

            error_log($e->getMessage());

            Reponse::erreur(
                $this->app,
                'Impossible de modifier la commande',
                500
            );
        }
    }

    // ==========================================
    // DELETE : ANNULER UNE COMMANDE
    // ==========================================

    public function supprimer(string $id): void
    {
        $utilisateurId = $this->autoriserEcriture();

        if ($utilisateurId === null) {
            return;
        }

        $commande = $this->model->getById((int) $id);

        if ($commande === null) {

            Reponse::erreur(
                $this->app,
                'Commande introuvable',
                404
            );

            return;
        }

        // Une commande déjà annulée ne doit pas
        // provoquer une deuxième restitution du stock.

        if ($commande['statut'] === 'cancelled') {

            $this->app->halt(204, '');

            return;
        }

        try {

            $this->model->annuler(
                (int) $id,
                $utilisateurId,
                'Annulation depuis API v1'
            );

            // Réponse 204 sans corps JSON

            $this->app->halt(204, '');

        } catch (DomainException $e) {

            Reponse::erreur(
                $this->app,
                $e->getMessage(),
                400
            );

        } catch (PDOException $e) {

            error_log($e->getMessage());

            Reponse::erreur(
                $this->app,
                'Impossible d’annuler la commande',
                500
            );
        }
    }

    // ==========================================
    // AUTHENTIFICATION ET PROTECTION CSRF
    // ==========================================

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

            Reponse::erreur(
                $this->app,
                'Authentification requise',
                401
            );

            return null;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!$this->csrfToken->isValid($token)) {

            Reponse::erreur(
                $this->app,
                'Jeton CSRF invalide',
                403
            );

            return null;
        }

        return $id;
    }

    // ==========================================
    // LECTURE DU CORPS JSON
    // ==========================================

    private function lireJson(): ?array
    {
        $type = strtolower(trim(explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0]));

        if ($type !== 'application/json') {

            Reponse::erreur(
                $this->app,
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

            Reponse::erreur(
                $this->app,
                'Corps JSON invalide',
                400
            );

            return null;
        }

        return $data;
    }

    // ==========================================
    // FORMAT JSON DE LA VERSION 1
    // ==========================================

    private function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],

            'client' => trim(
                ($commande['client_nom'] ?? '') . ' ' .
                ($commande['client_prenom'] ?? '')
            ),

            'montant' => (int) $commande['montant_total'],

            'statut' => $commande['statut'],

            'date_cmd' => substr(
                $commande['date_commande'],
                0,
                10
            )
        ];
    }
}