<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Categorie
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Afficher et rechercher les catégories (catégories globales, uniques)
    /**
     * @param string $filtre tous|avec|sans
     * @return array<int, array<string, mixed>>
     */
    public function getAll(
        string $recherche = '',
        string $filtre = 'tous',
        int $limite = 0,
        int $offset = 0
    ): array {
        $sql = "SELECT c.id, c.nom, c.date_creation,
                       COUNT(s.id) AS nombre_souvenirs
                FROM categorie c
                LEFT JOIN souvenir s
                    ON s.categorie_id = c.id
                    AND s.deleted_at IS NULL
                WHERE c.nom LIKE :recherche
                GROUP BY c.id, c.nom, c.date_creation";

        if ($filtre === 'avec') {
            $sql .= " HAVING COUNT(s.id) > 0";
        } elseif ($filtre === 'sans') {
            $sql .= " HAVING COUNT(s.id) = 0";
        }

        $sql .= " ORDER BY c.nom ASC";

        if ($limite > 0) {
            $sql .= " LIMIT :limite OFFSET :offset";
        }

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(':recherche', '%' . $recherche . '%', PDO::PARAM_STR);

        if ($limite > 0) {
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Compter les catégories (avec recherche et filtre optionnels)
    /**
     * @param string $filtre tous|avec|sans
     */
    public function compter(string $recherche = '', string $filtre = 'tous'): int
    {
        $sql = "SELECT COUNT(*) FROM (
                    SELECT c.id
                    FROM categorie c
                    LEFT JOIN souvenir s
                        ON s.categorie_id = c.id
                        AND s.deleted_at IS NULL
                    WHERE c.nom LIKE :recherche
                    GROUP BY c.id";

        if ($filtre === 'avec') {
            $sql .= " HAVING COUNT(s.id) > 0";
        } elseif ($filtre === 'sans') {
            $sql .= " HAVING COUNT(s.id) = 0";
        }

        $sql .= ") AS filtrees";

    $sql = "SELECT
                c.id,
                c.nom,
                c.date_creation,
                COUNT(s.id) AS nombre_souvenirs
            FROM categorie c

        $stmt->execute([
            'recherche' => '%' . $recherche . '%'
        ]);

        return (int) $stmt->fetchColumn();
    }

    $sql .= " GROUP BY c.id, c.nom, c.date_creation
              ORDER BY c.nom ASC";

    $stmt = $this->db->prepare($sql);

    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    // Ajouter une catégorie
    public function ajouter(string $nom): bool
    {
        $sql = "INSERT INTO categorie (nom)
                VALUES (:nom)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'nom' => trim($nom)
        ]);
    }

    // Récupérer une catégorie par son ID
    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = "SELECT * FROM categorie
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id
        ]);

        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat ?: null;
    }

    // Modifier une catégorie
    public function modifier(int $id, string $nom): bool
    {
        $sql = "UPDATE categorie
                SET nom = :nom
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'nom' => trim($nom),
            'id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }

    // Supprimer une catégorie
    public function supprimer(int $id): bool
    {
        $sql = "DELETE FROM categorie
                WHERE id = :id
                AND NOT EXISTS (
                    SELECT 1 FROM souvenir
                    WHERE categorie_id = :categorie_id
                )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'categorie_id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }
}
