<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Commande;
use App\Model\HistoriqueCommande;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class GestionnaireHistoriqueController extends GestionnaireBaseController
{
    private const BASE_PATH = 'gestionnaire/historique';

    private const PAGE_SIZES = [10, 25, 50];

    private Client $clientModel;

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
        $parPage = $this->readInt($query['par_page'] ?? 10, 10);
        if (!in_array($parPage, self::PAGE_SIZES, true)) {
            $parPage = 10;
        }

        $page = max(1, $this->readInt($query['page'] ?? 1, 1));
        $total = $this->historiqueModel->compter($recherche, $statut, $clientId);
        $pagination = $this->paginationData($page, $parPage, $total, [
            'recherche' => $recherche,
            'statut' => $statut,
            'client' => $clientId > 0 ? $clientId : '',
            'par_page' => $parPage,
        ]);
        $page = (int) $pagination['page'];

        $this->render('historique/index', 'Historique des commandes', 'historique', array_merge(
            $pagination,
            [
                'historique' => $this->historiqueModel->lister(
                    $recherche,
                    $statut,
                    $clientId,
                    $parPage,
                    ($page - 1) * $parPage
                ),
                'clients' => $this->clientModel->optionsActifs(),
                'statuts' => Commande::statuts(),
                'recherche' => $recherche,
                'statut' => $statut,
                'client_id' => $clientId,
                'par_page' => $parPage,
                'tailles_page' => self::PAGE_SIZES,
                'base_path' => self::BASE_PATH,
            ]
        ));
    }
}
