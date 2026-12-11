<?php
/** @var array<int,string> $errors */
$errors = $errors ?? [];
/** @var array<string,string> $actions */
$actions = $actions ?? [];
/** @var array<int,array{id:int,nom:string,prenom:string}> $users */
$users = $users ?? [];
/** @var array{action:string,user_id:int|null,date_from:string,date_to:string} $filters */
$filters = $filters ?? [
    'action' => '',
    'user_id' => null,
    'date_from' => '',
    'date_to' => '',
];
/** @var array<int,array<string,mixed>> $entries */
$entries = $entries ?? [];
$total = (int) ($total ?? 0);
$page = (int) ($page ?? 1);
$page_count = (int) ($page_count ?? 1);
$filter_query = (string) ($filter_query ?? '');

require __DIR__ . '/../layouts/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Journal des actions sensibles</h1>
        <p>Consultez les connexions échouées, changements de rôle et suppressions enregistrés.</p>
    </div>
</section>

<?php foreach ($errors as $error): ?>
    <div class="alert-error" role="alert">
        <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endforeach; ?>

<section class="panel">
    <form class="search-form audit-filters" method="GET" action="/admin/journal">
        <div>
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $key => $label): ?>
                    <option
                        value="<?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $filters['action'] === $key ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="user_id">Utilisateur</label>
            <select id="user_id" name="user_id">
                <option value="">Tous les utilisateurs</option>
                <?php foreach ($users as $user): ?>
                    <option
                        value="<?= (int) $user['id'] ?>"
                        <?= $filters['user_id'] === (int) $user['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $user['prenom'] . ' ' . $user['nom'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="date_from">Du</label>
            <input
                id="date_from"
                type="date"
                name="date_from"
                value="<?= htmlspecialchars($filters['date_from'], ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>
        <div>
            <label for="date_to">Au</label>
            <input
                id="date_to"
                type="date"
                name="date_to"
                value="<?= htmlspecialchars($filters['date_to'], ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>
        <div class="audit-filter-actions">
            <button type="submit" class="btn-primary">Filtrer</button>
            <a href="/admin/journal" class="btn-secondary">Réinitialiser</a>
        </div>
    </form>

    <p class="result-count"><?= (int) $total ?> action(s) trouvée(s)</p>

    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Action</th>
                    <th>Déclenchée par</th>
                    <th>Cible</th>
                    <th>Détail</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($entries === []): ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            Aucune action ne correspond à ces filtres.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($entries as $entry): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $entry['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $entry['action_label'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $entry['actor_label'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $entry['target_label'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $entry['details_summary'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($page_count > 1): ?>
        <?php
        $previousUrl = '/admin/journal?'
            . ($filter_query !== '' ? $filter_query . '&' : '')
            . 'page=' . max(1, $page - 1);
        $nextUrl = '/admin/journal?'
            . ($filter_query !== '' ? $filter_query . '&' : '')
            . 'page=' . min($page_count, $page + 1);
        ?>
        <nav class="audit-pagination" aria-label="Pagination du journal">
            <?php if ($page > 1): ?>
                <a class="btn-secondary" href="<?= htmlspecialchars($previousUrl, ENT_QUOTES, 'UTF-8') ?>">
                    Précédent
                </a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $page_count ?></span>
            <?php if ($page < $page_count): ?>
                <a class="btn-secondary" href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>">
                    Suivant
                </a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
