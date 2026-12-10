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
     * @return array<int, array<string, mixed>>
     */
    public function getAll(string $recherche = ''): array
    {
        $sql = "SELECT c.id, c.nom, c.date_creation,
                       COUNT(s.id) AS nombre_souvenirs
                FROM categorie c
                LEFT JOIN souvenir s
                    ON s.categorie_id = c.id
                    AND s.deleted_at IS NULL
                WHERE c.nom LIKE :recherche
                GROUP BY c.id, c.nom, c.date_creation
                ORDER BY c.nom ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'recherche' => '%' . $recherche . '%'
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Compter les catégories
    public function compter(): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM categorie");

        $stmt->execute();

        return (int) $stmt->fetchColumn();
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
