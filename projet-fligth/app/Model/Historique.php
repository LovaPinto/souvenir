<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * User activity timeline (souvenirs, orders, profile, settings).
 *
 * @property int $id
 * @property int|null $souvenir_id
 * @property int $utilisateur_id
 * @property string $action
 * @property string $date_action
 */
class Historique extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'historique');
    }

    public function enregistrer(int $utilisateurId, string $action, ?int $souvenirId = null): void
    {
        if ($utilisateurId <= 0) {
            return;
        }

        $action = trim($action);
        if ($action === '') {
            return;
        }

        $this->execute(
            'INSERT INTO historique (souvenir_id, utilisateur_id, action)
             VALUES (:souvenir_id, :utilisateur_id, :action)',
            [
                'souvenir_id' => $souvenirId !== null && $souvenirId > 0 ? $souvenirId : null,
                'utilisateur_id' => $utilisateurId,
                'action' => $action,
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listerPour(int $utilisateurId, int $limite, int $offset): array
    {
        $rows = $this->query(
            'SELECT id, souvenir_id, utilisateur_id, action, date_action
             FROM historique
             WHERE utilisateur_id = :utilisateur_id
             ORDER BY date_action DESC, id DESC
             LIMIT :limite OFFSET :offset',
            [
                'utilisateur_id' => $utilisateurId,
                'limite' => $limite,
                'offset' => $offset,
            ]
        );

        return $this->hydrateMany($rows);
    }

    public function compterPour(int $utilisateurId): int
    {
        return (int) $this->execute(
            'SELECT COUNT(*) FROM historique WHERE utilisateur_id = :utilisateur_id',
            ['utilisateur_id' => $utilisateurId]
        )->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function derniersPour(int $utilisateurId, int $limite = 6): array
    {
        return $this->listerPour($utilisateurId, $limite, 0);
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
