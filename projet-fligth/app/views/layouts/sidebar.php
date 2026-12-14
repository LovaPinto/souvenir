<?php

$pageActuelle = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
) ?: '/';

$estAdmin = \App\Utils\AuthContext::isAdmin();
$csrfToken = \App\Utils\AuthContext::csrfToken();

?>

<aside class="sidebar">

    <div class="brand">

        <div class="brand-icon">M</div>

        <div>
            <h2>My Memories</h2>
            <small>Mes moments précieux</small>
        </div>

    </div>

    <nav class="navigation">

        <!-- TABLEAU DE BORD (ADMIN uniquement) -->

        <?php if ($estAdmin): ?>
            <a href="/dashboard"
               class="nav-link <?= $pageActuelle === '/dashboard'
                   ? 'active' : '' ?>">

                <span class="nav-icon">⌂</span>
                Tableau de bord

            </a>
        <?php endif; ?>

        <!-- MES SOUVENIRS -->

        <a href="/souvenirs"
           class="nav-link <?= strpos($pageActuelle, '/souvenirs') === 0
               && $pageActuelle !== '/souvenirs/ajouter'
               ? 'active' : '' ?>">

            <span class="nav-icon">▤</span>
            Mes souvenirs

        </a>

        <!-- AJOUTER UN SOUVENIR -->

        <a href="/souvenirs/ajouter"
           class="nav-link <?= $pageActuelle === '/souvenirs/ajouter'
               ? 'active' : '' ?>">

            <span class="nav-icon">＋</span>
            Ajouter un souvenir

        </a>

        <!-- MES CATEGORIES (ADMIN uniquement) -->

        <?php if ($estAdmin): ?>
            <a href="/categories"
               class="nav-link <?= strpos($pageActuelle, '/categories') === 0
                   ? 'active' : '' ?>">

                <span class="nav-icon">▣</span>
                Mes catégories

            </a>
        <?php endif; ?>

        <!-- UTILISATEURS INSCRITS (ADMIN uniquement) -->

        <?php if ($estAdmin): ?>
            <a href="/utilisateurs"
               class="nav-link <?= strpos($pageActuelle, '/utilisateurs') === 0
                   ? 'active' : '' ?>">

                <span class="nav-icon">&#128101;</span>
                Utilisateurs inscrits

            </a>
        <?php endif; ?>

        <?php if ($estAdmin): ?>
            <a href="/admin/journal"
               class="nav-link <?= $pageActuelle === '/admin/journal'
                   ? 'active' : '' ?>">

                <span class="nav-icon">▤</span>
                Journal des actions

            </a>
        <?php endif; ?>

        <!-- MES FAVORIS -->

        <a href="/favoris"
           class="nav-link <?= strpos($pageActuelle, '/favoris') === 0
               ? 'active' : '' ?>">

            <span class="nav-icon">♥</span>
            Mes favoris

        </a>

        <!-- CORBEILLE -->

        <a href="/corbeille"
           class="nav-link <?= strpos($pageActuelle, '/corbeille') === 0
               ? 'active' : '' ?>">

            <span class="nav-icon">♲</span>
            Corbeille

        </a>

        <a href="/boutique"
           class="nav-link <?= strpos($pageActuelle, '/boutique') === 0
               ? 'active' : '' ?>">
            <span class="nav-icon">▣</span>
            Boutique
        </a>

        <a href="/panier"
           class="nav-link <?= strpos($pageActuelle, '/panier') === 0
               ? 'active' : '' ?>">
            <span class="nav-icon">▢</span>
            Mon panier
        </a>

        <a href="/mes-commandes"
           class="nav-link <?= strpos($pageActuelle, '/mes-commandes') === 0
               ? 'active' : '' ?>">
            <span class="nav-icon">▤</span>
            Mes commandes
        </a>

        <a href="/historique"
           class="nav-link <?= strpos($pageActuelle, '/historique') === 0
               ? 'active' : '' ?>">
            <span class="nav-icon">◷</span>
            Historique
        </a>

        <div class="nav-separator"></div>

        <!-- MON PROFIL -->

        <a href="/profil"
           class="nav-link <?= strpos($pageActuelle, '/profil') === 0
               ? 'active' : '' ?>">

            <span class="nav-icon">●</span>
            Mon profil

        </a>

        <!-- PARAMETRES -->

        <a href="/parametres"
           class="nav-link <?= strpos($pageActuelle, '/parametres') === 0
               ? 'active' : '' ?>">

            <span class="nav-icon">⚙</span>
            Paramètres

        </a>

        <div class="nav-separator"></div>

        <!-- DECONNEXION -->

        <form method="POST" action="/logout" class="logout-form">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="nav-link logout-btn">

                <span class="nav-icon">⏻</span>
                Déconnexion

            </button>

        </form>

    </nav>

    <div class="sidebar-bottom">

        <p>Chaque souvenir compte.</p>

    </div>

</aside>