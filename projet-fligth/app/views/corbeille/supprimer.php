<?php
/**
 * @var array{id: int|string, titre: string} $souvenir
 * @var string $csrf
 * @var string $erreur
 */
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="page-heading">

    <div>
        <h1>Suppression définitive</h1>
        <p>Confirmez la suppression permanente de ce souvenir.</p>
    </div>

    <a href="/corbeille" class="btn-secondary">
        ← Retour à la corbeille
    </a>

</section>

<section class="panel form-panel">

    <div class="form-heading">
        <div class="form-icon danger-icon">!</div>
        <h2>Cette action est irréversible</h2>
    </div>

    <?php if ($erreur !== ''): ?>
        <div class="alert-error">
            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="delete-message">
        <p>
            Voulez-vous supprimer définitivement
            <strong>
                <?= htmlspecialchars($souvenir['titre'], ENT_QUOTES, 'UTF-8') ?>
            </strong>
            de la base de données ?
        </p>
    </div>

    <form
        method="POST"
        action="/corbeille/<?= (int) $souvenir['id'] ?>/supprimer"
    >
        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="form-actions">
            <a href="/corbeille" class="btn-secondary">
                Annuler
            </a>

            <button type="submit" class="btn-danger">
                Supprimer définitivement
            </button>
        </div>
    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
