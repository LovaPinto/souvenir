<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $commande_id
 * @property string|null $statut_precedent
 * @property string $statut_nouveau
 * @property int|null $utilisateur_id
 * @property string $date_changement
 * @property string|null $commentaire
 * @property string $commande_reference
 * @property string $client_nom
 * @property string $client_prenom
 */
class HistoriqueCommande extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'historique_commande');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(
        string $recherche,
        string $statut,
        int $clientId,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->conditions($recherche, $statut, $clientId);

        $sql = 'SELECT h.id, h.commande_id, h.statut_precedent, h.statut_nouveau,
                       h.utilisateur_id, h.date_changement, h.commentaire,
                       c.reference AS commande_reference,
                       cl.nom AS client_nom,
                       cl.prenom AS client_prenom,
                       u.nom AS utilisateur_nom,
                       u.prenom AS utilisateur_prenom
                FROM historique_commande h
                INNER JOIN commande c ON c.id = h.commande_id
                INNER JOIN client cl ON cl.id = c.client_id
                LEFT JOIN utilisateur u ON u.id = h.utilisateur_id
                WHERE ' . $where . '
                ORDER BY h.date_changement DESC, h.id DESC
                LIMIT :limite OFFSET :offset';
        $params['limite'] = $limite;
        $params['offset'] = $offset;

        return $this->hydrateMany($this->query($sql, $params));
    }

    public function compter(string $recherche, string $statut, int $clientId): int
    {
        [$where, $params] = $this->conditions($recherche, $statut, $clientId);
        $sql = 'SELECT COUNT(*)
                FROM historique_commande h
                INNER JOIN commande c ON c.id = h.commande_id
                INNER JOIN client cl ON cl.id = c.client_id
                WHERE ' . $where;

        return (int) $this->execute($sql, $params)->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pourCommande(int $commandeId): array
    {
        $sql = 'SELECT h.id, h.commande_id, h.statut_precedent, h.statut_nouveau,
                       h.utilisateur_id, h.date_changement, h.commentaire,
                       u.nom AS utilisateur_nom,
                       u.prenom AS utilisateur_prenom
                FROM historique_commande h
                LEFT JOIN utilisateur u ON u.id = h.utilisateur_id
                WHERE h.commande_id = :commande_id
                ORDER BY h.date_changement ASC, h.id ASC';

        return $this->hydrateMany($this->query($sql, ['commande_id' => $commandeId]));
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function conditions(string $recherche, string $statut, int $clientId): array
    {
        $where = '1 = 1';
        $params = [];

        if ($recherche !== '') {
            $where .= ' AND (
                c.reference LIKE :recherche
                OR cl.nom LIKE :recherche
                OR cl.prenom LIKE :recherche
            )';
            $params['recherche'] = '%' . $recherche . '%';
        }

        if (in_array($statut, Commande::STATUTS, true)) {
            $where .= ' AND h.statut_nouveau = :statut';
            $params['statut'] = $statut;
        }

        if ($clientId > 0) {
            $where .= ' AND c.client_id = :client_id';
            $params['client_id'] = $clientId;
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
