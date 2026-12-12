<?php
require __DIR__ . '/../layouts/header.php';

$prenom = (string) ($utilisateur['prenom'] ?? '');
$nom = (string) ($utilisateur['nom'] ?? '');
$role = strtoupper((string) ($utilisateur['role'] ?? 'USER'));
$nomComplet = trim($prenom . ' ' . $nom);
$titrePersonnel = $nomComplet !== '' ? $nomComplet : 'vous';

$nombreSouvenirs = (int) ($nombreSouvenirs ?? 0);
$nombreFavoris = (int) ($nombreFavoris ?? 0);
$nombreCategories = (int) ($nombreCategories ?? 0);
$souvenirsParCategorie = is_array($souvenirsParCategorie ?? null) ? $souvenirsParCategorie : [];
$derniersSouvenirs = is_array($derniersSouvenirs ?? null) ? $derniersSouvenirs : [];

$maxCategorie = 0;
foreach ($souvenirsParCategorie as $ligne) {
    $maxCategorie = max($maxCategorie, (int) ($ligne['nombre'] ?? 0));
}

$palette = ['#416b9b', '#69a68d', '#dba66c', '#b06a8f', '#8a7ac0', '#c0704f'];
?>

<section class="page-heading">

    <div>
        <h1>Tableau de bord</h1>
        <p>
            Bienvenue <?= htmlspecialchars($titrePersonnel, ENT_QUOTES, 'UTF-8'); ?> —
            <?php if ($role === 'ADMIN'): ?>
                voici la vue globale de tous les utilisateurs.
            <?php else: ?>
                voici votre espace personnel (<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>).
            <?php endif; ?>
        </p>
    </div>

    <a href="/souvenirs/ajouter" class="btn-primary">
        + Ajouter un souvenir
    </a>

</section>

<section class="stats-grid">

    <article class="stat-card">
        <div class="stat-icon blue">▤</div>
        <div>
            <h2><?= $nombreSouvenirs; ?></h2>
            <p>Souvenirs</p>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon pink">♥</div>
        <div>
            <h2><?= $nombreFavoris; ?></h2>
            <p>Favoris</p>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon green">▣</div>
        <div>
            <h2><?= $nombreCategories; ?></h2>
            <p>Catégories</p>
        </div>
    </article>

</section>

<section class="panel">

    <h2>Souvenirs par catégorie</h2>

    <?php if ($souvenirsParCategorie === []): ?>
        <p class="empty-state">Aucun souvenir enregistré pour le moment.</p>
    <?php else: ?>
        <?php foreach ($souvenirsParCategorie as $index => $ligne): ?>
            <?php
            $nombre = (int) ($ligne['nombre'] ?? 0);
            $largeur = $maxCategorie > 0 ? (int) round($nombre / $maxCategorie * 100) : 0;
            $couleur = $palette[$index % count($palette)];
            ?>
            <div class="chart-row">
                <span><?= htmlspecialchars((string) ($ligne['categorie_nom'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                <div class="progress-track">
                    <div class="progress-bar" style="width: <?= $largeur; ?>%; background: <?= $couleur; ?>;"></div>
                </div>
                <strong><?= $nombre; ?></strong>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</section>

<section class="panel">

    <h2>Derniers souvenirs</h2>

    <?php if ($derniersSouvenirs === []): ?>
        <p class="empty-state">Aucun souvenir enregistré pour le moment.</p>
    <?php else: ?>
        <?php foreach ($derniersSouvenirs as $souvenir): ?>
            <?php
            $dateSouvenir = (string) ($souvenir['date_souvenir'] ?? '');
            $dateAffichee = $dateSouvenir;
            $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $dateSouvenir);
            if ($dateObj instanceof DateTimeImmutable) {
                $dateAffichee = $dateObj->format('d/m/Y');
            }
            ?>
            <div class="memory-row">
                <div class="memory-icon">✦</div>
                <div class="memory-info">
                    <h3><?= htmlspecialchars((string) ($souvenir['titre'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p>
                        <?= htmlspecialchars((string) ($souvenir['categorie_nom'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                        · <?= htmlspecialchars($dateAffichee, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
