<?php
/**
 * @var string $csrf
 * @var string $recherche
 * @var int $total
 * @var int $nombrePages
 * @var int $page
 * @var array<int, array{
 *     id: int|string,
 *     titre: string,
 *     categorie_nom: string,
 *     date_souvenir: string,
 *     lieu: string|null,
 *     favori: int|string
 * }> $souvenirs
 */
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="page-heading">

    <div>
        <h1>Mes favoris</h1>
        <p>Retrouvez les souvenirs que vous avez ajoutés à vos favoris.</p>
    </div>

</section>

<section class="panel">

    <form
        method="GET"
        action="/favoris"
        class="search-form"
    >

        <input
            type="search"
            name="recherche"
            placeholder="Rechercher un favori..."
            value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit" class="btn-primary">
            Rechercher
        </button>

        <a href="/favoris" class="btn-secondary">
            Réinitialiser
        </a>

    </form>

    <p class="result-count">
        <?= $total ?> favori(s) trouvé(s)
    </p>

    <div class="table-container">

        <table class="data-table">

            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Catégorie</th>
                    <th>Date</th>
                    <th>Lieu</th>
                    <th>Favori</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($souvenirs)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            Aucun favori trouvé.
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
                                $souvenir['lieu'] ?: 'Non renseigné',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <form
                                class="favorite-form"
                                method="POST"
                                action="/souvenirs/<?= (int) $souvenir['id'] ?>/favori"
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
                                <input
                                    type="hidden"
                                    name="retour"
                                    value="favoris"
                                >
                                <button
                                    type="submit"
                                    class="favorite-icon favorite-toggle"
                                    aria-label="Retirer des favoris"
                                >
                                    ♥
                                </button>
                            </form>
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
                $url = '/favoris?' . http_build_query([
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
