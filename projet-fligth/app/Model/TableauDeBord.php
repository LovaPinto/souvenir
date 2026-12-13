<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use RuntimeException;

/**
 * Read-only, user-scoped dashboard queries.
 */
class TableauDeBord extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'souvenir');
    }

    /**
     * @return array{souvenirs: int, favoris: int, categories: int, commandes: int, commandes_en_cours: int}
     */
    public function statistiques(int $utilisateurId): array
    {
        $row = $this->query(
            'SELECT
                (SELECT COUNT(*) FROM souvenir
                 WHERE utilisateur_id = :souvenirs_user AND deleted_at IS NULL) AS souvenirs,
                (SELECT COUNT(*) FROM souvenir
                 WHERE utilisateur_id = :favoris_user AND deleted_at IS NULL
                   AND favori = 1) AS favoris,
                (SELECT COUNT(*) FROM categorie
                 WHERE utilisateur_id = :categories_user) AS categories,
                (SELECT COUNT(*) FROM commande
                 WHERE utilisateur_id = :commandes_user) AS commandes,
                (SELECT COUNT(*) FROM commande
                 WHERE utilisateur_id = :encours_user
                   AND statut IN (\'draft\', \'validated\')) AS commandes_en_cours',
            [
                'souvenirs_user' => $utilisateurId,
                'favoris_user' => $utilisateurId,
                'categories_user' => $utilisateurId,
                'commandes_user' => $utilisateurId,
                'encours_user' => $utilisateurId,
            ],
            null,
            true
        );
        if (!$row instanceof self || !$row->isHydrated()) {
            throw new RuntimeException('Les statistiques du tableau de bord sont indisponibles.');
        }

        $data = $row->getData();
        return [
            'souvenirs' => (int) $data['souvenirs'],
            'favoris' => (int) $data['favoris'],
            'categories' => (int) $data['categories'],
            'commandes' => (int) $data['commandes'],
            'commandes_en_cours' => (int) $data['commandes_en_cours'],
        ];
    }

    /**
     * @return array<int, array{id: int, nom: string, nombre_souvenirs: int}>
     */
    public function souvenirsParCategorie(int $utilisateurId): array
    {
        $rows = $this->query(
            'SELECT c.id, c.nom, COUNT(s.id) AS nombre_souvenirs
             FROM categorie c
             LEFT JOIN souvenir s
               ON s.categorie_id = c.id
              AND s.utilisateur_id = :souvenirs_user
              AND s.deleted_at IS NULL
             WHERE c.utilisateur_id = :categorie_user
             GROUP BY c.id, c.nom
             ORDER BY nombre_souvenirs DESC, c.nom COLLATE NOCASE ASC
             LIMIT 8',
            [
                'souvenirs_user' => $utilisateurId,
                'categorie_user' => $utilisateurId,
            ]
        );

        $categories = [];
        foreach ($this->hydrateRows($rows) as $row) {
            $categories[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'nombre_souvenirs' => (int) $row['nombre_souvenirs'],
            ];
        }

        return $categories;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function derniersSouvenirs(int $utilisateurId, int $limite = 5): array
    {
        return $this->hydrateRows($this->query(
            'SELECT s.id, s.titre, s.date_souvenir, s.lieu,
                    c.nom AS categorie_nom
             FROM souvenir s
             INNER JOIN categorie c
               ON c.id = s.categorie_id
              AND c.utilisateur_id = s.utilisateur_id
             WHERE s.utilisateur_id = :utilisateur_id
               AND s.deleted_at IS NULL
             ORDER BY s.date_souvenir DESC, s.id DESC
             LIMIT :limite',
            ['utilisateur_id' => $utilisateurId, 'limite' => $limite]
        ));
    }

    /**
     * @param mixed $rows
     * @return array<int, array<string, mixed>>
     */
    private function hydrateRows($rows): array
    {
        if ($rows instanceof ActiveRecord) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $result[] = $row->getData();
            }
        }

        return $result;
    }
}
