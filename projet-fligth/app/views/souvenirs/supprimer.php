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
        <h1>Supprimer un souvenir</h1>
        <p>Confirmez la suppression définitive de ce souvenir.</p>
    </div>

    <a href="/souvenirs" class="btn-secondary">
        ← Retour aux souvenirs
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
            Voulez-vous vraiment supprimer définitivement le souvenir
            <strong>
                <?= htmlspecialchars($souvenir['titre'], ENT_QUOTES, 'UTF-8') ?>
            </strong>
            ?
        </p>

        <p>Cette action supprimera définitivement le souvenir de la base de données.</p>

    </div>

    <form
        method="POST"
        action="/souvenirs/<?= (int) $souvenir['id'] ?>/supprimer"
    >

        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="form-actions">

            <a
                href="/souvenirs/<?= (int) $souvenir['id'] ?>"
                class="btn-secondary"
            >
                Annuler
            </a>

            <button type="submit" class="btn-danger">
                Confirmer la suppression
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
