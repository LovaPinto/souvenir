<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

<<<<<<< HEAD
/**
 * Garde d'accès : exige un utilisateur connecté en session.
 *
 * Tous les rôles (USER comme ADMIN) sont acceptés. Le contrôle de rôle
 * spécifique reste à la charge de l'action ou d'un middleware dédié.
 */
=======
>>>>>>> origin/Tsiky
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
<<<<<<< HEAD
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
=======
     */
    public function before(array $params): void
    {
        $utilisateur = $this->session->get('utilisateur');
        $identifiant = is_array($utilisateur)
            ? filter_var($utilisateur['id'] ?? null, FILTER_VALIDATE_INT)
            : false;

        if (is_int($identifiant) && $identifiant > 0) {
            return;
        }

        $baseUrl = (string) $this->app->get('flight.base_url');
        $loginUrl = rtrim($baseUrl, '/') . '/login';

        $this->app->response()->header('Location', $loginUrl);
        $this->app->halt(302);
>>>>>>> origin/Tsiky
    }
}
