<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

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
    }
}
