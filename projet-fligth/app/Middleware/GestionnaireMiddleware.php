<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Model\UtilisateurModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class GestionnaireMiddleware
{
    private Engine $app;

    private SimplePdo $db;

    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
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

        if (!is_int($identifiant) || $identifiant <= 0) {
            $baseUrl = (string) $this->app->get('flight.base_url');
            $this->app->response()->header(
                'Location',
                rtrim($baseUrl, '/') . '/login'
            );
            $this->app->halt(302);
            return;
        }

        $statement = $this->db->prepare(
            'SELECT r.nom
             FROM utilisateur u
             INNER JOIN role r ON r.id = u.role_id
             WHERE u.id = :id
             LIMIT 1'
        );
        $statement->execute([':id' => $identifiant]);

        if ($statement->fetchColumn() !== UtilisateurModel::ROLE_GESTIONNAIRE) {
            $this->app->halt(403, 'Accès interdit.');
        }
    }
}
