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
            $sql .= ' HAVING COUNT(s.id) > 0';
        } elseif ($filtre === 'sans') {
            $sql .= ' HAVING COUNT(s.id) = 0';
        }

        $sql .= ' ORDER BY c.nom ASC';

        if ($limite > 0) {
            $sql .= ' LIMIT :limite OFFSET :offset';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':recherche', '%' . trim($recherche) . '%', PDO::PARAM_STR);

        if ($limite > 0) {
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compter les catégories avec les filtres de la liste.
     *
     * @param string $filtre tous|avec|sans
     */
    public function compter(
        string $recherche = '',
        string $filtre = 'tous'
    ): int {
        $sql = "SELECT COUNT(*) FROM (
                    SELECT c.id
                    FROM categorie c
                    LEFT JOIN souvenir s
                        ON s.categorie_id = c.id
                        AND s.deleted_at IS NULL
                    WHERE c.nom LIKE :recherche
                    GROUP BY c.id";

        if ($filtre === 'avec') {
            $sql .= ' HAVING COUNT(s.id) > 0';
        } elseif ($filtre === 'sans') {
            $sql .= ' HAVING COUNT(s.id) = 0';
        }

        $sql .= ') AS filtrees';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':recherche' => '%' . trim($recherche) . '%',
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function ajouter(string $nom): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categorie (nom) VALUES (:nom)'
        );

        return $stmt->execute([
            ':nom' => trim($nom),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM categorie WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat ?: null;
    }

    public function modifier(int $id, string $nom): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE categorie
             SET nom = :nom
             WHERE id = :id'
        );
        $stmt->execute([
            ':nom' => trim($nom),
            ':id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM categorie
             WHERE id = :id
                AND NOT EXISTS (
                    SELECT 1 FROM souvenir
                    WHERE categorie_id = :categorie_id
                )'
        );
        $stmt->execute([
            ':id' => $id,
            ':categorie_id' => $id,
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
