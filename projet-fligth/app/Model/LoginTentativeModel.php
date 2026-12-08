<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class LoginTentativeModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Enregistrer une tentative de connexion échouée.
     */
    public function enregistrerTentative(string $email, string $ip): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO login_tentatives (email, adresse_ip, succes)
            VALUES (:email, :ip, 0)
        ");

        $stmt->execute([
            ':email' => $email,
            ':ip' => $ip,
        ]);
    }

    /**
     * Vérifier si l'utilisateur a dépassé la limite de tentatives.
     */
    public function tropDeTentatives(string $email, string $ip): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM login_tentatives
            WHERE email = :email
              AND adresse_ip = :ip
              AND succes = 0
              AND date_tentative >= datetime('now', '-15 minutes')
        ");

        $stmt->execute([
            ':email' => $email,
            ':ip' => $ip,
        ]);

        return (int) $stmt->fetchColumn() >= 5;
    }

    /**
     * Supprimer les tentatives après une connexion réussie.
     */
    public function supprimerTentatives(string $email, string $ip): void
    {
        $stmt = $this->db->prepare("
            DELETE FROM login_tentatives
            WHERE email = :email AND adresse_ip = :ip
        ");

        $stmt->execute([
            ':email' => $email,
            ':ip' => $ip,
        ]);
    }
}
