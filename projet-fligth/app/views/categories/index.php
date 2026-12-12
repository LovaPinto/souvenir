<?php
/**
 * @var array<int, array<string, mixed>> $categories
 * @var string $recherche
 */

require __DIR__ . '/../layouts/header.php';

$messages = [
    'ajout' => 'La catégorie a été ajoutée avec succès.',
    'modification' => 'La catégorie a été modifiée avec succès.',
    'suppression' => 'La catégorie a été supprimée avec succès.'
];

$success = $_GET['success'] ?? '';

$recherche = $recherche ?? '';
$filtre = $filtre ?? 'tous';
$page = $page ?? 1;
$nombrePages = $nombrePages ?? 1;
$total = $total ?? count($categories ?? []);

?>

<!-- EN-TETE DE LA PAGE -->

<section class="page-heading">

    <div>
        <h1>Mes catégories</h1>
        <p>Organisez vos souvenirs par catégorie.</p>
    </div>

    <a href="/categories/ajouter" class="btn-primary">
        + Ajouter une catégorie
    </a>

</section>

<!-- MESSAGES DE SUCCES -->

<?php if (is_string($success) && isset($messages[$success])): ?>

    <div class="alert-success">

        ✓ <?= htmlspecialchars(
            $messages[$success],
            ENT_QUOTES,
            'UTF-8'
        ) ?>

    </div>

<?php endif; ?>

<!-- LISTE DES CATEGORIES -->

<section class="panel">

    <!-- BARRE DE RECHERCHE -->

    <form method="GET" action="/categories" class="search-form">

        <input
            type="search"
            name="recherche"
            placeholder="Rechercher une catégorie..."
            value="<?= htmlspecialchars(
                $recherche,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <!-- FILTRE PAR NOMBRE DE SOUVENIRS -->

        <select name="filtre">

            <option
                value="tous"
                <?= $filtre === 'tous' ? 'selected' : '' ?>
            >
                Toutes les catégories
            </option>

            <option
                value="avec"
                <?= $filtre === 'avec' ? 'selected' : '' ?>
            >
                Avec souvenirs
            </option>

            <option
                value="sans"
                <?= $filtre === 'sans' ? 'selected' : '' ?>
            >
                Sans souvenir
            </option>

        </select>

        <button type="submit" class="btn-primary">
            Rechercher
        </button>

        <a href="/categories" class="btn-secondary">
            Réinitialiser
        </a>

    </form>

    <p class="result-count">

        <?= (int) $total ?> catégorie(s) trouvée(s)

    </p>

    <!-- TABLEAU DES CATEGORIES -->

    <div class="table-container">

        <table class="data-table">

            <thead>

                <tr>
                    <th>Catégorie</th>
                    <th>Nombre de souvenirs</th>
                    <th>Date de création</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <!-- SI AUCUNE CATEGORIE -->

                <?php if (empty($categories)): ?>

                    <tr>

                        <td colspan="4" class="empty-state">

                            Aucune catégorie trouvée.

                        </td>

                    </tr>

                <?php endif; ?>

                <!-- AFFICHAGE DYNAMIQUE -->

                <?php foreach ($categories as $categorie): ?>

                    <tr>

                        <!-- NOM DE LA CATEGORIE -->

                        <td>

                            <span class="category-icon">▣</span>

                            <?= htmlspecialchars(
                                $categorie['nom'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </td>

                        <!-- NOMBRE DE SOUVENIRS -->

                        <td>

                            <span class="count-badge">

                                <?= (int) $categorie['nombre_souvenirs'] ?>

                                souvenir(s)

                            </span>

                        </td>

                        <!-- DATE DE CREATION -->

                        <td>

                            <?= htmlspecialchars(
                                $categorie['date_creation'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </td>

                        <!-- ACTIONS -->

                        <td class="table-actions">

                            <a
                                href="/categories/<?= (int) $categorie['id'] ?>/modifier"
                                class="btn-edit"
                            >
                                Modifier
                            </a>

                            <a
                                href="/categories/<?= (int) $categorie['id'] ?>/supprimer"
                                class="btn-delete"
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

                $url = '/categories?' . http_build_query([
                    'recherche' => $recherche,
                    'filtre' => $filtre,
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

<!-- PIED DE PAGE -->

<?php require __DIR__ . '/../layouts/footer.php'; ?>