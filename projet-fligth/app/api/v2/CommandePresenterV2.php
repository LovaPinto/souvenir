<?php

declare(strict_types=1);

namespace App\api\v2;

class CommandePresenterV2
{
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],

            'client' => trim(
                ($commande['client_nom'] ?? '') . ' ' .
                ($commande['client_prenom'] ?? '')
            ),

            'montant' => [
                'valeur' => (int) $commande['montant_total'],
                'devise' => 'MGA'
            ],

            'statut' => $commande['statut'],

            'date_commande' => substr(
                $commande['date_commande'],
                0,
                10
            )
        ];
    }
}
