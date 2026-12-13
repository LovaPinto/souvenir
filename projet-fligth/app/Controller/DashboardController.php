<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Commande;
use App\Model\Historique;
use App\Model\TableauDeBord;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class DashboardController extends UtilisateurBaseController
{
    private TableauDeBord $dashboardModel;
    private Commande $commandeModel;
    private Historique $historiqueModel;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        parent::__construct($app, $db, $session, $csrfToken, $formToken);
        $this->dashboardModel = new TableauDeBord($db);
        $this->commandeModel = new Commande($db);
        $this->historiqueModel = new Historique($db);
    }

    public function index(): void
    {
        $utilisateurId = $this->utilisateurId();
        $statistiques = $this->dashboardModel->statistiques($utilisateurId);
        $repartition = $this->dashboardModel->souvenirsParCategorie($utilisateurId);
        $maximum = 0;
        foreach ($repartition as $categorie) {
            $maximum = max($maximum, (int) $categorie['nombre_souvenirs']);
        }
        foreach ($repartition as &$categorie) {
            $categorie['pourcentage'] = $maximum > 0
                ? (int) round(((int) $categorie['nombre_souvenirs'] / $maximum) * 100)
                : 0;
        }
        unset($categorie);

        $this->render('dashboard', 'Tableau de bord', 'dashboard', [
            'statistiques' => $statistiques,
            'repartition' => $repartition,
            'derniers_souvenirs' => $this->dashboardModel->derniersSouvenirs($utilisateurId),
            'commandes_recentes' => $this->commandeModel->listerPourUtilisateur(
                $utilisateurId,
                '',
                5,
                0
            ),
            'statuts' => Commande::statuts(),
            'activites_recentes' => $this->historiqueModel->derniersPour($utilisateurId, 5),
        ]);
    }
}