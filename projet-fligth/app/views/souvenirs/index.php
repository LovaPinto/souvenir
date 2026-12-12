<?php
/**
 * @var string $csrf
 * @var array<int, array<string, mixed>> $categories
 * @var int $categorieId
 * @var int $nombrePages
 * @var int $page
 * @var string $recherche
 * @var int $total
 * @var string $tri
 */
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="page-heading">

    <div>
        <h1>Mes souvenirs</h1>
        <p>Retrouvez tous vos moments précieux.</p>
    </div>

    <a href="/souvenirs/ajouter" class="btn-primary">
        + Ajouter un souvenir
    </a>

</section>

<?php if (($_GET['success'] ?? '') === 'ajout'): ?>

    <div class="alert-success">

        ✓ Le souvenir a été ajouté avec succès.

    </div>

<?php endif; ?>




<section class="panel">

    <!-- RECHERCHE ET FILTRES -->

    <form
        method="GET"
        action="/souvenirs"
        class="search-form"
    >

        <input
            type="search"
            name="recherche"
            placeholder="Rechercher un souvenir..."
            value="<?= htmlspecialchars(
                $recherche,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <!-- FILTRE PAR CATEGORIE -->

        <select name="categorie">

            <option value="0">
                Toutes les catégories
            </option>

            <?php foreach ($categories as $categorie): ?>

                <option
                    value="<?= (int) $categorie['id'] ?>"
                    <?= $categorieId === (int) $categorie['id']
                        ? 'selected' : '' ?>
                >

                    <?= htmlspecialchars(
                        $categorie['nom'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <!-- TRI -->

        <select name="tri">

            <option
                value="recent"
                <?= $tri === 'recent' ? 'selected' : '' ?>
            >
                Plus récents
            </option>

            <option
                value="ancien"
                <?= $tri === 'ancien' ? 'selected' : '' ?>
            >
                Plus anciens
            </option>

            <option
                value="titre"
                <?= $tri === 'titre' ? 'selected' : '' ?>
            >
                Titre A-Z
            </option>

        </select>

        <button type="submit" class="btn-primary">
            Rechercher
        </button>

        <a href="/souvenirs" class="btn-secondary">
            Réinitialiser
        </a>

    </form>

    <p class="result-count">

        <?= $total ?> souvenir(s) trouvé(s)

    </p>

    <!-- TABLEAU DES SOUVENIRS -->

    <div class="table-container">

        <table class="data-table">

            <thead>

                <tr>
                    <th>Titre</th>
                    <th>Catégorie</th>
                    <th>Date</th>
                    <th>Lieu</th>
                    <th>Favori</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if (empty($souvenirs)): ?>

                    <tr>
                        <td colspan="6" class="empty-state">

                            Aucun souvenir trouvé.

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
                                    value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <input
                                    type="hidden"
                                    name="retour"
                                    value="souvenirs"
                                >
                                <button
                                    type="submit"
                                    class="favorite-icon favorite-toggle"
                                    aria-label="<?= (int) $souvenir['favori'] === 1
                                        ? 'Retirer des favoris'
                                        : 'Ajouter aux favoris' ?>"
                                >
                                    <?= (int) $souvenir['favori'] === 1
                                        ? '♥' : '♡' ?>
                                </button>
                            </form>

                        </td>

                        <td class="table-actions">

                            <a
                                class="btn-view"
                                href="/souvenirs/<?= (int) $souvenir['id'] ?>"
                            >
                                Voir
                            </a>

                            <a
                                class="btn-edit"
                                href="/souvenirs/<?= (int) $souvenir['id'] ?>/modifier"
                            >
                                Modifier
                            </a>

                            <a
                                class="btn-delete"
                                href="/souvenirs/<?= (int) $souvenir['id'] ?>/supprimer"
                            >
                                Supprimer
                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <!-- PAGINATION -->

    <?php if ($nombrePages > 1): ?>

        <div class="pagination">

            <?php for ($i = 1; $i <= $nombrePages; $i++): ?>

                <?php

                $url = '/souvenirs?' . http_build_query([
                    'recherche' => $recherche,
                    'categorie' => $categorieId,
                    'tri' => $tri,
                    'page' => $i
                ]);

                ?>

                <a
                    href="<?= htmlspecialchars(
                        $url,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    class="page-link <?= $page === $i ? 'active' : '' ?>"
                >

                    <?= $i ?>

                </a>

            <?php endfor; ?>

        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>