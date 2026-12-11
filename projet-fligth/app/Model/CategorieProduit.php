<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use flight\ActiveRecord;

/**
 * @property int $id
 * @property string $nom
 * @property string|null $description
 * @property string $date_creation
 * @property string|null $deleted_at
 * @property int $nombre_produits
 */
class CategorieProduit extends ActiveRecord
{
    private const SORTS = [
        'nom_asc' => 'c.nom COLLATE NOCASE ASC',
        'nom_desc' => 'c.nom COLLATE NOCASE DESC',
        'date_asc' => 'c.date_creation ASC',
        'date_desc' => 'c.date_creation DESC',
        'produits_asc' => 'nombre_produits ASC',
        'produits_desc' => 'nombre_produits DESC',
    ];

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'categorie_produit');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(
        string $recherche,
        string $tri,
        int $limite,
        int $offset
    ): array {
        $sql = 'SELECT c.id, c.nom, c.description, c.date_creation,
                       COUNT(p.id) AS nombre_produits
                FROM categorie_produit c
                LEFT JOIN produit p ON p.categorie_produit_id = c.id
                WHERE c.deleted_at IS NULL';
        $params = [];

        if ($recherche !== '') {
            $sql .= ' AND c.nom LIKE :recherche';
            $params['recherche'] = '%' . $recherche . '%';
        }

        $orderBy = self::SORTS[$tri] ?? self::SORTS['nom_asc'];
        $sql .= ' GROUP BY c.id, c.nom, c.description, c.date_creation
                  ORDER BY ' . $orderBy . ', c.id ASC
                  LIMIT :limite OFFSET :offset';
        $params['limite'] = $limite;
        $params['offset'] = $offset;

        $rows = $this->query($sql, $params);
        if ($rows instanceof ActiveRecord) {
            return [];
        }

        $categories = [];

        foreach ($rows as $row) {
            if ($row instanceof self) {
                $categories[] = $row->getData();
            }
        }

        return $categories;
    }

    public function compterActives(string $recherche = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM categorie_produit WHERE deleted_at IS NULL';
        $params = [];

        if ($recherche !== '') {
            $sql .= ' AND nom LIKE :recherche';
            $params['recherche'] = '%' . $recherche . '%';
        }

        return (int) $this->execute($sql, $params)->fetchColumn();
    }

    /**
     * Active categories for select inputs.
     *
     * @return array<int, array{id: int, nom: string}>
     */
    public function toutesActives(): array
    {
        $rows = $this->query(
            'SELECT id, nom FROM categorie_produit
             WHERE deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE ASC'
        );
        if ($rows instanceof ActiveRecord) {
            return [];
        }

        $categories = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $data = $row->getData();
                $categories[] = [
                    'id' => (int) $data['id'],
                    'nom' => (string) $data['nom'],
                ];
            }
        }

        return $categories;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT c.id, c.nom, c.description, c.date_creation, c.deleted_at,
                       COUNT(p.id) AS nombre_produits
                FROM categorie_produit c
                LEFT JOIN produit p ON p.categorie_produit_id = c.id
                WHERE c.id = :id AND c.deleted_at IS NULL
                GROUP BY c.id, c.nom, c.description, c.date_creation, c.deleted_at';
        $category = $this->query($sql, ['id' => $id], null, true);

        if (!$category instanceof self || !$category->isHydrated()) {
            return null;
        }

        return $category->getData();
    }

    public function nomExiste(string $nom, ?int $exclureId = null): bool
    {
        $sql = 'SELECT 1 FROM categorie_produit WHERE nom = :nom';
        $params = ['nom' => trim($nom)];

        if ($exclureId !== null) {
            $sql .= ' AND id <> :exclure_id';
            $params['exclure_id'] = $exclureId;
        }

        return $this->execute($sql, $params)->fetchColumn() !== false;
    }

    public function ajouter(string $nom, ?string $description): int
    {
        $nom = trim($nom);
        if ($this->nomExiste($nom)) {
            throw new DomainException('Une catégorie porte déjà ce nom.');
        }

        $category = new self($this->databaseConnection);
        $category->copyFrom([
            'nom' => $nom,
            'description' => $description !== '' ? $description : null,
        ]);
        $category->insert();

        return (int) $category->id;
    }

    public function modifier(int $id, string $nom, ?string $description): bool
    {
        $nom = trim($nom);
        if ($this->nomExiste($nom, $id)) {
            throw new DomainException('Une catégorie porte déjà ce nom.');
        }

        $category = $this->eq('id', $id)->isNull('deleted_at')->find();
        if (!$category instanceof self || !$category->isHydrated()) {
            return false;
        }

        $category->copyFrom([
            'nom' => $nom,
            'description' => $description !== '' ? $description : null,
        ]);
        $category->update();

        return true;
    }

    public function supprimerLogiquementSiInutilisee(int $id): bool
    {
        $statement = $this->execute(
            'UPDATE categorie_produit
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id
               AND deleted_at IS NULL
               AND NOT EXISTS (
                   SELECT 1 FROM produit
                   WHERE categorie_produit_id = :categorie_id
               )',
            [
                'id' => $id,
                'categorie_id' => $id,
            ]
        );

        return $statement->rowCount() > 0;
    }
}
