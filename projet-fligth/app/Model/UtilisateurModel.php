<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use PDO;
use RuntimeException;

class UtilisateurModel
{
    public const ROLE_GESTIONNAIRE = 'GESTIONNAIRE';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Rechercher un utilisateur par email.
     *
     * @return array<string, mixed>|false
     */
    public function findByEmail(string $email): array|false
    {
        $sql = "
            SELECT u.id, u.nom, u.prenom, u.email, u.mot_de_passe,
                   COALESCE(r.nom, 'USER') AS role
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.role_id
            WHERE u.email = :email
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

    public function roleExiste(string $nom): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM role WHERE nom = :nom'
        );
        $statement->execute([':nom' => $nom]);

        return (int) $statement->fetchColumn() > 0;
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
        $sql = "
            INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
            VALUES (
                :nom,
                :prenom,
                :email,
                :mot_de_passe,
                (SELECT id FROM role WHERE nom = 'USER' LIMIT 1)
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':email' => $email,
            ':mot_de_passe' => $motDePasseHash,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Create a new manager account without changing an existing account.
     *
     * @throws DomainException When the email is already in use
     * @throws RuntimeException When the manager role has not been migrated
     */
    public function creerGestionnaire(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHash
    ): int {
        if ($this->emailExiste($email)) {
            throw new DomainException('Cet e-mail est déjà utilisé.');
        }

        $roleStatement = $this->db->prepare(
            'SELECT id FROM role WHERE nom = :nom LIMIT 1'
        );
        $roleStatement->execute([':nom' => self::ROLE_GESTIONNAIRE]);
        $roleId = $roleStatement->fetchColumn();

        if ($roleId === false) {
            throw new RuntimeException(
                'Le rôle GESTIONNAIRE est absent. Appliquez d’abord les migrations.'
            );
        }

        $statement = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
             VALUES (:nom, :prenom, :email, :mot_de_passe, :role_id)'
        );
        $statement->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':email' => $email,
            ':mot_de_passe' => $motDePasseHash,
            ':role_id' => (int) $roleId,
        ]);

        return (int) $this->db->lastInsertId();
    }
}
