<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $produit_id
 * @property string $type
 * @property int $quantite
 * @property int $stock_avant
 * @property int $stock_apres
 * @property string|null $motif
 * @property int|null $commande_id
 * @property int|null $utilisateur_id
 * @property string $date_mouvement
 * @property string $produit_nom
 */
class StockMouvement extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'stock_mouvement');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(
        string $recherche,
        int $produitId,
        string $type,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->conditions($recherche, $produitId, $type);

        $sql = 'SELECT m.id, m.produit_id, m.type, m.quantite,
                       m.stock_avant, m.stock_apres, m.motif,
                       m.commande_id, m.utilisateur_id, m.date_mouvement,
                       p.nom AS produit_nom,
                       c.reference AS commande_reference,
                       u.nom AS utilisateur_nom,
                       u.prenom AS utilisateur_prenom
                FROM stock_mouvement m
                INNER JOIN produit p ON p.id = m.produit_id
                LEFT JOIN commande c ON c.id = m.commande_id
                LEFT JOIN utilisateur u ON u.id = m.utilisateur_id
                WHERE ' . $where . '
                ORDER BY m.date_mouvement DESC, m.id DESC
                LIMIT :limite OFFSET :offset';
        $params['limite'] = $limite;
        $params['offset'] = $offset;

        return $this->hydrateMany($this->query($sql, $params));
    }

    public function compter(string $recherche, int $produitId, string $type): int
    {
        [$where, $params] = $this->conditions($recherche, $produitId, $type);
        $sql = 'SELECT COUNT(*)
                FROM stock_mouvement m
                INNER JOIN produit p ON p.id = m.produit_id
                WHERE ' . $where;

        return (int) $this->execute($sql, $params)->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pourProduit(int $produitId, int $limite = 50): array
    {
        return $this->lister('', $produitId, '', $limite, 0);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function conditions(string $recherche, int $produitId, string $type): array
    {
        $where = '1 = 1';
        $params = [];

        if ($recherche !== '') {
            $where .= ' AND (
                p.nom LIKE :recherche
                OR m.motif LIKE :recherche
            )';
            $params['recherche'] = '%' . $recherche . '%';
        }

        if ($produitId > 0) {
            $where .= ' AND m.produit_id = :produit_id';
            $params['produit_id'] = $produitId;
        }

        if ($type === 'entree' || $type === 'sortie') {
            $where .= ' AND m.type = :type';
            $params['type'] = $type;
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

        $mouvements = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $mouvements[] = $row->getData();
            }
        }

        return $mouvements;
    }
}
