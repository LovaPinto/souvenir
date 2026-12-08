<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

/**
 * Garde d'accès : exige un utilisateur connecté avec le rôle ADMIN.
 *
 * Non connecté → redirection vers la page de connexion.
 * Connecté mais non ADMIN → redirection vers son espace personnel.
 */
class AdminMiddleware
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

    /**
     * @param array<string,mixed> $params
     * @return bool false pour interrompre la requête (redirection déjà émise)
     */
    public function before(array $params): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            $this->app->redirect($this->baseUrl() . 'login');

            return false;
        }

        $role = strtoupper((string) ($utilisateur['role'] ?? ''));

        if ($role !== 'ADMIN') {
            $this->app->redirect($this->baseUrl() . 'dashboard');

            return false;
        }

        return true;
    }

    private function baseUrl(): string
    {
        return (string) $this->app->get('flight.base_url');
    }
}
