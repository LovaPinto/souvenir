<?php
/**
 * @var array<int, array<string, mixed>> $categories
 * @var int $categorieId
 * @var string $csrf
 * @var string $dateSouvenir
 * @var string $description
 * @var string $erreur
 * @var string $lieu
 * @var string $titre
 */
require __DIR__ . '/../layouts/header.php';
?>

<section class="page-heading">

    <div>
        <h1>Ajouter un souvenir</h1>
        <p>Conservez vos moments les plus précieux.</p>
    </div>

    <a href="/souvenirs" class="btn-secondary">
        ← Retour aux souvenirs
    </a>

</section>

<section class="panel form-panel">

    <div class="form-heading">

        <div class="form-icon">＋</div>

        <h2>Nouveau souvenir</h2>

        <p>Racontez un moment que vous souhaitez conserver.</p>

    </div>

    <?php if (!empty($erreur)): ?>

        <div class="alert-error">
            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="/souvenirs/ajouter">

        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"
        >

        <!-- TITRE -->

        <div class="form-group">

            <label for="titre">Titre du souvenir *</label>

            <input
                type="text"
                id="titre"
                name="titre"
                placeholder="Exemple : Mon voyage à Nosy Be"
                value="<?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?>"
                maxlength="150"
                required
            >

        </div>

        <!-- DESCRIPTION -->

        <div class="form-group">

            <label for="description">Description *</label>

            <textarea
                id="description"
                name="description"
                rows="6"
                maxlength="5000"
                placeholder="Racontez votre souvenir..."
                required
            ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>

        </div>

        <!-- LIEU -->

        <div class="form-group">

            <label for="lieu">Lieu</label>

            <input
                type="text"
                id="lieu"
                name="lieu"
                placeholder="Exemple : Madagascar, Nosy Be"
                maxlength="150"
                value="<?= htmlspecialchars($lieu, ENT_QUOTES, 'UTF-8') ?>"
            >

        </div>

        <!-- DATE -->

        <div class="form-group">

            <label for="date_souvenir">Date du souvenir *</label>

            <input
                type="date"
                id="date_souvenir"
                name="date_souvenir"
                value="<?= htmlspecialchars($dateSouvenir, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

        </div>

        <!-- CATEGORIE -->

        <div class="form-group">

            <label for="categorie_id">Catégorie *</label>

            <select
                id="categorie_id"
                name="categorie_id"
                required
            >

                <option value="">
                    Sélectionnez une catégorie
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

            <small>

                Vous ne trouvez pas votre catégorie ?

                <a href="/categories/ajouter">
                    Créer une catégorie
                </a>

            </small>

        </div>

        <!-- BOUTONS -->

        <div class="form-actions">

            <a href="/souvenirs" class="btn-secondary">
                Annuler
            </a>

            <button type="submit" class="btn-primary">
                Enregistrer le souvenir
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>