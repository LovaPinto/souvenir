<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Categorie;
use App\Model\Souvenir;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class DashboardController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var SimplePdo */
    private $db;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            $this->app->redirect((string) $this->app->get('flight.base_url') . 'login');
            return;
        }

        $utilisateurId = (int) $utilisateur['id'];

        $categorieModel = new Categorie($this->db);
        $souvenirModel = new Souvenir($this->db);

        $categories = $categorieModel->getAll($utilisateurId);
        $totalCategories = count($categories);
        $totalSouvenirs = $souvenirModel->compter($utilisateurId);
        $totalFavoris = $souvenirModel->compter($utilisateurId, '', 0, true);
        $derniersSouvenirs = $souvenirModel->getAll($utilisateurId, '', 0, 'recent', 5, 0);

        require __DIR__ . '/../views/dashboard/index.php';
    }
}
