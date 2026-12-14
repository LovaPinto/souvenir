<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Souvenir
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // LISTE, RECHERCHE, FILTRE ET TRI
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(
    int $utilisateurId,
    string $recherche = '',
    int $categorieId = 0,
    string $tri = 'recent',
    int $limite = 5,
    int $offset = 0,
    bool $favorisSeulement = false
): array {

    $sql = "SELECT s.*, c.nom AS categorie_nom
            FROM souvenir s
            JOIN categorie c
                ON c.id = s.categorie_id
            WHERE s.utilisateur_id = :utilisateur_id
            AND s.deleted_at IS NULL";

    $params = [
        'utilisateur_id' => $utilisateurId
    ];

    $recherche = trim($recherche);

    if ($recherche !== '') {

        $mot = '%' . $recherche . '%';

        $sql .= " AND (
            s.titre LIKE :titre
            OR s.description LIKE :description
            OR s.lieu LIKE :lieu
            OR c.nom LIKE :categorie
            OR s.date_souvenir LIKE :date
        )";

        $params['titre'] = $mot;
        $params['description'] = $mot;
        $params['lieu'] = $mot;
        $params['categorie'] = $mot;
        $params['date'] = $mot;
    }

    if ($categorieId > 0) {
        $sql .= " AND s.categorie_id = :categorie_id";
        $params['categorie_id'] = $categorieId;
    }

    if ($favorisSeulement) {
        $sql .= " AND s.favori = 1";
    }

    if ($tri === 'ancien') {
        $sql .= " ORDER BY s.date_souvenir ASC, s.id ASC";
    } elseif ($tri === 'titre') {
        $sql .= " ORDER BY s.titre ASC, s.id ASC";
    } else {
        $sql .= " ORDER BY s.date_souvenir DESC, s.id DESC";
    }

    $sql .= " LIMIT :limite OFFSET :offset";

    $stmt = $this->db->prepare($sql);

    foreach ($params as $cle => $valeur) {
        $stmt->bindValue(
            ':' . $cle,
            $valeur,
            is_int($valeur)
                ? PDO::PARAM_INT
                : PDO::PARAM_STR
        );
    }

    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


