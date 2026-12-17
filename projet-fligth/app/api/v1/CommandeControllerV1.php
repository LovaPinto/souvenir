<?php

declare(strict_types=1);

namespace App\api\v1;

use App\api\Reponse;
use App\Model\Commande;
use flight\Engine;
use flight\database\SimplePdo;

class CommandeControllerV1
{
    private Engine $app;
    private Commande $model;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->model = new Commande($db);
    }

    // GET /api/v1/commandes
    
    public function lister(): void
{
    $total = $this->model->compter('', '', 0);

    $commandes = $this->model->lister(
        '',
        '',
        0,
        'date_desc',
        max(1, $total),
        0
    );

    Reponse::ok(
        $this->app,
        array_map([$this, 'presenter'], $commandes)
    );
}
    
    
    

    // GET /api/v1/commandes/1
 public function lire(string $id): void
{
    $commande = $this->model->getById((int) $id);

    if ($commande === null) {
        Reponse::erreur(
            $this->app,
            'Commande introuvable',
            404
        );

        return;
    }

    Reponse::ok(
        $this->app,
        $this->presenter($commande)
    );
} 
    
 
    
    
    

    // Format JSON de la version 1
    private function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],

            'client' => trim(
                ($commande['client_nom'] ?? '') . ' ' .
                ($commande['client_prenom'] ?? '')
            ),

            'montant' => (int) $commande['montant_total'],

            'statut' => $commande['statut'],

            'date_cmd' => substr(
                $commande['date_commande'],
                0,
                10
            )
        ];
    }
}
