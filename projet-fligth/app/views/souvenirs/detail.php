<?php
/**
 * @var array{
 *     titre: string,
 *     description: string,
 *     date_souvenir: string,
 *     lieu: string|null,
 *     categorie_nom: string,
 *     favori: int|string
 * } $souvenir
 */
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="page-heading">

    <div>
        <h1><?= htmlspecialchars($souvenir['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Détails de votre souvenir.</p>
    </div>

    <a href="/souvenirs" class="btn-secondary">
        ← Retour aux souvenirs
    </a>

</section>

<section class="panel form-panel">

    <div class="form-heading">
        <h2>Informations du souvenir</h2>
    </div>

    <div class="form-group">
        <strong>Description</strong>
        <p><?= nl2br(htmlspecialchars($souvenir['description'], ENT_QUOTES, 'UTF-8'), false) ?></p>
    </div>

    <div class="form-group">
        <strong>Date</strong>
        <p><?= htmlspecialchars($souvenir['date_souvenir'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="form-group">
        <strong>Lieu</strong>
        <p><?= htmlspecialchars($souvenir['lieu'] ?: 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="form-group">
        <strong>Catégorie</strong>
        <p><?= htmlspecialchars($souvenir['categorie_nom'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="form-group">
        <strong>Favori</strong>
        <p><?= (int) $souvenir['favori'] === 1 ? 'Oui' : 'Non' ?></p>
    </div>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
