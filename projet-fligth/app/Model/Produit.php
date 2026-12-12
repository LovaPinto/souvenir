<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use flight\ActiveRecord;
use Throwable;

/**
 * @property int $id
 * @property string $nom
 * @property string $description
 * @property int $categorie_produit_id
 * @property int $prix_ariary
 * @property int $stock
 * @property string|null $image
 * @property int $disponible
 * @property int $actif
 * @property string $date_creation
 * @property string|null $date_modification
 * @property string|null $deleted_at
 * @property string $categorie_nom
 */
class Produit extends ActiveRecord
{
    public const SEUIL_STOCK_FAIBLE = 5;

    private const SORTS = [
        'nom_asc' => 'p.nom COLLATE NOCASE ASC',
        'nom_desc' => 'p.nom COLLATE NOCASE DESC',
        'prix_asc' => 'p.prix_ariary ASC',
        'prix_desc' => 'p.prix_ariary DESC',
        'stock_asc' => 'p.stock ASC',
        'stock_desc' => 'p.stock DESC',
        'date_desc' => 'p.date_creation DESC',
        'date_asc' => 'p.date_creation ASC',
    ];

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'produit');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(
        string $recherche,
        int $categorieId,
        string $disponibilite,
        string $actif,
        string $stockFiltre,
        string $tri,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->conditions(
            $recherche,
            $categorieId,
            $disponibilite,
            $actif,
            $stockFiltre
        );

        $orderBy = self::SORTS[$tri] ?? self::SORTS['nom_asc'];
        $sql = 'SELECT p.id, p.nom, p.description, p.categorie_produit_id,
                       p.prix_ariary, p.stock, p.image, p.disponible, p.actif,
                       p.date_creation, p.date_modification,
                       c.nom AS categorie_nom
                FROM produit p
                INNER JOIN categorie_produit c ON c.id = p.categorie_produit_id
                WHERE ' . $where . '
                ORDER BY ' . $orderBy . ', p.id ASC
                LIMIT :limite OFFSET :offset';
        $params['limite'] = $limite;
        $params['offset'] = $offset;

        return $this->hydrateMany($this->query($sql, $params));
    }

    public function compter(
        string $recherche,
        int $categorieId,
        string $disponibilite,
        string $actif,
        string $stockFiltre
    ): int {
        [$where, $params] = $this->conditions(
            $recherche,
            $categorieId,
            $disponibilite,
            $actif,
            $stockFiltre
        );
        $sql = 'SELECT COUNT(*)
                FROM produit p
                INNER JOIN categorie_produit c ON c.id = p.categorie_produit_id
                WHERE ' . $where;

        return (int) $this->execute($sql, $params)->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT p.id, p.nom, p.description, p.categorie_produit_id,
                       p.prix_ariary, p.stock, p.image, p.disponible, p.actif,
                       p.date_creation, p.date_modification, p.deleted_at,
                       c.nom AS categorie_nom
                FROM produit p
                INNER JOIN categorie_produit c ON c.id = p.categorie_produit_id
                WHERE p.id = :id AND p.deleted_at IS NULL';
        $produit = $this->query($sql, ['id' => $id], null, true);

        if (!$produit instanceof self || !$produit->isHydrated()) {
            return null;
        }

        return $produit->getData();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function optionsPourCommande(): array
    {
        $rows = $this->query(
            'SELECT p.id, p.nom, p.prix_ariary, p.stock,
                    c.nom AS categorie_nom
             FROM produit p
             INNER JOIN categorie_produit c ON c.id = p.categorie_produit_id
             WHERE p.deleted_at IS NULL
               AND p.actif = 1
               AND p.disponible = 1
             ORDER BY p.nom COLLATE NOCASE ASC'
        );

        return $this->hydrateMany($rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function optionsGestion(): array
    {
        $rows = $this->query(
            'SELECT p.id, p.nom, p.prix_ariary, p.stock, p.actif, p.disponible,
                    c.nom AS categorie_nom
             FROM produit p
             INNER JOIN categorie_produit c ON c.id = p.categorie_produit_id
             WHERE p.deleted_at IS NULL
             ORDER BY p.nom COLLATE NOCASE ASC'
        );

        return $this->hydrateMany($rows);
    }

    public function ajouter(
        string $nom,
        string $description,
        int $categorieId,
        int $prix,
        int $stockInitial,
        ?string $image,
        bool $disponible,
        int $utilisateurId
    ): int {
        if ($prix <= 0) {
            throw new DomainException('Le prix doit être supérieur à zéro.');
        }
        if ($stockInitial < 0) {
            throw new DomainException('Le stock initial ne peut pas être négatif.');
        }

        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $produit = new self($this->databaseConnection);
            $produit->copyFrom([
                'nom' => trim($nom),
                'description' => trim($description),
                'categorie_produit_id' => $categorieId,
                'prix_ariary' => $prix,
                'stock' => $stockInitial,
                'image' => $image,
                'disponible' => $disponible ? 1 : 0,
                'actif' => 1,
            ]);
            $produit->insert();
            $produitId = (int) $produit->id;

            $this->enregistrerPrix(
                $produitId,
                null,
                $prix,
                $utilisateurId,
                'Prix initial'
            );

            if ($stockInitial > 0) {
                $this->enregistrerMouvement(
                    $produitId,
                    'entree',
                    $stockInitial,
                    0,
                    $stockInitial,
                    'Stock initial',
                    null,
                    $utilisateurId
                );
            }

            $connection->commit();

            return $produitId;
        } catch (Throwable $exception) {
            try {
                $connection->rollback();
            } catch (Throwable $rollbackException) {
                unset($rollbackException);
            }
            throw $exception;
        }
    }

    public function modifier(
        int $id,
        string $nom,
        string $description,
        int $categorieId,
        int $prix,
        ?string $image,
        bool $disponible,
        int $utilisateurId
    ): bool {
        if ($prix <= 0) {
            throw new DomainException('Le prix doit être supérieur à zéro.');
        }

        $current = $this->getById($id);
        if ($current === null) {
            return false;
        }

        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $produit = $this->eq('id', $id)->isNull('deleted_at')->find();
            if (!$produit instanceof self || !$produit->isHydrated()) {
                $connection->rollback();
                return false;
            }

            $produit->copyFrom([
                'nom' => trim($nom),
                'description' => trim($description),
                'categorie_produit_id' => $categorieId,
                'prix_ariary' => $prix,
                'image' => $image,
                'disponible' => $disponible ? 1 : 0,
                'date_modification' => date('Y-m-d H:i:s'),
            ]);
            $produit->update();

            $ancienPrix = (int) $current['prix_ariary'];
            if ($ancienPrix !== $prix) {
                $this->enregistrerPrix(
                    $id,
                    $ancienPrix,
                    $prix,
                    $utilisateurId,
                    'Prix modifié depuis la fiche produit'
                );
            }

            $connection->commit();
            return true;
        } catch (Throwable $exception) {
            try {
                $connection->rollback();
            } catch (Throwable $rollbackException) {
                unset($rollbackException);
            }
            throw $exception;
        }
    }

    public function changerPrix(
        int $id,
        int $nouveauPrix,
        ?string $commentaire,
        int $utilisateurId
    ): bool {
        if ($nouveauPrix <= 0) {
            throw new DomainException('Le prix doit être supérieur à zéro.');
        }

        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $statement = $this->execute(
                'SELECT prix_ariary FROM produit
                 WHERE id = :id AND deleted_at IS NULL',
                ['id' => $id]
            );
            $ancienPrix = $statement->fetchColumn();
            if ($ancienPrix === false) {
                $connection->rollback();
                return false;
            }

            if ((int) $ancienPrix === $nouveauPrix) {
                $connection->rollback();
                throw new DomainException('Le nouveau prix est identique au prix actuel.');
            }

            $this->execute(
                'UPDATE produit
                 SET prix_ariary = :prix,
                     date_modification = CURRENT_TIMESTAMP
                 WHERE id = :id AND deleted_at IS NULL',
                ['prix' => $nouveauPrix, 'id' => $id]
            );

            $this->enregistrerPrix(
                $id,
                (int) $ancienPrix,
                $nouveauPrix,
                $utilisateurId,
                $commentaire
            );

            $connection->commit();
            return true;
        } catch (Throwable $exception) {
            try {
                $connection->rollback();
            } catch (Throwable $rollbackException) {
                unset($rollbackException);
            }
            throw $exception;
        }
    }

    public function ajusterStock(
        int $id,
        string $type,
        int $quantite,
        ?string $motif,
        int $utilisateurId,
        ?int $commandeId = null
    ): bool {
        if (!in_array($type, ['entree', 'sortie'], true)) {
            throw new DomainException('Type de mouvement de stock invalide.');
        }
        if ($quantite <= 0) {
            throw new DomainException('La quantité doit être supérieure à zéro.');
        }

        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $statement = $this->execute(
                'SELECT stock FROM produit
                 WHERE id = :id AND deleted_at IS NULL',
                ['id' => $id]
            );
            $stockAvant = $statement->fetchColumn();
            if ($stockAvant === false) {
                $connection->rollback();
                return false;
            }

            $stockAvant = (int) $stockAvant;
            $stockApres = $type === 'entree'
                ? $stockAvant + $quantite
                : $stockAvant - $quantite;

            if ($stockApres < 0) {
                throw new DomainException(
                    'Stock insuffisant : le stock disponible est de ' . $stockAvant . '.'
                );
            }

            $this->execute(
                'UPDATE produit
                 SET stock = :stock,
                     date_modification = CURRENT_TIMESTAMP
                 WHERE id = :id AND deleted_at IS NULL',
                ['stock' => $stockApres, 'id' => $id]
            );

            $this->enregistrerMouvement(
                $id,
                $type,
                $quantite,
                $stockAvant,
                $stockApres,
                $motif,
                $commandeId,
                $utilisateurId
            );

            $connection->commit();
            return true;
        } catch (Throwable $exception) {
            try {
                $connection->rollback();
            } catch (Throwable $rollbackException) {
                unset($rollbackException);
            }
            throw $exception;
        }
    }

    public function activer(int $id): bool
    {
        return $this->setFlag($id, 'actif', 1);
    }

    public function desactiver(int $id): bool
    {
        return $this->setFlag($id, 'actif', 0);
    }

    public function rendreDisponible(int $id): bool
    {
        return $this->setFlag($id, 'disponible', 1);
    }

    public function rendreIndisponible(int $id): bool
    {
        return $this->setFlag($id, 'disponible', 0);
    }

    public function supprimerLogiquement(int $id): bool
    {
        $statement = $this->execute(
            'SELECT COUNT(*)
             FROM commande_detail cd
             INNER JOIN commande c ON c.id = cd.commande_id
             WHERE cd.produit_id = :id
               AND c.statut IN (\'draft\', \'validated\')',
            ['id' => $id]
        );
        if ((int) $statement->fetchColumn() > 0) {
            throw new DomainException(
                'Ce produit figure dans une commande en cours. '
                . 'Traitez ou annulez cette commande avant de le supprimer.'
            );
        }

        $update = $this->execute(
            'UPDATE produit
             SET deleted_at = CURRENT_TIMESTAMP,
                 actif = 0,
                 disponible = 0,
                 date_modification = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );

        return $update->rowCount() > 0;
    }

    /**
     * @return array{rupture: int, faible: int}
     */
    public function alertesStock(): array
    {
        $rupture = $this->execute(
            'SELECT COUNT(*) FROM produit
             WHERE deleted_at IS NULL AND actif = 1 AND stock = 0'
        )->fetchColumn();
        $faible = $this->execute(
            'SELECT COUNT(*) FROM produit
             WHERE deleted_at IS NULL AND actif = 1
               AND stock > 0 AND stock <= :seuil',
            ['seuil' => self::SEUIL_STOCK_FAIBLE]
        )->fetchColumn();

        return [
            'rupture' => (int) $rupture,
            'faible' => (int) $faible,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function tris(): array
    {
        return [
            'nom_asc' => 'Nom (A à Z)',
            'nom_desc' => 'Nom (Z à A)',
            'prix_asc' => 'Prix croissant',
            'prix_desc' => 'Prix décroissant',
            'stock_asc' => 'Stock croissant',
            'stock_desc' => 'Stock décroissant',
            'date_desc' => 'Plus récents',
            'date_asc' => 'Plus anciens',
        ];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function conditions(
        string $recherche,
        int $categorieId,
        string $disponibilite,
        string $actif,
        string $stockFiltre
    ): array {
        $where = 'p.deleted_at IS NULL';
        $params = [];

        if ($recherche !== '') {
            $where .= ' AND (
                p.nom LIKE :recherche
                OR p.description LIKE :recherche
                OR c.nom LIKE :recherche
            )';
            $params['recherche'] = '%' . $recherche . '%';
        }

        if ($categorieId > 0) {
            $where .= ' AND p.categorie_produit_id = :categorie_id';
            $params['categorie_id'] = $categorieId;
        }

        if ($disponibilite === 'disponible') {
            $where .= ' AND p.disponible = 1';
        } elseif ($disponibilite === 'indisponible') {
            $where .= ' AND p.disponible = 0';
        }

        if ($actif === 'actif') {
            $where .= ' AND p.actif = 1';
        } elseif ($actif === 'inactif') {
            $where .= ' AND p.actif = 0';
        }

        if ($stockFiltre === 'rupture') {
            $where .= ' AND p.stock = 0';
        } elseif ($stockFiltre === 'faible') {
            $where .= ' AND p.stock > 0 AND p.stock <= :seuil';
            $params['seuil'] = self::SEUIL_STOCK_FAIBLE;
        } elseif ($stockFiltre === 'normal') {
            $where .= ' AND p.stock > :seuil';
            $params['seuil'] = self::SEUIL_STOCK_FAIBLE;
        }

        return [$where, $params];
    }

    private function setFlag(int $id, string $field, int $value): bool
    {
        if (!in_array($field, ['actif', 'disponible'], true)) {
            return false;
        }

        $statement = $this->execute(
            'UPDATE produit
             SET ' . $field . ' = :valeur,
                 date_modification = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL',
            ['valeur' => $value, 'id' => $id]
        );

        return $statement->rowCount() > 0;
    }

    private function enregistrerPrix(
        int $produitId,
        ?int $ancienPrix,
        int $nouveauPrix,
        int $utilisateurId,
        ?string $commentaire
    ): void {
        $this->execute(
            'INSERT INTO produit_prix_historique (
                produit_id, ancien_prix_ariary, nouveau_prix_ariary,
                utilisateur_id, commentaire
             ) VALUES (
                :produit_id, :ancien_prix, :nouveau_prix,
                :utilisateur_id, :commentaire
             )',
            [
                'produit_id' => $produitId,
                'ancien_prix' => $ancienPrix,
                'nouveau_prix' => $nouveauPrix,
                'utilisateur_id' => $utilisateurId,
                'commentaire' => $commentaire !== null && trim($commentaire) !== ''
                    ? trim($commentaire)
                    : null,
            ]
        );
    }

    private function enregistrerMouvement(
        int $produitId,
        string $type,
        int $quantite,
        int $stockAvant,
        int $stockApres,
        ?string $motif,
        ?int $commandeId,
        int $utilisateurId
    ): void {
        $this->execute(
            'INSERT INTO stock_mouvement (
                produit_id, type, quantite, stock_avant, stock_apres,
                motif, commande_id, utilisateur_id
             ) VALUES (
                :produit_id, :type, :quantite, :stock_avant, :stock_apres,
                :motif, :commande_id, :utilisateur_id
             )',
            [
                'produit_id' => $produitId,
                'type' => $type,
                'quantite' => $quantite,
                'stock_avant' => $stockAvant,
                'stock_apres' => $stockApres,
                'motif' => $motif !== null && trim($motif) !== '' ? trim($motif) : null,
                'commande_id' => $commandeId,
                'utilisateur_id' => $utilisateurId,
            ]
        );
    }

    /**
     * @param mixed $rows
     * @return array<int, array<string, mixed>>
     */
    private function hydrateMany($rows): array
    {
        if ($rows instanceof ActiveRecord) {
            return [];
        }

        $produits = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $produits[] = $row->getData();
            }
        }

        return $produits;
    }

    private function connection(): \flight\database\DatabaseInterface
    {
        if ($this->databaseConnection === null) {
            throw new \RuntimeException('Connexion à la base de données indisponible.');
        }

        return $this->databaseConnection;
    }
}
