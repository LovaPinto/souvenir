<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        \Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $commande = CommandeModel::lire($id);
        if ($commande === null) {
            \Flight::json(['error' => 'Commande introuvable'], 404);
            return;
        }

        \Flight::json($commande);
    }

    public static function creer(): void
    {
        $data = \Flight::request()->data->getData();
        $id = CommandeModel::creer($data);
        \Flight::json(['id' => $id], 201);
    }
}