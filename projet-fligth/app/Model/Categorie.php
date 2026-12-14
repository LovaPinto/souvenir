<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Categorie
{
    private PDO $db;

    private ?bool $hasUtilisateurIdColumn = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Afficher et rechercher les catégories
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(
    int $utilisateurId,
    string $recherche = ''
): array {

    $sql = "SELECT
                c.id,
                c.nom,
                c.date_creation,
                COUNT(s.id) AS nombre_souvenirs
            FROM categorie c

            LEFT JOIN souvenir s
                ON s.categorie_id = c.id
                AND s.utilisateur_id = :utilisateur_id
                AND s.deleted_at IS NULL

            WHERE 1 = 1";

    $params = [
        'utilisateur_id' => $utilisateurId
    ];

    $recherche = trim($recherche);

    if ($recherche !== '') {

        $sql .= " AND c.nom LIKE :recherche";

        $params['recherche'] = '%' . $recherche . '%';
    }

    $sql .= " GROUP BY c.id, c.nom, c.date_creation
              ORDER BY c.nom ASC";

    $stmt = $this->db->prepare($sql);

    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    // Ajouter une catégorie
    public function ajouter(
        string $nom,
        int $utilisateurId
    ): bool {

        if ($this->hasUtilisateurIdColumn()) {
            $sql = 'INSERT INTO categorie (nom, utilisateur_id)
                    VALUES (:nom, :utilisateur_id)';
            $params = [
                'nom' => trim($nom),
                'utilisateur_id' => $utilisateurId,
            ];
        } else {
            $sql = 'INSERT INTO categorie (nom) VALUES (:nom)';
            $params = ['nom' => trim($nom)];
        }

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    // Récupérer une catégorie par son ID
    /**
     * @return array<string, mixed>|null
     */
    public function getById(
        int $id,
        int $utilisateurId
    ): ?array {

        $sql = 'SELECT * FROM categorie WHERE id = :id';

        $stmt = $this->db->prepare($sql);

        $stmt->execute(['id' => $id]);

        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat ?: null;
    }

    // Modifier une catégorie
    public function modifier(
        int $id,
        string $nom,
        int $utilisateurId
    ): bool {

        $sql = "UPDATE categorie
                SET nom = :nom
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'nom' => trim($nom),
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    // Supprimer une catégorie
    public function supprimer(
        int $id,
        int $utilisateurId
    ): bool {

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

    private function hasUtilisateurIdColumn(): bool
    {
        if ($this->hasUtilisateurIdColumn !== null) {
            return $this->hasUtilisateurIdColumn;
        }

        $driver = (string) $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $statement = $this->db->query('PRAGMA table_info(categorie)');
            if ($statement === false) {
                throw new \RuntimeException('Impossible d’inspecter la table des catégories.');
            }

            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $column) {
                if (($column['name'] ?? null) === 'utilisateur_id') {
                    return $this->hasUtilisateurIdColumn = true;
                }
            }

            return $this->hasUtilisateurIdColumn = false;
        }

        if ($driver === 'mysql') {
            $statement = $this->db->prepare(
                'SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE()
                   AND table_name = :table
                   AND column_name = :column'
            );
            $statement->execute([
                'table' => 'categorie',
                'column' => 'utilisateur_id',
            ]);

            return $this->hasUtilisateurIdColumn = (int) $statement->fetchColumn() > 0;
        }

        throw new \RuntimeException('Pilote de base de données non pris en charge.');
    }
}
