<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use PDO;
use RuntimeException;

class UtilisateurModel
{
    /** Statuts considérés comme « actif » (compatibilité données historiques). */
    private const ACTIVE_STATUSES = "('actif', 'active')";

    public const ROLE_GESTIONNAIRE = 'GESTIONNAIRE';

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
                u.email_verified_at,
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
     * Lister les utilisateurs avec recherche, filtres et pagination.
     *
     * @param string $role   role name, or '' for every role
     * @param string $statut 'tous'|'actif'|'inactif'
     * @return array<int, array<string, mixed>>
     */
    public function rechercher(
        string $recherche = '',
        string $role = '',
        string $statut = 'tous',
        int $limite = 10,
        int $offset = 0
    ): array {
        [$where, $params] = $this->construireFiltres($recherche, $role, $statut);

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
            WHERE " . $where . "
            ORDER BY u.id DESC
            LIMIT :limite OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compter les utilisateurs correspondant à la recherche et aux filtres.
     *
     * @param string $role   role name, or '' for every role
     * @param string $statut 'tous'|'actif'|'inactif'
     */
    public function compterRecherche(
        string $recherche = '',
        string $role = '',
        string $statut = 'tous'
    ): int {
        [$where, $params] = $this->construireFiltres($recherche, $role, $statut);

        $sql = "
            SELECT COUNT(*)
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.role_id
            WHERE " . $where . "
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur, PDO::PARAM_STR);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Construire la clause WHERE et ses paramètres.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private function construireFiltres(
        string $recherche,
        string $role,
        string $statut
    ): array {
        $conditions = ['1 = 1'];
        $params = [];

        $recherche = trim($recherche);

        if ($recherche !== '') {
            $conditions[] = '(u.nom LIKE :recherche OR u.prenom LIKE :recherche OR u.email LIKE :recherche)';
            $params[':recherche'] = '%' . $recherche . '%';
        }

        $role = strtoupper($role);

        if ($role !== '') {
            $conditions[] = 'r.nom = :role';
            $params[':role'] = $role;
        }

        if ($statut === 'actif') {
            $conditions[] = 'u.status IN ' . self::ACTIVE_STATUSES;
        } elseif ($statut === 'inactif') {
            $conditions[] = 'u.status NOT IN ' . self::ACTIVE_STATUSES;
        }

        return [implode(' AND ', $conditions), $params];
    }

    /**
     * Trouver un utilisateur par son identifiant.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.email,
                u.role_id,
                u.status,
                u.email_verified_at,
                change_request.pending_email,
                r.nom AS role
            FROM utilisateur u
            LEFT JOIN email_change_requests change_request
              ON change_request.user_id = u.id
            LEFT JOIN role r ON r.id = u.role_id
            WHERE u.id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($result) ? $result : null;
    }

    /**
     * Vérifier si un email est déjà utilisé par un autre utilisateur.
     */
    public function emailExistePourAutre(string $email, int $id): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM utilisateur u
            WHERE (
                u.email = :email
                OR EXISTS (
                    SELECT 1 FROM email_change_requests change_request
                    WHERE change_request.user_id = u.id
                      AND change_request.pending_email = :email
                )
            )
              AND u.id <> :id
        ");

        $stmt->execute([
            ':email' => $email,
            ':id' => $id,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Mettre à jour un utilisateur.
     */
    public function mettreAJour(
        int $id,
        string $nom,
        string $prenom,
        string $role,
        string $status,
        ?string $motDePasseHash = null
    ): bool {
        $role = strtoupper($role);
        if (!$this->roleExiste($role)) {
            throw new \InvalidArgumentException('Rôle invalide.');
        }

        $status = strtolower(trim($status));
        if (!in_array($status, ['actif', 'inactif'], true)) {
            throw new \InvalidArgumentException('Statut invalide.');
        }

        $sql = "
            UPDATE utilisateur
            SET
                nom = :nom,
                prenom = :prenom,
                status = :status,
                role_id = (SELECT id FROM role WHERE nom = :role LIMIT 1)
        ";

        $params = [
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':status' => $status,
            ':role' => $role,
            ':id' => $id,
        ];

        if ($motDePasseHash !== null && $motDePasseHash !== '') {
            $sql .= ", mot_de_passe = :mot_de_passe";
            $params[':mot_de_passe'] = $motDePasseHash;
        }

        $sql .= " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    public function setPendingEmail(int $id, string $email): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO email_change_requests (user_id, pending_email, created_at)
             VALUES (:user_id, :pending_email, :created_at)
             ON CONFLICT(user_id) DO UPDATE SET
                pending_email = excluded.pending_email,
                created_at = excluded.created_at'
        );
        $stmt->execute([
            ':user_id' => $id,
            ':pending_email' => $email,
            ':created_at' => gmdate('Y-m-d H:i:s'),
        ]);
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
            FROM utilisateur u
            WHERE u.email = :email
               OR EXISTS (
                    SELECT 1 FROM email_change_requests change_request
                    WHERE change_request.user_id = u.id
                      AND change_request.pending_email = :email
               )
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
     * @return array<int, string>
     */
    public function getRoles(): array
    {
        $statement = $this->db->query('SELECT nom FROM role ORDER BY nom ASC');
        if ($statement === false) {
            throw new RuntimeException('Impossible de charger les rôles.');
        }

        $roles = [];
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $role) {
            if (!is_string($role)) {
                throw new RuntimeException('Un rôle en base de données est invalide.');
            }

            $roles[] = $role;
        }

        return $roles;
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
        if (!in_array($role, ['USER', 'ADMIN'], true) || !$this->roleExiste($role)) {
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
