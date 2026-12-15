<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class CommandeModel
{
    public static function lister(): array
    {
        $pdo = \Flight::db();
        $stmt = $pdo->query('SELECT * FROM commande ORDER BY id DESC');

        return $stmt === false ? [] : $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function lire(int $id): ?array
    {
        $pdo = \Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM commande WHERE id = ?');
        $stmt->execute([$id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($commande) ? $commande : null;
    }

    public static function creer(array $data): int
    {
        $pdo = \Flight::db();
        $stmt = $pdo->prepare(
            'INSERT INTO commande (
                reference, client_id, utilisateur_id, date_commande,
                date_modification, montant_total, statut, adresse_livraison
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['reference'] ?? null,
            $data['client_id'] ?? null,
            $data['utilisateur_id'] ?? null,
            $data['date_commande'] ?? null,
            $data['date_modification'] ?? null,
            $data['montant_total'] ?? 0,
            $data['statut'] ?? 'draft',
            $data['adresse_livraison'] ?? null,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        $pdo = \Flight::db();
        $stmt = $pdo->prepare(
            'UPDATE commande
             SET reference = ?, client_id = ?, utilisateur_id = ?, date_commande = ?,
                 date_modification = ?, montant_total = ?, statut = ?, adresse_livraison = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['reference'] ?? null,
            $data['client_id'] ?? null,
            $data['utilisateur_id'] ?? null,
            $data['date_commande'] ?? null,
            $data['date_modification'] ?? null,
            $data['montant_total'] ?? 0,
            $data['statut'] ?? 'draft',
            $data['adresse_livraison'] ?? null,
            $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        $pdo = \Flight::db();
        $stmt = $pdo->prepare('DELETE FROM commande WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }
}
