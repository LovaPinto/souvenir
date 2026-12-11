<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;

class GestionnaireController
{
    private const SECTIONS = [
        'clients' => 'Gestion des clients',
        'categories-produits' => 'Catégories de produits',
        'produits' => 'Gestion des produits',
        'prix' => 'Gestion des prix',
        'stocks' => 'Gestion des stocks',
        'commandes' => 'Gestion des commandes',
        'historique' => 'Historique',
        'profil' => 'Mon profil',
    ];

    private const MENU_ITEMS = [
        ['key' => 'dashboard', 'label' => 'Tableau de bord', 'path' => 'gestionnaire', 'icon' => '⌂'],
        ['key' => 'clients', 'label' => 'Gestion des clients', 'path' => 'gestionnaire/clients', 'icon' => '♙'],
        ['key' => 'categories-produits', 'label' => 'Catégories de produits', 'path' => 'gestionnaire/categories-produits', 'icon' => '▦'],
        ['key' => 'produits', 'label' => 'Gestion des produits', 'path' => 'gestionnaire/produits', 'icon' => '◈'],
        ['key' => 'prix', 'label' => 'Gestion des prix', 'path' => 'gestionnaire/prix', 'icon' => '₳'],
        ['key' => 'stocks', 'label' => 'Gestion des stocks', 'path' => 'gestionnaire/stocks', 'icon' => '▤'],
        ['key' => 'commandes', 'label' => 'Gestion des commandes', 'path' => 'gestionnaire/commandes', 'icon' => '▣'],
        ['key' => 'historique', 'label' => 'Historique', 'path' => 'gestionnaire/historique', 'icon' => '↻'],
        ['key' => 'profil', 'label' => 'Mon profil', 'path' => 'gestionnaire/profil', 'icon' => '●'],
    ];

    /**
     * @return array<int, array{key: string, label: string, path: string, icon: string}>
     */
    public static function menuItems(): array
    {
        return self::MENU_ITEMS;
    }

    private Engine $app;

    private Session $session;

    private CsrfToken $csrfToken;

    public function __construct(Engine $app, Session $session, CsrfToken $csrfToken)
    {
        $this->app = $app;
        $this->session = $session;
        $this->csrfToken = $csrfToken;
    }

    public function index(): void
    {
        $this->render('dashboard', 'Tableau de bord');
    }

    public function section(string $section): void
    {
        if (!isset(self::SECTIONS[$section])) {
            $this->app->halt(404, 'Page introuvable.');
            return;
        }

        $this->render($section, self::SECTIONS[$section]);
    }

    private function render(string $activeSection, string $title): void
    {
        $utilisateur = $this->session->get('utilisateur');

        $this->app->render(
            $activeSection === 'dashboard'
                ? 'gestionnaire/dashboard'
                : 'gestionnaire/section',
            [
                'title' => $title . ' — Espace gestionnaire',
                'heading' => $title,
                'active_section' => $activeSection,
                'menu_items' => self::MENU_ITEMS,
                'utilisateur' => is_array($utilisateur) ? $utilisateur : [],
                'csrf_token' => $this->csrfToken->generate(),
            ]
        );
    }
}
