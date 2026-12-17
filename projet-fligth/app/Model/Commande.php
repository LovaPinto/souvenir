<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use flight\ActiveRecord;
use RuntimeException;
use Throwable;

/**
 * @property int $id
 * @property string $reference
 * @property int $client_id
 * @property int $utilisateur_id
 * @property string $date_commande
 * @property string|null $date_modification
 * @property int $montant_total
 * @property string $statut
 * @property string $adresse_livraison
 * @property string $client_nom
 * @property string $client_prenom
 */
class Commande extends ActiveRecord
{
    public const STATUT_DRAFT = 'draft';
    public const STATUT_VALIDATED = 'validated';
    public const STATUT_DELIVERED = 'delivered';
    public const STATUT_CANCELLED = 'cancelled';

    public const STATUTS = [
        self::STATUT_DRAFT,
        self::STATUT_VALIDATED,
        self::STATUT_DELIVERED,
        self::STATUT_CANCELLED,
    ];

    private const SORTS = [
        'date_desc' => 'c.date_commande DESC, c.id DESC',
        'date_asc' => 'c.date_commande ASC, c.id ASC',
        'total_desc' => 'c.montant_total DESC, c.id DESC',
        'total_asc' => 'c.montant_total ASC, c.id ASC',
        'client_asc' => 'cl.nom COLLATE NOCASE ASC, cl.prenom COLLATE NOCASE ASC',
        'client_desc' => 'cl.nom COLLATE NOCASE DESC, cl.prenom COLLATE NOCASE DESC',
    ];

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'commande');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(
        string $recherche,
        string $statut,
        int $clientId,
        string $tri,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->conditions($recherche, $statut, $clientId);

        $orderBy = self::SORTS[$tri] ?? self::SORTS['date_desc'];
        $sql = 'SELECT c.id, c.reference, c.client_id, c.utilisateur_id,
                       c.date_commande, c.date_modification, c.montant_total,
                       c.statut, c.adresse_livraison,
                       cl.nom AS client_nom, cl.prenom AS client_prenom,
                       cl.email AS client_email,
                       u.nom AS auteur_nom, u.prenom AS auteur_prenom,
                       (SELECT COUNT(*) FROM commande_detail cd
                        WHERE cd.commande_id = c.id) AS nombre_lignes
                FROM commande c
                INNER JOIN client cl ON cl.id = c.client_id
                LEFT JOIN utilisateur u ON u.id = c.utilisateur_id
                WHERE ' . $where . '
                ORDER BY ' . $orderBy . '
                LIMIT :limite OFFSET :offset';
        $params['limite'] = $limite;
        $params['offset'] = $offset;

        return $this->hydrateMany($this->query($sql, $params));
    }

    public function compter(string $recherche, string $statut, int $clientId): int
    {
        [$where, $params] = $this->conditions($recherche, $statut, $clientId);
        $sql = 'SELECT COUNT(*)
                FROM commande c
                INNER JOIN client cl ON cl.id = c.client_id
                WHERE ' . $where;

        return (int) $this->execute($sql, $params)->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listerPourUtilisateur(
        int $utilisateurId,
        string $statut,
        int $limite,
        int $offset
    ): array {
        $where = 'c.utilisateur_id = :utilisateur_id';
        $params = ['utilisateur_id' => $utilisateurId];

        if (in_array($statut, self::STATUTS, true)) {
            $where .= ' AND c.statut = :statut';
            $params['statut'] = $statut;
        }

        $params['limite'] = $limite;
        $params['offset'] = $offset;
        $rows = $this->query(
            'SELECT c.id, c.reference, c.client_id, c.utilisateur_id,
                    c.date_commande, c.date_modification, c.montant_total,
                    c.statut, c.adresse_livraison,
                    (SELECT COUNT(*) FROM commande_detail cd
                     WHERE cd.commande_id = c.id) AS nombre_lignes
             FROM commande c
             WHERE ' . $where . '
             ORDER BY c.date_commande DESC, c.id DESC
             LIMIT :limite OFFSET :offset',
            $params
        );

        return $this->hydrateMany($rows);
    }

    public function compterPourUtilisateur(int $utilisateurId, string $statut = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM commande WHERE utilisateur_id = :utilisateur_id';
        $params = ['utilisateur_id' => $utilisateurId];

        if (in_array($statut, self::STATUTS, true)) {
            $sql .= ' AND statut = :statut';
            $params['statut'] = $statut;
        }

        return (int) $this->execute($sql, $params)->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT c.id, c.reference, c.client_id, c.utilisateur_id,
                       c.date_commande, c.date_modification, c.montant_total,
                       c.statut, c.adresse_livraison,
                       cl.nom AS client_nom, cl.prenom AS client_prenom,
                       cl.email AS client_email, cl.telephone AS client_telephone,
                       cl.adresse AS client_adresse, cl.ville AS client_ville,
                       u.nom AS auteur_nom, u.prenom AS auteur_prenom,
                       (SELECT COUNT(*) FROM commande_detail cd
                        WHERE cd.commande_id = c.id) AS nombre_lignes
                FROM commande c
                INNER JOIN client cl ON cl.id = c.client_id
                LEFT JOIN utilisateur u ON u.id = c.utilisateur_id
                WHERE c.id = :id';
        $commande = $this->query($sql, ['id' => $id], null, true);

        if (!$commande instanceof self || !$commande->isHydrated()) {
            return null;
        }

        return $commande->getData();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getByIdPourUtilisateur(int $id, int $utilisateurId): ?array
    {
        $commande = $this->query(
            'SELECT c.id, c.reference, c.client_id, c.utilisateur_id,
                    c.date_commande, c.date_modification, c.montant_total,
                    c.statut, c.adresse_livraison,
                    cl.nom AS client_nom, cl.prenom AS client_prenom,
                    (SELECT COUNT(*) FROM commande_detail cd
                     WHERE cd.commande_id = c.id) AS nombre_lignes
             FROM commande c
             INNER JOIN client cl ON cl.id = c.client_id
             WHERE c.id = :id AND c.utilisateur_id = :utilisateur_id',
            ['id' => $id, 'utilisateur_id' => $utilisateurId],
            null,
            true
        );

        if (!$commande instanceof self || !$commande->isHydrated()) {
            return null;
        }

        return $commande->getData();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lignes(int $commandeId): array
    {
        $sql = 'SELECT cd.id, cd.commande_id, cd.utilisateur_id, cd.produit_id, cd.quantite,
                       cd.prix_unitaire_ariary,
                       (cd.quantite * cd.prix_unitaire_ariary) AS sous_total,
                       p.nom AS produit_nom, p.image AS produit_image,
                       p.stock AS produit_stock, p.deleted_at AS produit_deleted_at
                FROM commande_detail cd
                INNER JOIN produit p ON p.id = cd.produit_id
                WHERE cd.commande_id = :commande_id
                ORDER BY cd.id ASC';

        return $this->hydrateMany($this->query($sql, ['commande_id' => $commandeId]));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function souvenirsPourLigne(int $ligneId, int $utilisateurId): array
    {
        return $this->hydrateMany($this->query(
            'SELECT s.id, s.titre, s.date_souvenir
             FROM commande_souvenir cs
             INNER JOIN souvenir s ON s.id = cs.souvenir_id
             WHERE cs.commande_detail_id = :ligne_id
               AND cs.utilisateur_id = :utilisateur_id
             ORDER BY s.titre COLLATE NOCASE ASC, s.id ASC',
            ['ligne_id' => $ligneId, 'utilisateur_id' => $utilisateurId]
        ));
    }
    
    public static function validerDonnees(
    array $data,
    bool $adresseSeulement = false
): array {
    $erreurs = [];

    // Validation du client lors de la création
    if (!$adresseSeulement) {
        $clientId = $data['client_id'] ?? null;

        if (!is_int($clientId) || $clientId <= 0) {
            $erreurs['client_id'] = 'client valide obligatoire';
        }
    }

    // Validation de l'adresse pour POST et PUT
    $adresse = $data['adresse_livraison'] ?? null;

    if (!is_string($adresse) || trim($adresse) === '') {
        $erreurs['adresse_livraison'] = 'obligatoire';
    } elseif (mb_strlen(trim($adresse)) > 255) {
        $erreurs['adresse_livraison'] = '255 caractères maximum';
    }

    // PUT : seule l'adresse est modifiable
    if ($adresseSeulement) {
        if (array_diff(array_keys($data), ['adresse_livraison']) !== []) {
            $erreurs['champs'] = 'seule l’adresse est modifiable';
        }

        return $erreurs;
    }

    // Validation des produits
    $lignes = $data['lignes'] ?? null;

    if (
        !is_array($lignes) ||
        !array_is_list($lignes) ||
        count($lignes) < 1 ||
        count($lignes) > 8
    ) {
        $erreurs['lignes'] = 'entre 1 et 8 lignes attendues';

        return $erreurs;
    }

    $produitsVus = [];

    foreach ($lignes as $index => $ligne) {
        if (!is_array($ligne)) {
            $erreurs["lignes.$index"] = 'ligne invalide';
            continue;
        }

        $produitId = $ligne['produit_id'] ?? null;
        $quantite = $ligne['quantite'] ?? null;

        if (!is_int($produitId) || $produitId <= 0) {
            $erreurs["lignes.$index.produit_id"] =
                'produit valide obligatoire';
        } elseif (isset($produitsVus[$produitId])) {
            $erreurs["lignes.$index.produit_id"] =
                'produit en double';
        } else {
            $produitsVus[$produitId] = true;
        }
        
        if (!is_int($quantite) || $quantite <= 0) {
    	$erreurs["lignes.$index.quantite"] =
        'entier positif attendu';
	} elseif ($quantite > 1000000) {
    	$erreurs["lignes.$index.quantite"] =
        'quantité maximale de 1000000 dépassée';
}

        
    }

    return $erreurs;
}


public function validerCreation(array $data): array
{
    $erreurs = self::validerDonnees($data);

    if ($erreurs !== []) {
        return $erreurs;
    }

    $client = $this->row(
        'SELECT id FROM client
         WHERE id = :id AND deleted_at IS NULL',
        ['id' => $data['client_id']]
    );

    if ($client === null) {
        $erreurs['client_id'] = 'Client introuvable';
    }

    foreach ($data['lignes'] as $index => $ligne) {
        $produit = $this->row(
            'SELECT id, stock, actif, disponible, deleted_at
             FROM produit WHERE id = :id',
            ['id' => $ligne['produit_id']]
        );

        if (
            $produit === null ||
            $produit['deleted_at'] !== null ||
            (int) $produit['actif'] !== 1 ||
            (int) $produit['disponible'] !== 1
        ) {
            $erreurs["lignes.$index.produit_id"] =
                'Produit introuvable ou indisponible';

            continue;
        }

        if ($ligne['quantite'] > (int) $produit['stock']) {
            $erreurs["lignes.$index.quantite"] =
                'Stock insuffisant';
        }
    }

    return $erreurs;
}
    
    

    /**
     * Create a draft order with frozen unit prices.
     *
     * @param array<int, array{produit_id: int, quantite: int, souvenir_ids?: array<int, int>}> $lignes
     */
    public function creer(
        int $clientId,
        string $adresseLivraison,
        array $lignes,
        int $utilisateurId
    ): int {
        if ($utilisateurId <= 0 || trim($adresseLivraison) === '') {
            throw new DomainException('Un utilisateur et une adresse de livraison valides sont requis.');
        }
        if ($lignes === []) {
            throw new DomainException('Ajoutez au moins un produit à la commande.');
        }

        $client = $this->row(
            'SELECT id FROM client WHERE id = :id AND deleted_at IS NULL',
            ['id' => $clientId]
        );
        if ($client === null) {
            throw new DomainException('Le client sélectionné est introuvable.');
        }

        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $produits = [];
            $total = 0;
            $vus = [];

            foreach ($lignes as $ligne) {
                $produitId = $ligne['produit_id'];
                $quantite = $ligne['quantite'];

                if ($produitId <= 0 || $quantite <= 0) {
                    throw new DomainException(
                        'Chaque ligne doit contenir un produit et une quantité positive.'
                    );
                }
                if (isset($vus[$produitId])) {
                    throw new DomainException(
                        'Un même produit ne peut apparaître que sur une seule ligne.'
                    );
                }
                $vus[$produitId] = true;

                $produit = $this->row(
                    'SELECT id, nom, prix_ariary, stock, actif, disponible, deleted_at
                     FROM produit WHERE id = :id',
                    ['id' => $produitId]
                );

                if (
                    $produit === null
                    || ($produit['deleted_at'] ?? null) !== null
                    || (int) $produit['actif'] !== 1
                    || (int) $produit['disponible'] !== 1
                ) {
                    throw new DomainException(
                        'Un produit sélectionné est introuvable ou indisponible.'
                    );
                }

                $prix = (int) $produit['prix_ariary'];
                if ($prix <= 0 || $prix > intdiv(PHP_INT_MAX, $quantite)) {
                    throw new DomainException('Le montant de cette ligne dépasse la limite autorisée.');
                }
                $sousTotal = $prix * $quantite;
                if ($total > PHP_INT_MAX - $sousTotal) {
                    throw new DomainException('Le montant total dépasse la limite autorisée.');
                }
                $produits[] = [
                    'produit_id' => $produitId,
                    'quantite' => $quantite,
                    'prix_unitaire_ariary' => $prix,
                    'sous_total' => $sousTotal,
                    'souvenir_ids' => $ligne['souvenir_ids'] ?? [],
                ];
                $total += $sousTotal;
            }

            $reference = $this->genererReference();
            $commande = new self($this->databaseConnection);
            $commande->copyFrom([
                'reference' => $reference,
                'client_id' => $clientId,
                'utilisateur_id' => $utilisateurId,
                'adresse_livraison' => trim($adresseLivraison),
                'montant_total' => $total,
                'statut' => self::STATUT_DRAFT,
            ]);
            $commande->insert();
            $commandeId = (int) $commande->id;

            foreach ($produits as $produit) {
                $this->execute(
                    'INSERT INTO commande_detail (
                        commande_id, utilisateur_id, produit_id,
                        quantite, prix_unitaire_ariary
                     ) VALUES (
                        :commande_id, :utilisateur_id, :produit_id,
                        :quantite, :prix_unitaire
                     )',
                    [
                        'commande_id' => $commandeId,
                        'utilisateur_id' => $utilisateurId,
                        'produit_id' => $produit['produit_id'],
                        'quantite' => $produit['quantite'],
                        'prix_unitaire' => $produit['prix_unitaire_ariary'],
                    ]
                );

                $ligneId = (int) $this->connection()->lastInsertId();
                $souvenirIds = $produit['souvenir_ids'];
                if (!is_array($souvenirIds)) {
                    throw new DomainException('La sélection des souvenirs est invalide.');
                }

                foreach (array_values(array_unique($souvenirIds)) as $souvenirId) {
                    if (!is_int($souvenirId) || $souvenirId <= 0) {
                        throw new DomainException('Un souvenir sélectionné est invalide.');
                    }

                    $souvenir = $this->row(
                        'SELECT id FROM souvenir
                         WHERE id = :id
                           AND utilisateur_id = :utilisateur_id
                           AND deleted_at IS NULL',
                        ['id' => $souvenirId, 'utilisateur_id' => $utilisateurId]
                    );
                    if ($souvenir === null) {
                        throw new DomainException(
                            'Un souvenir sélectionné est introuvable ou ne vous appartient pas.'
                        );
                    }

                    $this->execute(
                        'INSERT INTO commande_souvenir (
                            commande_id, commande_detail_id, utilisateur_id, souvenir_id
                         ) VALUES (
                            :commande_id, :commande_detail_id, :utilisateur_id, :souvenir_id
                         )',
                        [
                            'commande_id' => $commandeId,
                            'commande_detail_id' => $ligneId,
                            'utilisateur_id' => $utilisateurId,
                            'souvenir_id' => $souvenirId,
                        ]
                    );
                }
            }

            $this->enregistrerHistorique(
                $commandeId,
                null,
                self::STATUT_DRAFT,
                $utilisateurId,
                'Création de la commande'
            );
            $this->notifierCommande($commandeId, Notification::TYPE_CONFIRMATION);

            $connection->commit();
            return $commandeId;
        } catch (Throwable $exception) {
            $this->safeRollback($connection);
            throw $exception;
        }
    }

    public function modifierAdresse(
    int $id,
    string $adresseLivraison
): bool {
    $adresseLivraison = trim($adresseLivraison);

    if ($adresseLivraison === '') {
        throw new DomainException(
            'L’adresse de livraison est obligatoire.'
        );
    }

    $commande = $this->donneesCommande($id);

    if ($commande === null) {
        return false;
    }

    if ($commande['statut'] !== self::STATUT_DRAFT) {
        throw new DomainException(
            'Seule une commande brouillon peut être modifiée.'
        );
    }

    $stmt = $this->execute(
        'UPDATE commande
         SET adresse_livraison = :adresse,
             date_modification = CURRENT_TIMESTAMP
         WHERE id = :id
           AND statut = :statut',
        [
            'adresse' => $adresseLivraison,
            'id' => $id,
            'statut' => self::STATUT_DRAFT
        ]
    );

    return $stmt->rowCount() === 1;
}

    public function valider(int $id, int $utilisateurId): bool
    {
        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $commande = $this->donneesCommande($id);
            if ($commande === null) {
                throw new DomainException('Commande introuvable.');
            }
            if ($commande['statut'] !== self::STATUT_DRAFT) {
                throw new DomainException(
                    'Seule une commande en attente de validation peut être validée.'
                );
            }

            $update = $this->execute(
                'UPDATE commande
                 SET statut = :nouveau,
                     date_modification = CURRENT_TIMESTAMP
                 WHERE id = :id AND statut = :attendu',
                [
                    'nouveau' => self::STATUT_VALIDATED,
                    'id' => $id,
                    'attendu' => self::STATUT_DRAFT,
                ]
            );
            if ($update->rowCount() !== 1) {
                throw new DomainException(
                    'Cette commande a déjà été traitée. Rechargez la page.'
                );
            }

            $lignes = $this->lignes($id);
            if ($lignes === []) {
                throw new DomainException('La commande ne contient aucune ligne.');
            }

            foreach ($lignes as $ligne) {
                $produitId = (int) $ligne['produit_id'];
                $quantite = (int) $ligne['quantite'];

                $produit = $this->row(
                    'SELECT stock, deleted_at FROM produit WHERE id = :id',
                    ['id' => $produitId]
                );
                if (
                    $produit === null
                    || (string) ($produit['deleted_at'] ?? '') !== ''
                ) {
                    throw new DomainException(
                        'Un produit de la commande a été supprimé : validation impossible.'
                    );
                }

                $stockAvant = (int) $produit['stock'];
                if ($stockAvant < $quantite) {
                    throw new DomainException(
                        'Stock insuffisant pour le produit « ' . $ligne['produit_nom']
                        . ' » (disponible : ' . $stockAvant . ').'
                    );
                }

                $sortie = $this->execute(
                    'UPDATE produit
                     SET stock = stock - :quantite,
                         date_modification = CURRENT_TIMESTAMP
                     WHERE id = :id
                       AND deleted_at IS NULL
                       AND stock >= :quantite_min',
                    [
                        'quantite' => $quantite,
                        'id' => $produitId,
                        'quantite_min' => $quantite,
                    ]
                );
                if ($sortie->rowCount() !== 1) {
                    throw new DomainException(
                        'Le stock du produit « ' . $ligne['produit_nom']
                        . ' » a changé. Rechargez la page et réessayez.'
                    );
                }

                $this->enregistrerMouvement(
                    $produitId,
                    'sortie',
                    $quantite,
                    $stockAvant,
                    $stockAvant - $quantite,
                    'Validation de la commande ' . $commande['reference'],
                    $id,
                    $utilisateurId
                );
            }

            $this->enregistrerHistorique(
                $id,
                self::STATUT_DRAFT,
                self::STATUT_VALIDATED,
                $utilisateurId,
                'Commande validée et stock décrémenté'
            );
            $this->notifierCommande($id, Notification::TYPE_VALIDATION);

            $connection->commit();
            return true;
        } catch (Throwable $exception) {
            $this->safeRollback($connection);
            throw $exception;
        }
    }

    public function livrer(int $id, int $utilisateurId): bool
    {
        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $commande = $this->donneesCommande($id);
            if ($commande === null) {
                throw new DomainException('Commande introuvable.');
            }
            if ($commande['statut'] !== self::STATUT_VALIDATED) {
                throw new DomainException(
                    'Seule une commande validée peut être marquée comme livrée.'
                );
            }

            $update = $this->execute(
                'UPDATE commande
                 SET statut = :nouveau,
                     date_modification = CURRENT_TIMESTAMP
                 WHERE id = :id AND statut = :attendu',
                [
                    'nouveau' => self::STATUT_DELIVERED,
                    'id' => $id,
                    'attendu' => self::STATUT_VALIDATED,
                ]
            );
            if ($update->rowCount() !== 1) {
                throw new DomainException(
                    'Cette commande a déjà été traitée. Rechargez la page.'
                );
            }

            $this->enregistrerHistorique(
                $id,
                self::STATUT_VALIDATED,
                self::STATUT_DELIVERED,
                $utilisateurId,
                'Commande livrée'
            );
            $this->notifierCommande($id, Notification::TYPE_LIVRAISON);

            $connection->commit();
            return true;
        } catch (Throwable $exception) {
            $this->safeRollback($connection);
            throw $exception;
        }
    }

    public function annuler(int $id, int $utilisateurId, ?string $commentaire = null): bool
    {
        $connection = $this->connection();
        $connection->beginTransaction();

        try {
            $commande = $this->donneesCommande($id);
            if ($commande === null) {
                throw new DomainException('Commande introuvable.');
            }

            $statut = (string) $commande['statut'];
            if (!in_array($statut, [self::STATUT_DRAFT, self::STATUT_VALIDATED], true)) {
                throw new DomainException(
                    'Une commande livrée ou déjà annulée ne peut pas être annulée.'
                );
            }

            $update = $this->execute(
                'UPDATE commande
                 SET statut = :nouveau,
                     date_modification = CURRENT_TIMESTAMP
                 WHERE id = :id AND statut = :attendu',
                [
                    'nouveau' => self::STATUT_CANCELLED,
                    'id' => $id,
                    'attendu' => $statut,
                ]
            );
            if ($update->rowCount() !== 1) {
                throw new DomainException(
                    'Cette commande a déjà été traitée. Rechargez la page.'
                );
            }

            if ($statut === self::STATUT_VALIDATED) {
                $lignes = $this->lignes($id);
                foreach ($lignes as $ligne) {
                    $produitId = (int) $ligne['produit_id'];
                    $quantite = (int) $ligne['quantite'];
                    $produit = $this->row(
                        'SELECT stock FROM produit WHERE id = :id',
                        ['id' => $produitId]
                    );
                    if ($produit === null) {
                        throw new DomainException(
                            'Impossible de restituer le stock d’un produit introuvable.'
                        );
                    }

                    $stockAvant = (int) $produit['stock'];
                    $this->execute(
                        'UPDATE produit
                         SET stock = stock + :quantite,
                             date_modification = CURRENT_TIMESTAMP
                         WHERE id = :id',
                        ['quantite' => $quantite, 'id' => $produitId]
                    );

                    $this->enregistrerMouvement(
                        $produitId,
                        'entree',
                        $quantite,
                        $stockAvant,
                        $stockAvant + $quantite,
                        'Annulation de la commande ' . $commande['reference'],
                        $id,
                        $utilisateurId
                    );
                }
            }

            $this->enregistrerHistorique(
                $id,
                $statut,
                self::STATUT_CANCELLED,
                $utilisateurId,
                $commentaire !== null && trim($commentaire) !== ''
                    ? trim($commentaire)
                    : 'Commande annulée'
            );
            $this->notifierCommande($id, Notification::TYPE_ANNULATION);

            $connection->commit();
            return true;
        } catch (Throwable $exception) {
            $this->safeRollback($connection);
            throw $exception;
        }
    }

    public function referenceExiste(string $reference): bool
    {
        return $this->row(
            'SELECT id FROM commande WHERE reference = :reference',
            ['reference' => $reference]
        ) !== null;
    }

    /**
     * @return array<string, string>
     */
    public static function statuts(): array
    {
        return [
            self::STATUT_DRAFT => 'En attente de validation',
            self::STATUT_VALIDATED => 'Validée',
            self::STATUT_DELIVERED => 'Livrée',
            self::STATUT_CANCELLED => 'Annulée',
        ];
    }

    public static function statutLabel(string $statut): string
    {
        return self::statuts()[$statut] ?? $statut;
    }

    /**
     * @return array<string, string>
     */
    public static function tris(): array
    {
        return [
            'date_desc' => 'Plus récentes',
            'date_asc' => 'Plus anciennes',
            'total_desc' => 'Montant décroissant',
            'total_asc' => 'Montant croissant',
            'client_asc' => 'Client (A à Z)',
            'client_desc' => 'Client (Z à A)',
        ];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function conditions(string $recherche, string $statut, int $clientId): array
    {
        $where = '1 = 1';
        $params = [];

        if ($recherche !== '') {
            $where .= ' AND (
                c.reference LIKE :recherche
                OR cl.nom LIKE :recherche
                OR cl.prenom LIKE :recherche
                OR cl.email LIKE :recherche
                OR c.adresse_livraison LIKE :recherche
            )';
            $params['recherche'] = '%' . $recherche . '%';
        }

        if (in_array($statut, self::STATUTS, true)) {
            $where .= ' AND c.statut = :statut';
            $params['statut'] = $statut;
        }

        if ($clientId > 0) {
            $where .= ' AND c.client_id = :client_id';
            $params['client_id'] = $clientId;
        }

        return [$where, $params];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function donneesCommande(int $id): ?array
    {
        return $this->row(
            'SELECT id, reference, client_id, utilisateur_id, statut
             FROM commande WHERE id = :id',
            ['id' => $id]
        );
    }

    /**
     * Notifications are secondary to the order workflow: a notification
     * failure must never cancel a valid order or status change.
     */
    private function notifierCommande(int $commandeId, string $type): void
    {
        try {
            (new Notification($this->connection()))->creerPourCommande($commandeId, $type);
        } catch (Throwable $exception) {
            error_log('Notification non enregistrée : ' . $exception->getMessage());
        }
    }

    private function enregistrerHistorique(
        int $commandeId,
        ?string $statutPrecedent,
        string $statutNouveau,
        int $utilisateurId,
        ?string $commentaire
    ): void {
        $this->execute(
            'INSERT INTO historique_commande (
                commande_id, statut_precedent, statut_nouveau,
                utilisateur_id, commentaire
             ) VALUES (
                :commande_id, :statut_precedent, :statut_nouveau,
                :utilisateur_id, :commentaire
             )',
            [
                'commande_id' => $commandeId,
                'statut_precedent' => $statutPrecedent,
                'statut_nouveau' => $statutNouveau,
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
        string $motif,
        int $commandeId,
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
                'motif' => $motif,
                'commande_id' => $commandeId,
                'utilisateur_id' => $utilisateurId,
            ]
        );
    }

    private function genererReference(): string
    {
        $prefix = 'CMD-' . date('Ymd');

        for ($essai = 0; $essai < 20; $essai++) {
            $reference = $prefix . '-'
                . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            if (!$this->referenceExiste($reference)) {
                return $reference;
            }
        }

        throw new RuntimeException('Impossible de générer une référence de commande unique.');
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    private function row(string $sql, array $params = []): ?array
    {
        $record = $this->query($sql, $params, null, true);
        if (!$record instanceof self || !$record->isHydrated()) {
            return null;
        }

        return $record->getData();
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

        $result = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $result[] = $row->getData();
            }
        }

        return $result;
    }

    private function connection(): \flight\database\DatabaseInterface
    {
        if ($this->databaseConnection === null) {
            throw new RuntimeException('Connexion à la base de données indisponible.');
        }

        return $this->databaseConnection;
    }

    private function safeRollback(\flight\database\DatabaseInterface $connection): void
    {
        try {
            $connection->rollback();
        } catch (Throwable $rollbackException) {
            unset($rollbackException);
        }
    }
}
