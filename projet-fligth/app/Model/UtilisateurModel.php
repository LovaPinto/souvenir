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
     * Rechercher un utilisateur par email.
     *
     * @return array<string, mixed>|false
     */
    public function findByEmail(string $email): array|false
    {
        $sql = "
            SELECT id, nom, prenom, email, mot_de_passe
            FROM utilisateur
            WHERE email = :email
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':email' => $email,
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($result) ? $result : false;
    }
}
