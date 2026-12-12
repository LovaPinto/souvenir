<?php
/**
 * @var array<int, array<string, mixed>> $categories
 * @var int $categorieId
 * @var string $csrf
 * @var string $dateSouvenir
 * @var string $description
 * @var string $erreur
 * @var string $lieu
 * @var array<string, mixed> $souvenir
 * @var string $titre
 */
require __DIR__ . '/../layouts/header.php';
?>

<section class="page-heading">

    <div>
        <h1>Modifier un souvenir</h1>
        <p>Actualisez les informations de votre souvenir.</p>
    </div>

</section>

<section class="panel form-panel">

    <?php if ($erreur !== ''): ?>

        <div class="alert-error">
            <?= htmlspecialchars($erreur) ?>
        </div>

    <?php endif; ?>

    <form
        method="POST"
        action="/souvenirs/<?= (int) $souvenir['id'] ?>/modifier"
    >

        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars($csrf) ?>"
        >

        <div class="form-group">

            <label for="titre">Titre du souvenir</label>

            <input
                type="text"
                id="titre"
                name="titre"
                maxlength="150"
                value="<?= htmlspecialchars($titre) ?>"
                required
            >

        </div>

        <div class="form-group">

            <label for="description">Description</label>

            <textarea
                id="description"
                name="description"
                rows="5"
                maxlength="5000"
                required
            ><?= htmlspecialchars($description) ?></textarea>

        </div>

        <div class="form-group">

            <label for="lieu">Lieu</label>

            <input
                type="text"
                id="lieu"
                name="lieu"
                maxlength="150"
                value="<?= htmlspecialchars($lieu) ?>"
            >

        </div>

        <div class="form-group">

            <label for="date_souvenir">Date du souvenir</label>

            <input
                type="date"
                id="date_souvenir"
                name="date_souvenir"
                value="<?= htmlspecialchars($dateSouvenir) ?>"
                required
            >

        </div>

        <div class="form-group">

            <label for="categorie_id">Catégorie</label>

            <select
                id="categorie_id"
                name="categorie_id"
                required
            >

                <option value="">
                    Sélectionner une catégorie
                </option>

                <?php foreach ($categories as $categorie): ?>

                    <option
                        value="<?= (int) $categorie['id'] ?>"
                        <?= $categorieId === (int) $categorie['id']
                            ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($categorie['nom']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="form-actions">

            <a href="/souvenirs" class="btn-secondary">
                Annuler
            </a>

            <button type="submit" class="btn-primary">
                Enregistrer les modifications
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>