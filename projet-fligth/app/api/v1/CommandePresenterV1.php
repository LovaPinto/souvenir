<?php

declare(strict_types=1);

namespace App\api\v1;

class CommandePresenterV1
{
    public static function presenter(array $commande): array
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
