<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

class DashboardController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function index(): void
    {
        $utilisateur = $this->session->get('utilisateur');

        // Défense en profondeur : AuthMiddleware protège déjà cette route.
        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            $this->app->redirect((string) $this->app->get('flight.base_url') . 'login');
            return;
        }

        require __DIR__ . '/../views/dashboard/index.php';
    }
}
