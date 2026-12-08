<?php
require __DIR__ . '/../layouts/header.php';

$prenom = (string) ($utilisateur['prenom'] ?? '');
$nom = (string) ($utilisateur['nom'] ?? '');
$role = strtoupper((string) ($utilisateur['role'] ?? 'USER'));
$nomComplet = trim($prenom . ' ' . $nom);
$titrePersonnel = $nomComplet !== '' ? $nomComplet : 'vous';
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
        <div class="stat-icon blue">▤</div>
        <div>
            <h2>20</h2>
            <p>Souvenirs</p>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon pink">♥</div>
        <div>
            <h2>8</h2>
            <p>Favoris</p>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon green">▣</div>
        <div>
            <h2>5</h2>
            <p>Catégories</p>
        </div>
    </article>

</section>

<section class="panel">

    <h2>Souvenirs par catégorie</h2>

    <div class="chart-row">
        <span>Famille</span>
        <div class="progress-track">
            <div class="progress-bar family"></div>
        </div>
        <strong>8</strong>
    </div>

    <div class="chart-row">
        <span>Voyage</span>
        <div class="progress-track">
            <div class="progress-bar travel"></div>
        </div>
        <strong>5</strong>
    </div>

    <div class="chart-row">
        <span>Amis</span>
        <div class="progress-track">
            <div class="progress-bar friends"></div>
        </div>
        <strong>4</strong>
    </div>

</section>

<section class="panel">

    <h2>Derniers souvenirs</h2>

    <div class="memory-row">
        <div class="memory-icon">✦</div>
        <div class="memory-info">
            <h3>Voyage à Mahajanga</h3>
            <p>Voyage · 15 août 2026</p>
        </div>
    </div>

    <div class="memory-row">
        <div class="memory-icon">✦</div>
        <div class="memory-info">
            <h3>Anniversaire de maman</h3>
            <p>Famille · 20 septembre 2026</p>
        </div>
    </div>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>