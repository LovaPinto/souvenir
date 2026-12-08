<?php
require __DIR__ . '/../layouts/header.php';

$prenom = (string) ($utilisateur['prenom'] ?? '');
$nom = (string) ($utilisateur['nom'] ?? '');
$role = strtoupper((string) ($utilisateur['role'] ?? 'USER'));
$nomComplet = trim($prenom . ' ' . $nom);
$titrePersonnel = $nomComplet !== '' ? $nomComplet : 'vous';

$totalSouvenirs = (int) ($totalSouvenirs ?? 0);
$totalFavoris = (int) ($totalFavoris ?? 0);
$totalCategories = (int) ($totalCategories ?? 0);
$categories = $categories ?? [];
$derniersSouvenirs = $derniersSouvenirs ?? [];
$maxCat = 0;
foreach ($categories as $c) { $maxCat = max($maxCat, (int) ($c['nombre_souvenirs'] ?? 0)); }
?>

<section class="page-heading">
    <div>
        <h1>Tableau de bord</h1>
        <p>
            Bienvenue <?= htmlspecialchars($titrePersonnel, ENT_QUOTES, 'UTF-8'); ?> —
            voici votre espace personnel (<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>).
        </p>
    </div>

    <a href="/souvenirs/ajouter" class="btn-primary">
        + Ajouter un souvenir
    </a>
</section>

<section class="stats-grid">
    <article class="stat-card">
        <div class="stat-icon blue">&#128221;</div>
        <div>
            <h2><?= $totalSouvenirs ?></h2>
            <p>Souvenirs</p>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon pink">&#10084;</div>
        <div>
            <h2><?= $totalFavoris ?></h2>
            <p>Favoris</p>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon green">&#128193;</div>
        <div>
            <h2><?= $totalCategories ?></h2>
            <p>Catégories</p>
        </div>
    </article>
</section>

<section class="panel">
    <h2>Souvenirs par catégorie</h2>

    <?php if (empty($categories)): ?>
        <p class="empty-state">Aucune catégorie pour le moment.</p>
    <?php else: ?>
        <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
            <?php
                $nb = (int) ($cat['nombre_souvenirs'] ?? 0);
                $pct = $maxCat > 0 ? (int) round(($nb / $maxCat) * 100) : 0;
            ?>
            <div class="chart-row">
                <span><?= htmlspecialchars((string) ($cat['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                <div class="progress-track">
                    <div class="progress-bar" style="width: <?= $pct ?>%;"></div>
                </div>
                <strong><?= $nb ?></strong>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Derniers souvenirs</h2>

    <?php if (empty($derniersSouvenirs)): ?>
        <p class="empty-state">Aucun souvenir pour le moment.</p>
    <?php else: ?>
        <?php foreach ($derniersSouvenirs as $s): ?>
            <div class="memory-row">
                <div class="memory-icon">&#128221;</div>
                <div class="memory-info">
                    <h3><?= htmlspecialchars((string) ($s['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p>
                        <?= htmlspecialchars((string) ($s['categorie_nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($s['date_souvenir'])): ?>
                            — <?= htmlspecialchars((string) $s['date_souvenir'], ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
