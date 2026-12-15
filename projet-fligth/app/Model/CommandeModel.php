<?php

/**
 * @property int $id
 * @property string $reference
 * @property int $client_id
 * @property int $utilisateur_id
 * @property string $date_commande
 * @property string|null $date_modification
 * @property int $montant_total
 * @property string $statut
 * @property string $adresse_livraison
 * @property string $client_nom
 * @property string $client_prenom
 */

class CommandeModel
{
    public static function lister(): array
    {
        $pdo = Flight::db();
        return $pdo->query('SELECT * FROM commandes ORDER BY id')
                   ->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function trouver(int $id): ?array
    {
        // TODO : requête préparée, retourne null si absent
        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM commandes WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function creer(array $data): int
    {
    
        // TODO : INSERT, retourne l'id créé
        $pdo = Flight::db();
        $stmt = $pdo->prepare('INSERT INTO commandes (reference, client_id, utilisateur_id, date_commande, date_modification, montant_total, statut, adresse_livraison) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $data['reference'],
            $data['client_id'],
            $data['utilisateur_id'],
            $data['date_commande'],
            $data['date_modification'],
            $data['montant_total'],
            $data['statut'],
            $data['adresse_livraison']
        ]);
        return $pdo->lastInsertId();

    }

    public static function modifier(int $id, array $data): bool
    {
        // TODO : UPDATE, retourne false si aucune ligne modifiée
        $pdo = Flight::db();
        $stmt = $pdo->prepare('UPDATE commandes SET reference = ?, client_id = ?, utilisateur_id = ?, date_commande = ?, date_modification = ?, montant_total = ?, statut = ?, adresse_livraison = ? WHERE id = ?');
        $stmt->execute([
            $data['reference'],
            $data['client_id'],
            $data['utilisateur_id'],
            $data['date_commande'],
            $data['date_modification'],
            $data['montant_total'],
            $data['statut'],
            $data['adresse_livraison'],
            $id
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        // TODO : DELETE
        $pdo = Flight::db();
        $stmt = $pdo->prepare('DELETE FROM commandes WHERE id = ?');
        $stmt->execute([$id]);  
        return $stmt->rowCount() > 0;
    }
}
