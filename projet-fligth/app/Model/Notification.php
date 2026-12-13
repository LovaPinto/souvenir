<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * In-app notification shown in the user header bell.
 *
 * @property int $id
 * @property int $utilisateur_id
 * @property int|null $commande_id
 * @property string $type
 * @property string $message
 * @property int $lue
 * @property string $date_creation
 * @property string|null $date_lecture
 * @property string|null $commande_reference
 */
class Notification extends ActiveRecord
{
    public const TYPE_CONFIRMATION = 'commande_confirmation';
    public const TYPE_VALIDATION = 'commande_validation';
    public const TYPE_LIVRAISON = 'commande_livraison';
    public const TYPE_ANNULATION = 'commande_annulation';

    /**
     * Messages are intentionally centralised so every event stored in the
     * database uses the wording requested by the customer.
     *
     * @var array<string, string>
     */
    public const MESSAGES = [
        self::TYPE_CONFIRMATION =>
            'Votre commande a bien été enregistrée. Veuillez patienter pendant sa validation.',
        self::TYPE_VALIDATION =>
            'Votre commande a été acceptée. Elle va être préparée.',
        self::TYPE_LIVRAISON =>
            'Votre commande a bien été livrée. Merci pour votre achat !',
        self::TYPE_ANNULATION =>
            'Votre commande a été annulée.',
    ];

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'notification');
    }

    /**
     * Create a notification when the user has enabled in-app alerts.
     */
    public function creer(
        int $utilisateurId,
        ?int $commandeId,
        string $type,
        string $message
    ): void {
        if ($utilisateurId <= 0 || !isset(self::MESSAGES[$type])) {
            return;
        }

        $message = trim($message);
        if ($message === '' || !$this->notificationsActives($utilisateurId)) {
            return;
        }

        $this->execute(
            'INSERT INTO notification (utilisateur_id, commande_id, type, message)
             VALUES (:utilisateur_id, :commande_id, :type, :message)',
            [
                'utilisateur_id' => $utilisateurId,
                'commande_id' => $commandeId !== null && $commandeId > 0 ? $commandeId : null,
                'type' => $type,
                'message' => $message,
            ]
        );
    }

    /**
     * Notify the user account linked to the order's customer record.
     */
    public function creerPourCommande(int $commandeId, string $type): void
    {
        if ($commandeId <= 0 || !isset(self::MESSAGES[$type])) {
            return;
        }

        $destinataire = $this->row(
            'SELECT c.utilisateur_id AS utilisateur_id
             FROM commande cmd
             INNER JOIN client c ON c.id = cmd.client_id
             WHERE cmd.id = :commande_id',
            ['commande_id' => $commandeId]
        );

        $utilisateurId = $destinataire !== null
            ? (int) ($destinataire['utilisateur_id'] ?? 0)
            : 0;
        if ($utilisateurId <= 0) {
            return;
        }

        $this->creer(
            $utilisateurId,
            $commandeId,
            $type,
            self::MESSAGES[$type]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listerPour(int $utilisateurId, int $limite = 50, int $offset = 0): array
    {
        if ($utilisateurId <= 0) {
            return [];
        }

        $rows = $this->query(
            'SELECT n.id, n.utilisateur_id, n.commande_id, n.type, n.message,
                    n.lue, n.date_creation, n.date_lecture,
                    c.reference AS commande_reference
             FROM notification n
             LEFT JOIN commande c ON c.id = n.commande_id
             WHERE n.utilisateur_id = :utilisateur_id
             ORDER BY n.lue ASC, n.date_creation DESC, n.id DESC
             LIMIT :limite OFFSET :offset',
            [
                'utilisateur_id' => $utilisateurId,
                'limite' => max(1, $limite),
                'offset' => max(0, $offset),
            ]
        );

        return $this->hydrateMany($rows);
    }

    public function compterPour(int $utilisateurId): int
    {
        if ($utilisateurId <= 0) {
            return 0;
        }

        return (int) $this->execute(
            'SELECT COUNT(*) FROM notification WHERE utilisateur_id = :utilisateur_id',
            ['utilisateur_id' => $utilisateurId]
        )->fetchColumn();
    }

    public function compterNonLues(int $utilisateurId): int
    {
        if ($utilisateurId <= 0) {
            return 0;
        }

        return (int) $this->execute(
            'SELECT COUNT(*) FROM notification
             WHERE utilisateur_id = :utilisateur_id AND lue = 0',
            ['utilisateur_id' => $utilisateurId]
        )->fetchColumn();
    }

    public function marquerLue(int $id, int $utilisateurId): bool
    {
        if ($id <= 0 || $utilisateurId <= 0) {
            return false;
        }

        $statement = $this->execute(
            'UPDATE notification
             SET lue = 1, date_lecture = CURRENT_TIMESTAMP
             WHERE id = :id
               AND utilisateur_id = :utilisateur_id
               AND lue = 0',
            ['id' => $id, 'utilisateur_id' => $utilisateurId]
        );

        return $statement->rowCount() === 1;
    }

    public function marquerToutesLues(int $utilisateurId): int
    {
        if ($utilisateurId <= 0) {
            return 0;
        }

        $statement = $this->execute(
            'UPDATE notification
             SET lue = 1, date_lecture = CURRENT_TIMESTAMP
             WHERE utilisateur_id = :utilisateur_id
               AND lue = 0',
            ['utilisateur_id' => $utilisateurId]
        );

        return $statement->rowCount();
    }

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_CONFIRMATION => 'Commande enregistrée',
            self::TYPE_VALIDATION => 'Commande validée',
            self::TYPE_LIVRAISON => 'Commande livrée',
            self::TYPE_ANNULATION => 'Commande annulée',
        ];
    }

    private function notificationsActives(int $utilisateurId): bool
    {
        $statement = $this->execute(
            'SELECT notifications_app FROM utilisateur WHERE id = :id',
            ['id' => $utilisateurId]
        );
        $value = $statement->fetchColumn();

        return $value !== false && (int) $value === 1;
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
}
