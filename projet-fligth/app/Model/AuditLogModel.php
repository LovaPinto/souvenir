<?php

declare(strict_types=1);

namespace App\Model;

use InvalidArgumentException;
use PDO;
use RuntimeException;

class AuditLogModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function recordFailedLogin(?int $subjectUserId): void
    {
        $this->insert(
            null,
            $subjectUserId,
            'login_failed',
            'authentication',
            $subjectUserId,
            null
        );
    }

    public function recordRoleChange(
        int $actorUserId,
        int $subjectUserId,
        string $oldRole,
        string $newRole
    ): void {
        $oldRole = strtoupper($oldRole);
        $newRole = strtoupper($newRole);
        $roleStatement = $this->db->prepare(
            'SELECT 1 FROM role WHERE nom = :nom LIMIT 1'
        );

        foreach ([$oldRole, $newRole] as $role) {
            $roleStatement->execute([':nom' => $role]);
            if ($roleStatement->fetchColumn() === false) {
                throw new InvalidArgumentException('Cannot log an invalid role change.');
            }
        }

        $this->insert(
            $actorUserId,
            $subjectUserId,
            'role_changed',
            'user',
            $subjectUserId,
            [
                'old_role' => $oldRole,
                'new_role' => $newRole,
            ]
        );
    }

    public function recordSoftDeletion(
        int $actorUserId,
        string $targetType,
        int $targetId,
        ?int $subjectUserId = null
    ): void {
        if (!in_array($targetType, ['user', 'memory'], true)) {
            throw new InvalidArgumentException('Invalid soft-deletion target type.');
        }

        $this->insert(
            $actorUserId,
            $subjectUserId,
            'soft_delete',
            $targetType,
            $targetId,
            null
        );
    }

    public function recordPermanentDeletion(
        ?int $actorUserId,
        string $targetType,
        int $targetId
    ): void {
        if ($targetType !== 'category') {
            throw new InvalidArgumentException('Invalid permanent-deletion target type.');
        }

        $this->insert(
            $actorUserId,
            null,
            'permanent_delete',
            $targetType,
            $targetId,
            null
        );
    }

    /**
     * @param array<string,string>|null $details
     */
    private function insert(
        ?int $actorUserId,
        ?int $subjectUserId,
        string $action,
        string $targetType,
        ?int $targetId,
        ?array $details
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO "AuditLog"
                (actor_user_id, subject_user_id, action, target_type, target_id, details)
             VALUES
                (:actor_user_id, :subject_user_id, :action, :target_type, :target_id, :details)'
        );
        $stmt->execute([
            ':actor_user_id' => $actorUserId,
            ':subject_user_id' => $subjectUserId,
            ':action' => $action,
            ':target_type' => $targetType,
            ':target_id' => $targetId,
            ':details' => $details === null
                ? null
                : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getEntries(
        string $action,
        ?int $userId,
        ?string $dateFrom,
        ?string $dateToExclusive,
        int $limit,
        int $offset
    ): array {
        [$where, $params] = $this->buildFilters(
            $action,
            $userId,
            $dateFrom,
            $dateToExclusive
        );

        $stmt = $this->db->prepare(
            'SELECT
                log.id,
                log.actor_user_id,
                actor.nom AS actor_nom,
                actor.prenom AS actor_prenom,
                log.subject_user_id,
                subject.nom AS subject_nom,
                subject.prenom AS subject_prenom,
                log.action,
                log.target_type,
                log.target_id,
                log.details,
                log.created_at
             FROM "AuditLog" log
             LEFT JOIN utilisateur actor ON actor.id = log.actor_user_id
             LEFT JOIN utilisateur subject ON subject.id = log.subject_user_id
             WHERE ' . $where . '
             ORDER BY log.id DESC
             LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countEntries(
        string $action,
        ?int $userId,
        ?string $dateFrom,
        ?string $dateToExclusive
    ): int {
        [$where, $params] = $this->buildFilters(
            $action,
            $userId,
            $dateFrom,
            $dateToExclusive
        );

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "AuditLog" log WHERE ' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int,array{id:int,nom:string,prenom:string}>
     */
    public function getUsers(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nom, prenom FROM utilisateur ORDER BY nom, prenom, id'
        );

        if ($stmt === false) {
            throw new RuntimeException('Unable to load users for the audit log filter.');
        }

        /** @var array<int,array{id:int,nom:string,prenom:string}> $users */
        $users = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $users[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'prenom' => (string) $row['prenom'],
            ];
        }

        return $users;
    }

    /**
     * @return array{0:string,1:array<string,int|string>}
     */
    private function buildFilters(
        string $action,
        ?int $userId,
        ?string $dateFrom,
        ?string $dateToExclusive
    ): array {
        $conditions = ['1 = 1'];
        $params = [];

        if ($action !== '') {
            $conditions[] = 'log.action = :action';
            $params[':action'] = $action;
        }

        if ($userId !== null) {
            $conditions[] = '(log.actor_user_id = :actor_user_id OR log.subject_user_id = :subject_user_id)';
            $params[':actor_user_id'] = $userId;
            $params[':subject_user_id'] = $userId;
        }

        if ($dateFrom !== null) {
            $conditions[] = 'log.created_at >= :date_from';
            $params[':date_from'] = $dateFrom;
        }

        if ($dateToExclusive !== null) {
            $conditions[] = 'log.created_at < :date_to';
            $params[':date_to'] = $dateToExclusive;
        }

        return [implode(' AND ', $conditions), $params];
    }
}
