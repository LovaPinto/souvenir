<?php
/**
 * @var string $csrf
 * @var string $erreur
 * @var string $nom
 */
require __DIR__ . '/../layouts/header.php';
?>

<section class="page-heading">

    <div>
        <h1>Ajouter une catégorie</h1>

        <p>
            Créez une catégorie pour organiser vos souvenirs.
        </p>
    </div>

    <a href="/categories" class="btn-secondary">
        ← Retour aux catégories
    </a>

</section>

<!-- FORMULAIRE D'AJOUT -->

<section class="panel form-panel">

    <div class="form-heading">

        <div class="form-icon">＋</div>

        <h2>Nouvelle catégorie</h2>

        <p>Renseignez les informations ci-dessous.</p>

    </div>

    <!-- MESSAGE D'ERREUR -->

    <?php if (!empty($erreur)): ?>

        <div class="alert-error">

            <?= htmlspecialchars(
                $erreur,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <!-- FORMULAIRE -->

    <form method="POST" action="/categories/ajouter">

        <!-- PROTECTION CSRF -->

        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars(
                $csrf,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <!-- NOM DE LA CATEGORIE -->

        <div class="form-group">

            <label for="nom">
                Nom de la catégorie *
            </label>

            <input
                type="text"
                id="nom"
                name="nom"
                placeholder="Exemple : Musique, Sport, Cuisine..."
                value="<?= htmlspecialchars(
                    $nom,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                maxlength="100"
                required
            >

            <small>
                Choisissez un nom pour organiser vos souvenirs.
            </small>

        </div>

        <!-- BOUTONS -->

        <div class="form-actions">

            <a href="/categories" class="btn-secondary">
                Annuler
            </a>

            <button type="submit" class="btn-primary">
                Enregistrer la catégorie
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>