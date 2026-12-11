<?php
/**
 * @var array<string, mixed> $categorie
 * @var string $csrf
 * @var string $erreur
 * @var string $nom
 */

require __DIR__ . '/../layouts/header.php';

?>

<!-- EN-TETE DE LA PAGE -->

<section class="page-heading">

    <div>
        <h1>Modifier une catégorie</h1>

        <p>
            Modifiez les informations de votre catégorie.
        </p>
    </div>

    <a href="/categories" class="btn-secondary">
        ← Retour aux catégories
    </a>

</section>

<!-- FORMULAIRE DE MODIFICATION -->

<section class="panel form-panel">

    <div class="form-heading">

        <div class="form-icon">✎</div>

        <h2>Modifier la catégorie</h2>

        <p>
            Vous pouvez changer le nom de cette catégorie.
        </p>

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

    <form
        method="POST"
        action="/categories/<?= (int) $categorie['id'] ?>/modifier"
    >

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
                placeholder="Saisissez le nom de la catégorie"
                value="<?= htmlspecialchars(
                    $nom,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                maxlength="100"
                required
            >

            <small>
                Le nom de la catégorie ne doit pas dépasser
                100 caractères.
            </small>

        </div>

        <!-- BOUTONS D'ACTION -->

        <div class="form-actions">

            <a href="/categories" class="btn-secondary">
                Annuler
            </a>

            <button type="submit" class="btn-primary">
                Enregistrer les modifications
            </button>

        </div>

    </form>

</section>

<!-- PIED DE PAGE -->

<?php require __DIR__ . '/../layouts/footer.php'; ?>