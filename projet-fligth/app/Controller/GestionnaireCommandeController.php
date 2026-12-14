<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Commande;
use App\Model\HistoriqueCommande;
use App\Model\Produit;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use DomainException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class GestionnaireCommandeController extends GestionnaireBaseController
{
    private const BASE_PATH = 'gestionnaire/commandes';

    private const PAGE_SIZES = [10, 25, 50];

    private const NOMBRE_LIGNES = 8;

    private Client $clientModel;

    private Produit $produitModel;

    private Commande $commandeModel;

    private HistoriqueCommande $historiqueModel;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        parent::__construct($app, $session, $csrfToken, $formToken);
        $this->clientModel = new Client($db);
        $this->produitModel = new Produit($db);
        $this->commandeModel = new Commande($db);
        $this->historiqueModel = new HistoriqueCommande($db);
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->readString($query['recherche'] ?? '');
        $statut = $this->readString($query['statut'] ?? '');
        if (!in_array($statut, Commande::STATUTS, true)) {
            $statut = '';
        }

        $clientId = max(0, $this->readInt($query['client'] ?? 0, 0));
        $tri = $this->readString($query['tri'] ?? 'date_desc');
        if (!isset(Commande::tris()[$tri])) {
            $tri = 'date_desc';
        }

        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->commandeModel->compter($recherche, $statut, $clientId);
        $pagination = $this->paginationData($page, $parPage, $total, [
            'recherche' => $recherche,
            'statut' => $statut,
            'client' => $clientId > 0 ? $clientId : '',
            'tri' => $tri,
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('commandes/index', 'Gestion des commandes', 'commandes', array_merge(
            $pagination,
            [
                'commandes' => $this->commandeModel->lister(
                    $recherche,
                    $statut,
                    $clientId,
                    $tri,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'clients' => $this->clientModel->optionsActifs(),
                'statuts' => Commande::statuts(),
                'recherche' => $recherche,
                'statut' => $statut,
                'client_id' => $clientId,
                'tri' => $tri,
                'tris' => Commande::tris(),
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }

    public function ajouter(): void
    {
        $this->renderForm([], [], null, null, $this->emptyLines());
    }

    public function enregistrer(): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('commande_ajouter')) {
            return;
        }

        $values = $this->formValues();
        $lines = $this->readLines();
        $errors = $this->validate($values, $lines);

        if ($errors !== []) {
            $this->renderForm($values, $errors, null, null, $lines);
            return;
        }

        $lignes = [];
        foreach ($lines as $line) {
            if ($line['produit_id'] <= 0) {
                continue;
            }
            $lignes[] = [
                'produit_id' => $line['produit_id'],
                'quantite' => $line['quantite'],
            ];
        }

        try {
            $id = $this->commandeModel->creer(
                (int) $values['client_id'],
                $values['adresse_livraison'],
                $lignes,
                $this->utilisateurId()
            );
        } catch (DomainException $exception) {
            $this->renderForm(
                $values,
                ['general' => $exception->getMessage()],
                null,
                null,
                $lines
            );
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->renderForm(
                $values,
                ['general' => 'La commande n’a pas pu être enregistrée. Réessayez.'],
                null,
                null,
                $lines
            );
            return;
        }

        $this->success('La commande a été créée au statut brouillon.');
        $this->app->redirect($this->applicationPath(self::BASE_PATH . '/' . $id));
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $commande = $this->findCommande($id);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $commandeId = (int) $commande['id'];
        $lignes = $this->commandeModel->lignes($commandeId);
        foreach ($lignes as &$ligne) {
            $ligne['souvenirs'] = $this->commandeModel->souvenirsPourLigne(
                (int) $ligne['id'],
                (int) $ligne['utilisateur_id']
            );
        }
        unset($ligne);

        $this->render('commandes/detail', 'Commande ' . $commande['reference'], 'commandes', [
            'commande' => $commande,
            'lignes' => $lignes,
            'historique' => $this->historiqueModel->pourCommande($commandeId),
            'statuts' => Commande::statuts(),
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function valider($id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $commande = $this->findCommande($id);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        try {
            $this->commandeModel->valider((int) $commande['id'], $this->utilisateurId());
        } catch (DomainException $exception) {
            $this->failure($exception->getMessage());
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
            );
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->failure('La validation de la commande a échoué. Réessayez.');
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
            );
            return;
        }

        $this->success('La commande a été validée et le stock a été décrémenté.');
        $this->app->redirect(
            $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
        );
    }

    /**
     * @param string|int $id
     */
    public function livrer($id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $commande = $this->findCommande($id);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        try {
            $this->commandeModel->livrer((int) $commande['id'], $this->utilisateurId());
        } catch (DomainException $exception) {
            $this->failure($exception->getMessage());
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
            );
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->failure('La livraison de la commande n’a pas pu être enregistrée.');
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
            );
            return;
        }

        $this->success('La commande a été marquée comme livrée.');
        $this->app->redirect(
            $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
        );
    }

    /**
     * @param string|int $id
     */
    public function confirmerAnnulation($id): void
    {
        $commande = $this->findCommande($id);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        if (!in_array((string) $commande['statut'], [
            Commande::STATUT_DRAFT,
            Commande::STATUT_VALIDATED,
        ], true)) {
            $this->failure('Cette commande ne peut plus être annulée.');
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
            );
            return;
        }

        $this->render('commandes/annuler', 'Annuler la commande ' . $commande['reference'], 'commandes', [
            'commande' => $commande,
            'statuts' => Commande::statuts(),
            'form_token' => $this->formToken->generate('commande_annuler_' . (int) $commande['id']),
            'base_path' => self::BASE_PATH,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function annuler($id): void
    {
        if (!$this->verifyCsrf() || !$this->verifyFormToken('commande_annuler_' . (int) $id)) {
            return;
        }

        $commande = $this->findCommande($id);
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $commentaire = $this->readString($this->app->request()->data['commentaire'] ?? '');
        if (mb_strlen($commentaire) > 500) {
            $this->failure('Le commentaire d’annulation ne doit pas dépasser 500 caractères.');
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'] . '/annuler')
            );
            return;
        }

        try {
            $this->commandeModel->annuler(
                (int) $commande['id'],
                $this->utilisateurId(),
                $commentaire
            );
        } catch (DomainException $exception) {
            $this->failure($exception->getMessage());
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
            );
            return;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->failure('L’annulation de la commande a échoué. Réessayez.');
            $this->app->redirect(
                $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
            );
            return;
        }

        $this->success(
            (string) $commande['statut'] === Commande::STATUT_VALIDATED
                ? 'La commande a été annulée et le stock a été restitué.'
                : 'La commande brouillon a été annulée.'
        );
        $this->app->redirect(
            $this->applicationPath(self::BASE_PATH . '/' . (int) $commande['id'])
        );
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $commande
     * @param array<int, array{produit_id: int, quantite: int}> $lines
     */
    private function renderForm(
        array $values,
        array $errors,
        ?array $commande,
        ?int $commandeId,
        array $lines
    ): void {
        $defaults = [
            'client_id' => '',
            'adresse_livraison' => '',
        ];

        $this->render('commandes/formulaire', 'Nouvelle commande', 'commandes', [
            'valeurs' => array_merge($defaults, $values),
            'erreurs' => $errors,
            'commande' => $commande,
            'clients' => $this->clientModel->optionsActifs(),
            'produits' => $this->produitModel->optionsPourCommande(),
            'lignes' => $lines,
            'nombre_lignes' => self::NOMBRE_LIGNES,
            'form_token' => $this->formToken->generate(
                $commandeId !== null ? 'commande_modifier_' . $commandeId : 'commande_ajouter'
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
            'client_id' => (string) $this->readInt($data['client_id'] ?? 0, 0),
            'adresse_livraison' => $this->readString($data['adresse_livraison'] ?? ''),
        ];
    }

    /**
     * @return array<int, array{produit_id: int, quantite: int}>
     */
    private function readLines(): array
    {
        $data = $this->app->request()->data;
        $produits = $data['produit_id'] ?? [];
        $quantites = $data['quantite'] ?? [];
        $produits = is_array($produits) ? array_values($produits) : [];
        $quantites = is_array($quantites) ? array_values($quantites) : [];

        $lines = [];
        for ($index = 0; $index < self::NOMBRE_LIGNES; $index++) {
            $lines[] = [
                'produit_id' => $this->readInt($produits[$index] ?? 0, 0),
                'quantite' => $this->readInt($quantites[$index] ?? 0, 0),
            ];
        }

        return $lines;
    }

    /**
     * @return array<int, array{produit_id: int, quantite: int}>
     */
    private function emptyLines(): array
    {
        $lines = [];
        for ($index = 0; $index < self::NOMBRE_LIGNES; $index++) {
            $lines[] = ['produit_id' => 0, 'quantite' => 0];
        }

        return $lines;
    }

    /**
     * @param array<string, string> $values
     * @param array<int, array{produit_id: int, quantite: int}> $lines
     * @return array<string, string>
     */
    private function validate(array $values, array $lines): array
    {
        $errors = [];

        $clientId = (int) $values['client_id'];
        if ($clientId <= 0) {
            $errors['client_id'] = 'Sélectionnez un client.';
        } elseif ($this->clientModel->getById($clientId) === null) {
            $errors['client_id'] = 'Le client sélectionné est introuvable.';
        }

        $adresse = $values['adresse_livraison'];
        if ($adresse === '') {
            $errors['adresse_livraison'] = 'L’adresse de livraison est obligatoire.';
        } elseif (mb_strlen($adresse) > 255) {
            $errors['adresse_livraison'] = 'L’adresse ne doit pas dépasser 255 caractères.';
        }

        $produits = [];
        foreach ($this->produitModel->optionsPourCommande() as $produit) {
            $produits[(int) $produit['id']] = $produit;
        }

        $selectionnes = [];
        $lignesValides = 0;
        foreach ($lines as $index => $line) {
            $produitId = $line['produit_id'];
            $quantite = $line['quantite'];

            if ($produitId <= 0 && $quantite <= 0) {
                continue;
            }

            if ($produitId <= 0) {
                $errors['ligne_' . $index] = 'Sélectionnez un produit pour cette ligne.';
                continue;
            }

            if (!isset($produits[$produitId])) {
                $errors['ligne_' . $index] = 'Le produit sélectionné est indisponible.';
                continue;
            }

            if ($quantite <= 0) {
                $errors['ligne_' . $index] = 'La quantité doit être supérieure à zéro.';
                continue;
            }

            if ($quantite > 1000000) {
                $errors['ligne_' . $index] = 'La quantité dépasse la limite autorisée.';
                continue;
            }

            if (isset($selectionnes[$produitId])) {
                $errors['ligne_' . $index] = 'Ce produit figure déjà sur une autre ligne.';
                continue;
            }
            $selectionnes[$produitId] = true;

            $stock = (int) $produits[$produitId]['stock'];
            if ($quantite > $stock) {
                $errors['ligne_' . $index] = 'Stock insuffisant : ' . $stock
                    . ' unité(s) disponible(s).';
                continue;
            }

            $lignesValides++;
        }

        if ($lignesValides === 0 && !isset($errors['client_id'])) {
            $errors['general'] = 'Ajoutez au moins un produit à la commande.';
        }

        return $errors;
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findCommande($id): ?array
    {
        $commandeId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($commandeId) || $commandeId < 1) {
            return null;
        }

        return $this->commandeModel->getById($commandeId);
    }
}
