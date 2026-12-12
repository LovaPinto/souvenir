<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $produit_id
 * @property int|null $ancien_prix_ariary
 * @property int $nouveau_prix_ariary
 * @property int|null $utilisateur_id
 * @property string $date_changement
 * @property string|null $commentaire
 * @property string $produit_nom
 */
class ProduitPrixHistorique extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'produit_prix_historique');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(
        string $recherche,
        int $produitId,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->conditions($recherche, $produitId);

        $sql = 'SELECT h.id, h.produit_id, h.ancien_prix_ariary,
                       h.nouveau_prix_ariary, h.utilisateur_id,
                       h.date_changement, h.commentaire,
                       p.nom AS produit_nom,
                       u.nom AS utilisateur_nom,
                       u.prenom AS utilisateur_prenom
                FROM produit_prix_historique h
                INNER JOIN produit p ON p.id = h.produit_id
                LEFT JOIN utilisateur u ON u.id = h.utilisateur_id
                WHERE ' . $where . '
                ORDER BY h.date_changement DESC, h.id DESC
                LIMIT :limite OFFSET :offset';
        $params['limite'] = $limite;
        $params['offset'] = $offset;

        return $this->hydrateMany($this->query($sql, $params));
    }

    public function compter(string $recherche, int $produitId): int
    {
        [$where, $params] = $this->conditions($recherche, $produitId);
        $sql = 'SELECT COUNT(*)
                FROM produit_prix_historique h
                INNER JOIN produit p ON p.id = h.produit_id
                WHERE ' . $where;

        return (int) $this->execute($sql, $params)->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pourProduit(int $produitId, int $limite = 50): array
    {
        return $this->lister('', $produitId, $limite, 0);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function conditions(string $recherche, int $produitId): array
    {
        $where = '1 = 1';
        $params = [];

        if ($recherche !== '') {
            $where .= ' AND (p.nom LIKE :recherche OR h.commentaire LIKE :recherche)';
            $params['recherche'] = '%' . $recherche . '%';
        }

        if ($produitId > 0) {
            $where .= ' AND h.produit_id = :produit_id';
            $params['produit_id'] = $produitId;
        }

        return [$where, $params];
    }

    /**
     * @param mixed $rows
     * @return array<int, array<string, mixed>>
     */
    private function hydrateMany($rows): array
    {
        if ($rows instanceof ActiveRecord) {
            return [];
        }

        $historique = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $historique[] = $row->getData();
            }
        }

        return $historique;
    }
}
