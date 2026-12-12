<?php
/**
 * @var array<string, mixed> $categorie
 * @var string $csrf
 * @var string $erreur
 */
require __DIR__ . '/../layouts/header.php';
?>

<section class="page-heading">

    <div>
        <h1>Supprimer une catégorie</h1>
        <p>Confirmez la suppression de votre catégorie.</p>
    </div>

    <a href="/categories" class="btn-secondary">
        ← Retour aux catégories
    </a>

</section>

<section class="panel form-panel">

    <div class="form-heading">

        <div class="form-icon danger-icon">!</div>

        <h2>Confirmation de suppression</h2>

    </div>

    <?php if ($erreur !== ''): ?>

        <div class="alert-error">
            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <div class="delete-message">

        <p>
            Voulez-vous vraiment supprimer la catégorie
            <strong>
                <?= htmlspecialchars(
                    $categorie['nom'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </strong> ?
        </p>

        <p>
            Cette action est irréversible.
        </p>

    </div>

    <form
        method="POST"
        action="/categories/<?= (int) $categorie['id'] ?>/supprimer"
    >

        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="form-actions">

            <a href="/categories" class="btn-secondary">
                Annuler
            </a>

            <button type="submit" class="btn-danger">
                Confirmer la suppression
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>