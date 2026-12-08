<?php
/**
 * @var int $total
 * @var string $csrf
 * @var string $erreur
 */
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="page-heading">

    <div>
        <h1>Vider la corbeille</h1>
        <p>Confirmez la suppression définitive des souvenirs qui s’y trouvent.</p>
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
            Voulez-vous supprimer définitivement les
            <strong><?= $total ?></strong>
            souvenir(s) de la corbeille ?
        </p>
    </div>

    <form method="POST" action="/corbeille/vider">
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
                Vider définitivement la corbeille
            </button>
        </div>
    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
