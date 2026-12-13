<?php

declare(strict_types=1);

namespace App\Model;

use DomainException;
use flight\ActiveRecord;

/**
 * @property int $id
 * @property string $nom
 * @property string $prenom
 * @property string|null $email
 * @property string|null $telephone
 * @property string $adresse
 * @property string|null $ville
 * @property string|null $notes
 * @property string $date_creation
 * @property string|null $date_modification
 * @property string|null $deleted_at
 * @property int $nombre_commandes
 * @property int $commandes_en_cours
 */
class Client extends ActiveRecord
{
    private const SORTS = [
        'nom_asc' => 'c.nom COLLATE NOCASE ASC, c.prenom COLLATE NOCASE ASC',
        'nom_desc' => 'c.nom COLLATE NOCASE DESC, c.prenom COLLATE NOCASE DESC',
        'date_desc' => 'c.date_creation DESC',
        'date_asc' => 'c.date_creation ASC',
        'commandes_desc' => 'nombre_commandes DESC, c.nom COLLATE NOCASE ASC',
        'commandes_asc' => 'nombre_commandes ASC, c.nom COLLATE NOCASE ASC',
    ];

    private const FILTRES = ['tous', 'avec_commandes', 'sans_commandes'];

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'client');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(
        string $recherche,
        string $tri,
        string $filtre,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->conditions($recherche, $filtre);

        $orderBy = self::SORTS[$tri] ?? self::SORTS['nom_asc'];
        $sql = 'SELECT c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse,
                       c.ville, c.notes, c.date_creation, c.date_modification,
                       (SELECT COUNT(*) FROM commande cm WHERE cm.client_id = c.id)
                           AS nombre_commandes,
                       (SELECT COUNT(*) FROM commande cm
                        WHERE cm.client_id = c.id
                          AND cm.statut IN (\'draft\', \'validated\'))
                           AS commandes_en_cours
                FROM client c
                WHERE ' . $where . '
                ORDER BY ' . $orderBy . ', c.id ASC
                LIMIT :limite OFFSET :offset';
        $params['limite'] = $limite;
        $params['offset'] = $offset;

        $rows = $this->query($sql, $params);
        if ($rows instanceof ActiveRecord) {
            return [];
        }

        $clients = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $clients[] = $row->getData();
            }
        }

        return $clients;
    }

    public function compter(string $recherche, string $filtre): int
    {
        [$where, $params] = $this->conditions($recherche, $filtre);

        return (int) $this->execute(
            'SELECT COUNT(*) FROM client c WHERE ' . $where,
            $params
        )->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT c.id, c.nom, c.prenom, c.email, c.telephone, c.adresse,
                       c.ville, c.notes, c.date_creation, c.date_modification,
                       (SELECT COUNT(*) FROM commande cm WHERE cm.client_id = c.id)
                           AS nombre_commandes
                FROM client c
                WHERE c.id = :id AND c.deleted_at IS NULL';
        $client = $this->query($sql, ['id' => $id], null, true);

        if (!$client instanceof self || !$client->isHydrated()) {
            return null;
        }

        return $client->getData();
    }

    public function emailExiste(string $email, ?int $exclureId = null): bool
    {
        $email = trim($email);
        if ($email === '') {
            return false;
        }

        $sql = 'SELECT 1 FROM client
                WHERE email = :email COLLATE NOCASE
                  AND deleted_at IS NULL';
        $params = ['email' => $email];

        if ($exclureId !== null) {
            $sql .= ' AND id <> :exclure_id';
            $params['exclure_id'] = $exclureId;
        }

        return $this->execute($sql, $params)->fetchColumn() !== false;
    }

    public function ajouter(
        string $nom,
        string $prenom,
        ?string $email,
        ?string $telephone,
        string $adresse,
        ?string $ville,
        ?string $notes,
        ?int $utilisateurId = null
    ): int {
        $email = $this->normalizeEmail($email);
        if ($this->emailExiste((string) $email)) {
            throw new DomainException('Un client actif utilise déjà cette adresse e-mail.');
        }

        $client = new self($this->databaseConnection);
        $client->copyFrom([
            'nom' => trim($nom),
            'prenom' => trim($prenom),
            'email' => $email,
            'telephone' => $this->normalizeOptional($telephone),
            'adresse' => trim($adresse),
            'ville' => $this->normalizeOptional($ville),
            'notes' => $this->normalizeOptional($notes),
            'utilisateur_id' => $utilisateurId !== null && $utilisateurId > 0
                ? $utilisateurId
                : null,
        ]);
        $client->insert();

        return (int) $client->id;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function trouverParUtilisateur(int $utilisateurId): ?array
    {
        if ($utilisateurId <= 0) {
            return null;
        }

        $row = $this->row(
            'SELECT * FROM client
             WHERE utilisateur_id = :utilisateur_id AND deleted_at IS NULL
             LIMIT 1',
            ['utilisateur_id' => $utilisateurId]
        );

        return $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function trouverParEmail(string $email): ?array
    {
        $email = $this->normalizeEmail($email);
        if ($email === null) {
            return null;
        }

        return $this->row(
            'SELECT * FROM client
             WHERE email = :email COLLATE NOCASE AND deleted_at IS NULL
             LIMIT 1',
            ['email' => $email]
        );
    }

    /**
     * Return the customer record for an application user, adopting an
     * existing manager-created customer with the same e-mail when possible.
     *
     * @param array<string, mixed> $utilisateur
     */
    public function pourUtilisateur(int $utilisateurId, array $utilisateur, string $adresse): int
    {
        if ($utilisateurId <= 0) {
            throw new DomainException('Utilisateur invalide.');
        }

        $adresse = trim($adresse);
        if ($adresse === '') {
            throw new DomainException('L’adresse de livraison est obligatoire.');
        }

        $nom = trim((string) ($utilisateur['nom'] ?? ''));
        $prenom = trim((string) ($utilisateur['prenom'] ?? ''));
        $email = $this->normalizeEmail((string) ($utilisateur['email'] ?? ''));
        $telephone = $this->normalizeOptional(
            isset($utilisateur['telephone']) ? (string) $utilisateur['telephone'] : null
        );
        $ville = $this->normalizeOptional(
            isset($utilisateur['ville']) ? (string) $utilisateur['ville'] : null
        );

        $client = $this->trouverParUtilisateur($utilisateurId);
        if ($client === null && $email !== null) {
            $client = $this->trouverParEmail($email);
        }

        if ($client !== null) {
            $clientId = (int) $client['id'];
            $lie = isset($client['utilisateur_id'])
                ? (int) $client['utilisateur_id']
                : 0;

            if ($lie > 0 && $lie !== $utilisateurId) {
                throw new DomainException(
                    'Cette adresse e-mail est déjà associée à un autre compte.'
                );
            }

            $this->execute(
                'UPDATE client
                 SET utilisateur_id = :utilisateur_id,
                     adresse = :adresse,
                     telephone = COALESCE(:telephone, telephone),
                     ville = COALESCE(:ville, ville),
                     date_modification = CURRENT_TIMESTAMP
                 WHERE id = :id',
                [
                    'utilisateur_id' => $utilisateurId,
                    'adresse' => $adresse,
                    'telephone' => $telephone,
                    'ville' => $ville,
                    'id' => $clientId,
                ]
            );

            return $clientId;
        }

        return $this->ajouter(
            $nom,
            $prenom,
            $email,
            $telephone,
            $adresse,
            $ville,
            'Client créé depuis un compte utilisateur.',
            $utilisateurId
        );
    }

    public function modifier(
        int $id,
        string $nom,
        string $prenom,
        ?string $email,
        ?string $telephone,
        string $adresse,
        ?string $ville,
        ?string $notes
    ): bool {
        $email = $this->normalizeEmail($email);
        if ($this->emailExiste((string) $email, $id)) {
            throw new DomainException('Un client actif utilise déjà cette adresse e-mail.');
        }

        $client = $this->eq('id', $id)->isNull('deleted_at')->find();
        if (!$client instanceof self || !$client->isHydrated()) {
            return false;
        }

        $client->copyFrom([
            'nom' => trim($nom),
            'prenom' => trim($prenom),
            'email' => $email,
            'telephone' => $this->normalizeOptional($telephone),
            'adresse' => trim($adresse),
            'ville' => $this->normalizeOptional($ville),
            'notes' => $this->normalizeOptional($notes),
            'date_modification' => date('Y-m-d H:i:s'),
        ]);
        $client->update();

        return true;
    }

    public function supprimerLogiquement(int $id): bool
    {
        $statement = $this->execute(
            'UPDATE client
             SET deleted_at = CURRENT_TIMESTAMP,
                 date_modification = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * @return array<int, array{id: int, nom: string, prenom: string}>
     */
    public function optionsActifs(): array
    {
        $rows = $this->query(
            'SELECT id, nom, prenom FROM client
             WHERE deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE ASC, prenom COLLATE NOCASE ASC'
        );
        if ($rows instanceof ActiveRecord) {
            return [];
        }

        $options = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $data = $row->getData();
                $options[] = [
                    'id' => (int) $data['id'],
                    'nom' => (string) $data['nom'],
                    'prenom' => (string) $data['prenom'],
                ];
            }
        }

        return $options;
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function conditions(string $recherche, string $filtre): array
    {
        $where = 'c.deleted_at IS NULL';
        $params = [];

        if ($recherche !== '') {
            $where .= ' AND (
                c.nom LIKE :recherche
                OR c.prenom LIKE :recherche
                OR c.email LIKE :recherche
                OR c.telephone LIKE :recherche
                OR c.adresse LIKE :recherche
                OR c.ville LIKE :recherche
            )';
            $params['recherche'] = '%' . $recherche . '%';
        }

        if ($filtre === 'avec_commandes') {
            $where .= ' AND EXISTS (
                SELECT 1 FROM commande cm WHERE cm.client_id = c.id
            )';
        } elseif ($filtre === 'sans_commandes') {
            $where .= ' AND NOT EXISTS (
                SELECT 1 FROM commande cm WHERE cm.client_id = c.id
            )';
        }

        return [$where, $params];
    }

    /**
     * @return array<int, string>
     */
    public static function filtresValides(): array
    {
        return self::FILTRES;
    }

    /**
     * @return array<string, string>
     */
    public static function tris(): array
    {
        return [
            'nom_asc' => 'Nom (A à Z)',
            'nom_desc' => 'Nom (Z à A)',
            'date_desc' => 'Plus récents',
            'date_asc' => 'Plus anciens',
            'commandes_desc' => 'Plus de commandes',
            'commandes_asc' => 'Moins de commandes',
        ];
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

    private function normalizeEmail(?string $email): ?string
    {
        $email = $email === null ? '' : trim($email);

        return $email === '' ? null : mb_strtolower($email);
    }

    private function normalizeOptional(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }
}
