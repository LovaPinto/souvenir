<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLogModel;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;

class AdminJournalController
{
    private const PAGE_SIZE = 20;

    /** @var array<string,string> */
    private const ACTION_LABELS = [
        'login_failed' => 'Connexion échouée',
        'soft_delete' => 'Suppression logique',
        'permanent_delete' => 'Suppression définitive',
        'role_changed' => 'Changement de rôle',
    ];

    private Engine $app;

    private AuditLogModel $auditLog;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->auditLog = new AuditLogModel($db);
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $errors = [];

        $actionInput = $query['action'] ?? '';
        $action = is_string($actionInput) ? $actionInput : '';
        if ($action !== '' && !array_key_exists($action, self::ACTION_LABELS)) {
            $errors[] = 'Le filtre par action est invalide.';
            $action = '';
        }

        $userInput = $query['user_id'] ?? '';
        $userId = null;
        if (is_string($userInput) && $userInput !== '') {
            if (ctype_digit($userInput) && (int) $userInput > 0) {
                $userId = (int) $userInput;
            } else {
                $errors[] = 'Le filtre par utilisateur est invalide.';
            }
        }

        $dateFromInput = $query['date_from'] ?? '';
        $dateToInput = $query['date_to'] ?? '';
        $dateFrom = is_string($dateFromInput) ? trim($dateFromInput) : '';
        $dateTo = is_string($dateToInput) ? trim($dateToInput) : '';
        $dateFromValue = $this->parseDate($dateFrom);
        $dateToValue = $this->parseDate($dateTo);

        if ($dateFrom !== '' && $dateFromValue === null) {
            $errors[] = 'La date de début est invalide.';
            $dateFrom = '';
        }
        if ($dateTo !== '' && $dateToValue === null) {
            $errors[] = 'La date de fin est invalide.';
            $dateTo = '';
        }
        if (
            $dateFromValue !== null &&
            $dateToValue !== null &&
            $dateFromValue > $dateToValue
        ) {
            $errors[] = 'La date de début doit précéder ou égaler la date de fin.';
            $dateFrom = '';
            $dateTo = '';
            $dateFromValue = null;
            $dateToValue = null;
        }

        $pageInput = $query['page'] ?? '1';
        $page = is_scalar($pageInput) ? max(1, (int) $pageInput) : 1;
        $dateFromSql = $dateFromValue === null
            ? null
            : $dateFromValue->format('Y-m-d 00:00:00');
        $dateToExclusive = $dateToValue === null
            ? null
            : $dateToValue->modify('+1 day')->format('Y-m-d 00:00:00');

        $total = $this->auditLog->countEntries(
            $action,
            $userId,
            $dateFromSql,
            $dateToExclusive
        );
        $pageCount = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $pageCount);

        $entries = $this->auditLog->getEntries(
            $action,
            $userId,
            $dateFromSql,
            $dateToExclusive,
            self::PAGE_SIZE,
            ($page - 1) * self::PAGE_SIZE
        );

        foreach ($entries as &$entry) {
            $entry['action_label'] = self::ACTION_LABELS[(string) $entry['action']]
                ?? 'Action inconnue';
            $entry['actor_label'] = $this->userLabel(
                (string) ($entry['actor_prenom'] ?? ''),
                (string) ($entry['actor_nom'] ?? ''),
                'Non connecté'
            );
            $entry['target_label'] = $this->targetLabel($entry);
            $entry['details_summary'] = $this->detailsSummary($entry);
        }
        unset($entry);

        $filterQuery = http_build_query(array_filter([
            'action' => $action,
            'user_id' => $userId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ], static function ($value): bool {
            return $value !== null && $value !== '';
        }));

        $this->app->render('admin/journal', [
            'title' => 'Journal des actions sensibles',
            'entries' => $entries,
            'actions' => self::ACTION_LABELS,
            'users' => $this->auditLog->getUsers(),
            'filters' => [
                'action' => $action,
                'user_id' => $userId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'errors' => $errors,
            'total' => $total,
            'page' => $page,
            'page_count' => $pageCount,
            'filter_query' => $filterQuery,
        ]);
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value
            ? $date
            : null;
    }

    /**
     * @param array<string,mixed> $entry
     */
    private function targetLabel(array $entry): string
    {
        $targetType = (string) ($entry['target_type'] ?? '');
        $labels = [
            'authentication' => 'Authentification',
            'user' => 'Utilisateur',
            'memory' => 'Souvenir',
            'category' => 'Catégorie',
        ];
        $label = $labels[$targetType] ?? 'Cible';

        $subject = $this->userLabel(
            (string) ($entry['subject_prenom'] ?? ''),
            (string) ($entry['subject_nom'] ?? ''),
            ''
        );
        if ($subject !== '') {
            return $label . ' — ' . $subject;
        }

        $targetId = $entry['target_id'] ?? null;

        return $targetId === null ? $label : $label . ' #' . (int) $targetId;
    }

    /**
     * @param array<string,mixed> $entry
     */
    private function detailsSummary(array $entry): string
    {
        if (($entry['action'] ?? null) !== 'role_changed') {
            return '';
        }

        $details = json_decode((string) ($entry['details'] ?? ''), true);
        if (
            !is_array($details) ||
            !is_string($details['old_role'] ?? null) ||
            !is_string($details['new_role'] ?? null)
        ) {
            return '';
        }

        return $details['old_role'] . ' → ' . $details['new_role'];
    }

    private function userLabel(
        string $firstName,
        string $lastName,
        string $fallback
    ): string
    {
        $name = trim((string) $firstName . ' ' . (string) $lastName);

        return $name !== '' ? $name : $fallback;
    }
}
