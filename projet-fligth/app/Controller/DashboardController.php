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

    public function __construct(Engine $app, Session $session, SimplePdo $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->db = $db;
    }

    public function index(): void
    {
        $utilisateur = $this->session->get('utilisateur');

        // Défense en profondeur : AuthMiddleware protège déjà cette route.
        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            $this->app->redirect((string) $this->app->get('flight.base_url') . 'login');
            return;
        }

        $utilisateurId = (int) $utilisateur['id'];
        $role = strtoupper((string) ($utilisateur['role'] ?? 'USER'));
        $filtreUtilisateurId = $role === 'ADMIN' ? null : $utilisateurId;

        $souvenirModel = new Souvenir($this->db);
        $categorieModel = new Categorie($this->db);

        $nombreSouvenirs = $souvenirModel->compterTous($filtreUtilisateurId);
        $nombreFavoris = $souvenirModel->compterFavoris($filtreUtilisateurId);
        $nombreCategories = $categorieModel->compter();
        $souvenirsParCategorie = $souvenirModel->compterParCategorie($filtreUtilisateurId);
        $derniersSouvenirs = $souvenirModel->getDerniers($filtreUtilisateurId, 3);

        require __DIR__ . '/../views/dashboard/index.php';
    }
}
