<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class UtilisateurModel
{
    /** Statuts considérés comme « actif » (compatibilité données historiques). */
    private const ACTIVE_STATUSES = "('actif', 'active')";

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
              AND u.status IN " . self::ACTIVE_STATUSES . "
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':email' => $email,
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($result) ? $result : false;
    }

    /**
     * Lister les utilisateurs inscrits actifs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActifs(): array
    {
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
            WHERE u.status IN " . self::ACTIVE_STATUSES . "
            ORDER BY u.id DESC
        ";

        $stmt = $this->db->query($sql);

        if ($stmt === false) {
            return [];
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Désactiver un utilisateur (soft delete).
     */
    public function desactiver(int $id): bool
    {
        $stmt = $this->db->prepare("
            UPDATE utilisateur
            SET status = 'inactif'
            WHERE id = :id AND status IN " . self::ACTIVE_STATUSES . "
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
