<?php

namespace App\Controller;

use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;

class VisiteurController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrfToken;

    public function __construct(Engine $app, Session $session, CsrfToken $csrfToken)
    {
        $this->app = $app;
        $this->session = $session;
        $this->csrfToken = $csrfToken;
    }

    public function index(): void
    {
        $utilisateur = $this->session->get('utilisateur');

        $this->app->render('visiteur/index', [
            'title' => 'My Memories - Vos souvenirs, votre histoire',
            'utilisateur' => is_array($utilisateur) ? $utilisateur : null,
            'csrf_token' => $this->csrfToken->generate(),
        ]);
    }

    public function boutiqueIndisponible(): void
    {
        $utilisateur = $this->session->get('utilisateur');

        $this->app->render('visiteur/boutique', [
            'title' => 'Boutique — My Memories',
            'utilisateur' => is_array($utilisateur) ? $utilisateur : null,
            'csrf_token' => $this->csrfToken->generate(),
            'catalogue_disponible' => false,
        ]);
    }
}