public function compter(
    int $utilisateurId,
    string $recherche = '',
    int $categorieId = 0,
    bool $favorisSeulement = false
): int {

    $sql = "SELECT COUNT(*)
            FROM souvenir s
            JOIN categorie c
                ON c.id = s.categorie_id
            WHERE s.utilisateur_id = :utilisateur_id
            AND s.deleted_at IS NULL";

    $params = [
        'utilisateur_id' => $utilisateurId
    ];

    $recherche = trim($recherche);

    if ($recherche !== '') {

        $mot = '%' . $recherche . '%';

        $sql .= " AND (
            s.titre LIKE :titre
            OR s.description LIKE :description
            OR s.lieu LIKE :lieu
            OR c.nom LIKE :categorie
            OR s.date_souvenir LIKE :date
        )";

        $params['titre'] = $mot;
        $params['description'] = $mot;
        $params['lieu'] = $mot;
        $params['categorie'] = $mot;
        $params['date'] = $mot;
    }

    if ($categorieId > 0) {
        $sql .= " AND s.categorie_id = :categorie_id";
        $params['categorie_id'] = $categorieId;
    }

    if ($favorisSeulement) {
        $sql .= " AND s.favori = 1";
    }

    $stmt = $this->db->prepare($sql);

    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}
    // COMPTER TOUS LES SOUVENIRS (hors corbeille)
    public function compterTous(?int $utilisateurId): int
    {
        $sql = 'SELECT COUNT(*)
                FROM souvenir
                WHERE deleted_at IS NULL';
        $params = [];

        if ($utilisateurId !== null) {
            $sql .= ' AND utilisateur_id = :utilisateur_id';
            $params['utilisateur_id'] = $utilisateurId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    // COMPTER LES SOUVENIRS FAVORIS
    public function compterFavoris(?int $utilisateurId): int
    {
        $sql = 'SELECT COUNT(*)
                FROM souvenir
                WHERE favori = 1
                AND deleted_at IS NULL';
        $params = [];

        if ($utilisateurId !== null) {
            $sql .= ' AND utilisateur_id = :utilisateur_id';
            $params['utilisateur_id'] = $utilisateurId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    // NOMBRE DE SOUVENIRS PAR CATEGORIE (pour le tableau de bord)
    /**
     * @return array<int, array<string, mixed>>
     */
    public function compterParCategorie(?int $utilisateurId): array
    {
        $sql = "SELECT c.nom AS categorie_nom, COUNT(s.id) AS nombre
                FROM categorie c
                LEFT JOIN souvenir s
                    ON s.categorie_id = c.id
                    AND s.deleted_at IS NULL
                ";
        $params = [];

        if ($utilisateurId !== null) {
            $sql .= ' AND s.utilisateur_id = :utilisateur_id';
            $params['utilisateur_id'] = $utilisateurId;
        }

        $sql .= " GROUP BY c.id, c.nom
                HAVING COUNT(s.id) > 0
                ORDER BY nombre DESC, c.nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // DERNIERS SOUVENIRS
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDerniers(?int $utilisateurId, int $limite = 5): array
    {
        $sql = "SELECT s.titre, s.date_souvenir, c.nom AS categorie_nom
                FROM souvenir s
                JOIN categorie c
                    ON c.id = s.categorie_id
                WHERE s.deleted_at IS NULL";

        if ($utilisateurId !== null) {
            $sql .= ' AND s.utilisateur_id = :utilisateur_id';
        }

        $sql .= ' ORDER BY s.date_souvenir DESC, s.id DESC LIMIT :limite';

        $stmt = $this->db->prepare($sql);
        if ($utilisateurId !== null) {
            $stmt->bindValue(':utilisateur_id', $utilisateurId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // RECUPERER UN SOUVENIR
    /**
     * @return array<string, mixed>|null
     */
    public function getById(
        int $id,
        int $utilisateurId
    ): ?array {

        $sql = "SELECT s.*, c.nom AS categorie_nom
                FROM souvenir s
                JOIN categorie c
                    ON c.id = s.categorie_id
                WHERE s.id = :id
                AND s.utilisateur_id = :utilisateur_id
                AND s.deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'utilisateur_id' => $utilisateurId
        ]);

        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat ?: null;
    }

    /**
     * @return array<int, array{id: int, titre: string, date_souvenir: string}>
     */
    public function optionsPourUtilisateur(int $utilisateurId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, titre, date_souvenir
             FROM souvenir
             WHERE utilisateur_id = :utilisateur_id
               AND deleted_at IS NULL
             ORDER BY date_souvenir DESC, id DESC'
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        $options = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $options[] = [
                'id' => (int) $row['id'],
                'titre' => (string) $row['titre'],
                'date_souvenir' => (string) $row['date_souvenir'],
            ];
        }

        return $options;
    }

    // AJOUTER UN SOUVENIR
    public function ajouter(
        string $titre,
        string $description,
        string $lieu,
        string $dateSouvenir,
        int $categorieId,
        int $utilisateurId
    ): bool {

        $sql = "INSERT INTO souvenir (
                    titre,
                    description,
                    lieu,
                    date_souvenir,
                    categorie_id,
                    utilisateur_id
                )
                VALUES (
                    :titre,
                    :description,
                    :lieu,
                    :date_souvenir,
                    :categorie_id,
                    :utilisateur_id
                )";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'titre' => $titre,
            'description' => $description,
            'lieu' => $lieu,
            'date_souvenir' => $dateSouvenir,
            'categorie_id' => $categorieId,
            'utilisateur_id' => $utilisateurId
        ]);
    }

    // MODIFIER UN SOUVENIR
    public function modifier(
        int $id,
        string $titre,
        string $description,
        string $lieu,
        string $dateSouvenir,
        int $categorieId,
        int $utilisateurId
    ): bool {

        $sql = "UPDATE souvenir
                SET titre = :titre,
                    description = :description,
                    lieu = :lieu,
                    date_souvenir = :date_souvenir,
                    categorie_id = :categorie_id,
                    date_modification = CURRENT_TIMESTAMP
                WHERE id = :id
                AND utilisateur_id = :utilisateur_id
                AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'titre' => $titre,
            'description' => $description,
            'lieu' => $lieu,
            'date_souvenir' => $dateSouvenir,
            'categorie_id' => $categorieId,
            'utilisateur_id' => $utilisateurId
        ]);

        return $stmt->rowCount() > 0;
    }

    // PLACER DANS LA CORBEILLE
    public function supprimer(
        int $id,
        int $utilisateurId
    ): bool {

        $sql = "UPDATE souvenir
                SET deleted_at = CURRENT_TIMESTAMP
                WHERE id = :id
                AND utilisateur_id = :utilisateur_id
                AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'utilisateur_id' => $utilisateurId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCorbeille(
        int $utilisateurId,
        string $recherche = '',
        int $limite = 5,
        int $offset = 0
    ): array {
        $sql = "SELECT s.*, c.nom AS categorie_nom
                FROM souvenir s
                JOIN categorie c
                    ON c.id = s.categorie_id
                WHERE s.utilisateur_id = :utilisateur_id
                AND s.deleted_at IS NOT NULL";

        $params = ['utilisateur_id' => $utilisateurId];
        $recherche = trim($recherche);

        if ($recherche !== '') {
            $mot = '%' . $recherche . '%';
            $sql .= " AND (
                s.titre LIKE :titre
                OR s.description LIKE :description
                OR s.lieu LIKE :lieu
                OR c.nom LIKE :categorie
                OR s.date_souvenir LIKE :date
            )";
            $params['titre'] = $mot;
            $params['description'] = $mot;
            $params['lieu'] = $mot;
            $params['categorie'] = $mot;
            $params['date'] = $mot;
        }

        $sql .= ' ORDER BY s.deleted_at DESC, s.id DESC LIMIT :limite OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $cle => $valeur) {
            $stmt->bindValue(
                ':' . $cle,
                $valeur,
                is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compterCorbeille(
        int $utilisateurId,
        string $recherche = ''
    ): int {
        $sql = "SELECT COUNT(*)
                FROM souvenir s
                JOIN categorie c
                    ON c.id = s.categorie_id
                WHERE s.utilisateur_id = :utilisateur_id
                AND s.deleted_at IS NOT NULL";

        $params = ['utilisateur_id' => $utilisateurId];
        $recherche = trim($recherche);

        if ($recherche !== '') {
            $mot = '%' . $recherche . '%';
            $sql .= " AND (
                s.titre LIKE :titre
                OR s.description LIKE :description
                OR s.lieu LIKE :lieu
                OR c.nom LIKE :categorie
                OR s.date_souvenir LIKE :date
            )";
            $params['titre'] = $mot;
            $params['description'] = $mot;
            $params['lieu'] = $mot;
            $params['categorie'] = $mot;
            $params['date'] = $mot;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, mixed>|null */
    public function getCorbeilleById(
        int $id,
        int $utilisateurId
    ): ?array {
        $sql = "SELECT s.*, c.nom AS categorie_nom
                FROM souvenir s
                JOIN categorie c
                    ON c.id = s.categorie_id
                WHERE s.id = :id
                AND s.utilisateur_id = :utilisateur_id
                AND s.deleted_at IS NOT NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'utilisateur_id' => $utilisateurId,
        ]);
        $souvenir = $stmt->fetch(PDO::FETCH_ASSOC);

        return $souvenir ?: null;
    }

    public function restaurer(int $id, int $utilisateurId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE souvenir
             SET deleted_at = NULL
             WHERE id = :id
             AND utilisateur_id = :utilisateur_id
             AND deleted_at IS NOT NULL'
        );
        $stmt->execute([
            'id' => $id,
            'utilisateur_id' => $utilisateurId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function supprimerDefinitivement(
        int $id,
        int $utilisateurId
    ): bool {
        $stmt = $this->db->prepare(
            'DELETE FROM souvenir
             WHERE id = :id
             AND utilisateur_id = :utilisateur_id
             AND deleted_at IS NOT NULL'
        );
        $stmt->execute([
            'id' => $id,
            'utilisateur_id' => $utilisateurId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function viderCorbeille(int $utilisateurId): int
    {
        $stmt = $this->db->prepare(
            'DELETE FROM souvenir
             WHERE utilisateur_id = :utilisateur_id
             AND deleted_at IS NOT NULL'
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        return $stmt->rowCount();
    }

    // AJOUTER OU RETIRER DES FAVORIS
    public function basculerFavori(
        int $id,
        int $utilisateurId
    ): bool {

        $sql = "UPDATE souvenir
                SET favori = CASE
                    WHEN favori = 1 THEN 0
                    ELSE 1
                END
                WHERE id = :id
                AND utilisateur_id = :utilisateur_id
                AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
            'utilisateur_id' => $utilisateurId
        ]);

        return $stmt->rowCount() > 0;
    }
}