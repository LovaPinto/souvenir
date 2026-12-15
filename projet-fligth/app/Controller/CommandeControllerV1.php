<?php
declare(strict_types=1);

namespace App\Controller;



class CommandeControllerV1
{
    //lister les commandes
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        Flight::json($liste);
    }
    //consulter une commande par son id
    public static function lire(int $id): void
    {
        $commande = CommandeModel::lire($id);
        if ($commande === null) {
            Flight::notFound();
            return;
        }
        Flight::json($commande);
    }

    public static function creer(): void
    {
        $data = Flight::request()->data->getData();
        $commande = CommandeModel::creer($data);
        Flight::json($commande, 201);
    }
}