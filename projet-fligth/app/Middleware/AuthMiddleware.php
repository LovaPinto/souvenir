<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

/**
 * Garde d'accès : exige un utilisateur connecté en session.
 *
 * Tous les rôles (USER comme ADMIN) sont acceptés. Le contrôle de rôle
 * spécifique reste à la charge de l'action ou d'un middleware dédié.
 */
class AuthMiddleware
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

            // Empêche l'exécution de la route protégée
            return false;
        }

        return true;
    }

    private function baseUrl(): string
    {
        return (string) $this->app->get('flight.base_url');
    }
}
