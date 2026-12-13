<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Commande;
use App\Model\Historique;
use App\Model\HistoriqueCommande;
use DomainException;
use PDOException;

class MesCommandesController extends UtilisateurBaseController
{
    private const PAGE_SIZE = 10;

    private Commande $commandeModel;
    private HistoriqueCommande $historiqueCommandeModel;
    private Historique $historiqueModel;

    public function __construct(
        \flight\Engine $app,
        \flight\database\SimplePdo $db,
        \flight\Session $session,
        \App\Utils\CsrfToken $csrfToken,
        \App\Utils\FormToken $formToken
    ) {
        parent::__construct($app, $db, $session, $csrfToken, $formToken);
        $this->commandeModel = new Commande($db);
        $this->historiqueCommandeModel = new HistoriqueCommande($db);
        $this->historiqueModel = new Historique($db);
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $statut = $this->readString($query['statut'] ?? '');
        if (!in_array($statut, Commande::STATUTS, true)) {
            $statut = '';
        }

        $utilisateurId = $this->utilisateurId();
        $total = $this->commandeModel->compterPourUtilisateur($utilisateurId, $statut);
        $nombrePages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $this->readInt($query['page'] ?? 1, 1)), $nombrePages);
        $filters = ['statut' => $statut];

        $this->render('commandes/index', 'Mes commandes', 'commandes', [
            'commandes' => $this->commandeModel->listerPourUtilisateur(
                $utilisateurId,
                $statut,
                self::PAGE_SIZE,
                ($page - 1) * self::PAGE_SIZE
            ),
            'statuts' => Commande::statuts(),
            'statut' => $statut,
            'page' => $page,
            'nombre_pages' => $nombrePages,
            'liens_pages' => $this->paginationLinks($page, $nombrePages, $filters),
            'lien_precedent' => $page > 1 ? $this->pageQuery($filters, $page - 1) : null,
            'lien_suivant' => $page < $nombrePages
                ? $this->pageQuery($filters, $page + 1)
                : null,
        ]);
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

        $utilisateurId = $this->utilisateurId();
        $lignes = $this->commandeModel->lignes((int) $commande['id']);
        foreach ($lignes as &$ligne) {
            $ligne['souvenirs'] = $this->commandeModel->souvenirsPourLigne(
                (int) $ligne['id'],
                $utilisateurId
            );
        }
        unset($ligne);

        $this->render('commandes/detail', 'Commande ' . $commande['reference'], 'commandes', [
            'commande' => $commande,
            'lignes' => $lignes,
            'historique' => $this->historiqueCommandeModel->pourCommande((int) $commande['id']),
            'statuts' => Commande::statuts(),
            'peut_annuler' => in_array(
                $commande['statut'],
                [Commande::STATUT_DRAFT, Commande::STATUT_VALIDATED],
                true
            ),
        ]);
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
        if (!in_array(
            $commande['statut'],
            [Commande::STATUT_DRAFT, Commande::STATUT_VALIDATED],
            true
        )) {
            $this->app->halt(409, 'Cette commande ne peut plus être annulée.');
            return;
        }

        $this->render('commandes/annuler', 'Annuler une commande', 'commandes', [
            'commande' => $commande,
            'form_token' => $this->formToken->generate(
                'commande_annuler_' . (int) $commande['id']
            ),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function annuler($id): void
    {
        $commandeId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($commandeId) || $commandeId <= 0) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        if (
            !$this->verifyCsrf()
            || !$this->verifyFormToken('commande_annuler_' . $commandeId)
        ) {
            return;
        }

        $commande = $this->commandeModel->getByIdPourUtilisateur(
            $commandeId,
            $this->utilisateurId()
        );
        if ($commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        try {
            $this->commandeModel->annuler($commandeId, $this->utilisateurId());
            $this->historiqueModel->enregistrer(
                $this->utilisateurId(),
                'Commande ' . $commande['reference'] . ' annulée'
            );
        } catch (DomainException $exception) {
            $this->failure($exception->getMessage());
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->failure('La commande n’a pas pu être annulée. Réessayez.');
        }

        $this->app->redirect($this->applicationPath('mes-commandes/' . $commandeId));
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findCommande($id): ?array
    {
        $commandeId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($commandeId) || $commandeId <= 0) {
            return null;
        }

        return $this->commandeModel->getByIdPourUtilisateur(
            $commandeId,
            $this->utilisateurId()
        );
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function pageQuery(array $filters, int $page): string
    {
        $filters['page'] = $page;

        return http_build_query($filters);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array{number: int, query: string}>
     */
    private function paginationLinks(int $page, int $nombrePages, array $filters): array
    {
        $links = [];
        for ($number = max(1, $page - 2); $number <= min($nombrePages, $page + 2); $number++) {
            $links[] = [
                'number' => $number,
                'query' => $this->pageQuery($filters, $number),
            ];
        }

        return $links;
    }
}
