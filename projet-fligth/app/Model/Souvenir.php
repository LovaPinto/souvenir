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
                AND c.utilisateur_id = s.utilisateur_id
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
                AND c.utilisateur_id = s.utilisateur_id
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
    // RECUPERER UN SOUVENIR
    public function getById(
        int $id,
        int $utilisateurId
    ): ?array {

        $sql = "SELECT s.*, c.nom AS categorie_nom
                FROM souvenir s
                JOIN categorie c
                    ON c.id = s.categorie_id
                    AND c.utilisateur_id = s.utilisateur_id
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

    // SUPPRIMER DEFINITIVEMENT
    public function supprimer(
        int $id,
        int $utilisateurId
    ): bool {

        $sql = "DELETE FROM souvenir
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