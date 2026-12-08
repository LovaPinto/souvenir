<?php
/**
 * @var string $csrf
 * @var string $recherche
 * @var int $total
 * @var int $totalResultats
 * @var int $nombrePages
 * @var int $page
 * @var array<int, array{
 *     id: int|string,
 *     titre: string,
 *     categorie_nom: string,
 *     date_souvenir: string,
 *     lieu: string|null,
 *     favori: int|string,
 *     deleted_at: string
 * }> $souvenirs
 */
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="page-heading">

    <div>
        <h1>Corbeille</h1>
        <p>Les souvenirs supprimés peuvent être restaurés ou effacés définitivement.</p>
    </div>

    <?php if ($total > 0): ?>
        <a href="/corbeille/vider" class="btn-danger">
            Vider la corbeille
        </a>
    <?php endif; ?>

</section>

<?php if (($_GET['success'] ?? '') === 'restauration'): ?>
    <div class="alert-success">Le souvenir a été restauré.</div>
<?php elseif (($_GET['success'] ?? '') === 'suppression'): ?>
    <div class="alert-success">Le souvenir a été supprimé définitivement.</div>
<?php elseif (($_GET['success'] ?? '') === 'vidage'): ?>
    <div class="alert-success">La corbeille a été vidée.</div>
<?php endif; ?>

<section class="panel">

    <form
        method="GET"
        action="/corbeille"
        class="search-form"
    >

        <input
            type="search"
            name="recherche"
            placeholder="Rechercher dans la corbeille..."
            value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit" class="btn-primary">
            Rechercher
        </button>

        <a href="/corbeille" class="btn-secondary">
            Réinitialiser
        </a>

    </form>

    <p class="result-count">
        <?= $total ?> souvenir(s) dans la corbeille
        <?php if ($recherche !== ''): ?>
            — <?= $totalResultats ?> résultat(s) pour cette recherche
        <?php endif; ?>
    </p>

    <div class="table-container">

        <table class="data-table">

            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Catégorie</th>
                    <th>Date du souvenir</th>
                    <th>Supprimé le</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($souvenirs)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            Aucun souvenir dans la corbeille.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($souvenirs as $souvenir): ?>
                    <tr>
                        <td>
                            <strong>
                                <?= htmlspecialchars(
                                    $souvenir['titre'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>
                        </td>

                        <td>
                            <span class="count-badge">
                                <?= htmlspecialchars(
                                    $souvenir['categorie_nom'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $souvenir['date_souvenir'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $souvenir['deleted_at'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td class="table-actions">
                            <form
                                class="table-action-form"
                                method="POST"
                                action="/corbeille/<?= (int) $souvenir['id'] ?>/restaurer"
                            >
                                <input
                                    type="hidden"
                                    name="csrf"
                                    value="<?= htmlspecialchars(
                                        $csrf,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                >
                                <button type="submit" class="btn-primary">
                                    Restaurer
                                </button>
                            </form>

                            <a
                                class="btn-delete"
                                href="/corbeille/<?= (int) $souvenir['id'] ?>/supprimer"
                            >
                                Supprimer définitivement
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php if ($nombrePages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $nombrePages; $i++): ?>
                <?php
                $url = '/corbeille?' . http_build_query([
                    'recherche' => $recherche,
                    'page' => $i,
                ]);
                ?>
                <a
                    href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                    class="page-link <?= $page === $i ? 'active' : '' ?>"
                >
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
