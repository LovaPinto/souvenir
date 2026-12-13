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
            WHERE email = :email COLLATE NOCASE
        ");

        $stmt->execute([
            ':email' => $email,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function emailExistePourAutre(string $email, int $utilisateurId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM utilisateur
             WHERE email = :email COLLATE NOCASE AND id <> :id'
        );
        $stmt->execute([
            ':email' => $email,
            ':id' => $utilisateurId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return array<string, mixed>|false
     */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("
            SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.adresse,
                   u.ville, u.notifications_email, u.langue,
                   u.created_at, COALESCE(r.nom, 'USER') AS role
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.role_id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($result) ? $result : false;
    }

    /**
     * @throws DomainException When the e-mail belongs to another account
     */
    public function modifierProfil(
        int $id,
        string $nom,
        string $prenom,
        string $email,
        ?string $telephone,
        ?string $adresse,
        ?string $ville
    ): void {
        if ($id <= 0) {
            throw new DomainException('Compte utilisateur invalide.');
        }

        $nom = trim($nom);
        $prenom = trim($prenom);
        $email = strtolower(trim($email));
        if ($nom === '' || strlen($nom) > 100 || $prenom === '' || strlen($prenom) > 100) {
            throw new DomainException('Le nom et le prénom sont obligatoires.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Adresse e-mail invalide.');
        }
        if (strlen($email) > 254) {
            throw new DomainException('Adresse e-mail trop longue.');
        }
        if ($this->emailExistePourAutre($email, $id)) {
            throw new DomainException('Cette adresse e-mail est déjà utilisée.');
        }
        if (!is_array($this->findById($id))) {
            throw new DomainException('Compte utilisateur introuvable.');
        }

        $statement = $this->db->prepare(
            'UPDATE utilisateur
             SET nom = :nom,
                 prenom = :prenom,
                 email = :email,
                 telephone = :telephone,
                 adresse = :adresse,
                 ville = :ville
             WHERE id = :id'
        );
        $statement->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':email' => $email,
            ':telephone' => $this->optional($telephone),
            ':adresse' => $this->optional($adresse),
            ':ville' => $this->optional($ville),
            ':id' => $id,
        ]);
    }

    public function enregistrerPreferences(
        int $id,
        bool $notificationsEmail,
        string $langue
    ): void {
        if ($id <= 0 || !is_array($this->findById($id))) {
            throw new DomainException('Compte utilisateur introuvable.');
        }

        $langues = ['fr', 'en', 'mg'];
        if (!in_array($langue, $langues, true)) {
            throw new DomainException('La langue sélectionnée est invalide.');
        }

        $statement = $this->db->prepare(
            'UPDATE utilisateur
             SET notifications_email = :notifications, langue = :langue
             WHERE id = :id'
        );
        $statement->execute([
            ':notifications' => $notificationsEmail ? 1 : 0,
            ':langue' => $langue,
            ':id' => $id,
        ]);
    }

    /**
     * @throws DomainException When the old password is wrong or the new one is invalid
     */
    public function changerMotDePasse(
        int $id,
        string $ancienMotDePasse,
        string $nouveauMotDePasse,
        string $confirmation
    ): void {
        if ($id <= 0) {
            throw new DomainException('Compte utilisateur introuvable.');
        }
        if (strlen($nouveauMotDePasse) < 8) {
            throw new DomainException('Le nouveau mot de passe doit contenir au moins 8 caractères.');
        }
        if ($nouveauMotDePasse !== $confirmation) {
            throw new DomainException('Les nouveaux mots de passe ne correspondent pas.');
        }

        $statement = $this->db->prepare(
            'SELECT mot_de_passe FROM utilisateur WHERE id = :id'
        );
        $statement->execute([':id' => $id]);
        $hash = $statement->fetchColumn();

        if (!is_string($hash) || !password_verify($ancienMotDePasse, $hash)) {
            throw new DomainException('L’ancien mot de passe est incorrect.');
        }

        $update = $this->db->prepare(
            'UPDATE utilisateur SET mot_de_passe = :mot_de_passe WHERE id = :id'
        );
        $update->execute([
            ':mot_de_passe' => password_hash($nouveauMotDePasse, PASSWORD_DEFAULT),
            ':id' => $id,
        ]);
    }

    private function optional(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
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
