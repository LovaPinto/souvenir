<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class UtilisateurModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Rechercher un utilisateur actif par email.
     *
     * @return array<string, mixed>|false
     */
    public function findByEmail(string $email): array|false
    {
        $sql = "
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.mot_de_passe,
                u.role_id,
                u.status,
                r.nom AS role
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.role_id
            WHERE u.email = :email
              AND LOWER(u.status) IN ('actif', 'active')
            LIMIT 1
        ";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            $stmt = $this->db->prepare("
                SELECT u.id, u.nom, u.prenom, u.email, u.mot_de_passe, u.role_id, r.nom AS role
                FROM utilisateur u
                LEFT JOIN role r ON r.id = u.role_id
                WHERE u.email = :email
                LIMIT 1
            ");
            $stmt->execute([':email' => $email]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($result)) {
                $result['status'] = 'actif';
            }
        }

        return is_array($result) ? $result : false;
    }

    /**
     * Lister les utilisateurs (filtrés par statut).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(string $status = 'actif'): array
    {
        $statuses = strtolower($status) === 'actif' ? ['actif', 'active'] : [$status];

        try {
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $sql = "
                SELECT
                    u.id,
                    u.nom,
                    u.prenom,
                    u.email,
                    u.status,
                    r.nom AS role
                FROM utilisateur u
                LEFT JOIN role r ON r.id = u.role_id
                WHERE LOWER(u.status) IN ($placeholders)
                ORDER BY u.id DESC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($statuses);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            $stmt = $this->db->query("
                SELECT u.id, u.nom, u.prenom, u.email, r.nom AS role
                FROM utilisateur u
                LEFT JOIN role r ON r.id = u.role_id
                ORDER BY u.id DESC
            ");
            if ($stmt === false) {
                return [];
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$row) {
                $row['status'] = 'actif';
            }
            return $rows;
        }
    }

    /**
     * Lister les utilisateurs inscrits actifs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActifs(): array
    {
        return $this->getAll('actif');
    }

    /**
     * Désactiver un utilisateur (soft delete).
     */
    public function desactiver(int $id): bool
    {
        $stmt = $this->db->prepare("
            UPDATE utilisateur
            SET status = 'inactif'
            WHERE id = :id AND LOWER(status) IN ('actif', 'active')
        ");

        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Vérifier si un email est déjà utilisé.
     */
    public function emailExiste(string $email): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM utilisateur
            WHERE email = :email
        ");

        $stmt->execute([
            ':email' => $email,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Créer un utilisateur avec le rôle USER par défaut.
     *
     * @return int Identifiant de l'utilisateur créé
     */
    public function creer(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHash
    ): int {
        return $this->creerAvecRole($nom, $prenom, $email, $motDePasseHash, 'USER');
    }

    /**
     * Créer un utilisateur avec un rôle explicite (USER ou ADMIN).
     *
     * @return int Identifiant de l'utilisateur créé
     */
    public function creerAvecRole(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHash,
        string $role
    ): int {
        $role = strtoupper($role);

        if (!in_array($role, ['USER', 'ADMIN'], true)) {
            throw new \InvalidArgumentException('Rôle invalide.');
        }

        $sql = "
            INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
            VALUES (
                :nom,
                :prenom,
                :email,
                :mot_de_passe,
                (SELECT id FROM role WHERE nom = :role LIMIT 1)
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':email' => $email,
            ':mot_de_passe' => $motDePasseHash,
            ':role' => $role,
        ]);

        return (int) $this->db->lastInsertId();
    }
}
