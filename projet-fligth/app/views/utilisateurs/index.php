<?php
require __DIR__ . '/../layouts/header.php';

$csrf = $csrf ?? '';
$erreur = $erreur ?? '';
$succes = $succes ?? '';
$utilisateurs = $utilisateurs ?? [];
$roles = $roles ?? [];
$utilisateurConnecteId = $utilisateurConnecteId ?? 0;
$recherche = $recherche ?? '';
$role = $role ?? '';
$statut = $statut ?? 'tous';
$page = $page ?? 1;
$nombrePages = $nombrePages ?? 1;
$total = $total ?? count($utilisateurs);
?>

<section class="page-heading">
    <div>
        <h1>Utilisateurs inscrits</h1>
        <p>Filtrez les utilisateurs par rÃ´le ou statut. La dÃ©sactivation ne supprime pas le compte de la base.</p>
    </div>

    <a href="/utilisateurs/ajouter" class="btn-primary">
        + CrÃ©er un administrateur
    </a>
</section>

<?php if ($succes !== ''): ?>
    <div class="alert-success">
        <?= htmlspecialchars($succes, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if ($erreur !== ''): ?>
    <div class="alert-error">
        <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<section class="panel">

    <!-- RECHERCHE ET FILTRES -->

    <form method="GET" action="/utilisateurs" class="search-form">

        <input
            type="search"
            name="recherche"
            placeholder="Rechercher par nom, prÃ©nom ou e-mail..."
            value="<?= htmlspecialchars(
                $recherche,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <!-- FILTRE PAR ROLE -->

        <select name="role">

            <option value="" <?= $role === '' ? 'selected' : '' ?>>
                Tous les rÃ´les
            </option>

            <?php foreach ($roles as $roleDisponible): ?>
                <option
                    value="<?= htmlspecialchars($roleDisponible, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $role === $roleDisponible ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($roleDisponible, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>

        </select>

        <!-- FILTRE PAR STATUT -->

        <select name="statut">

            <option value="tous" <?= $statut === 'tous' ? 'selected' : '' ?>>
                Tous les statuts
            </option>

            <option value="actif" <?= $statut === 'actif' ? 'selected' : '' ?>>
                Actifs
            </option>

            <option value="inactif" <?= $statut === 'inactif' ? 'selected' : '' ?>>
                Inactifs
            </option>

        </select>

        <button type="submit" class="btn-primary">
            Rechercher
        </button>

        <a href="/utilisateurs" class="btn-secondary">
            RÃ©initialiser
        </a>

    </form>

    <p class="result-count">

        <?= (int) $total ?> utilisateur(s) trouvÃ©(s)

    </p>

    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>PrÃ©nom</th>
                    <th>Email</th>
                    <th>RÃ´le</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($utilisateurs)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Aucun utilisateur actif trouvÃ©.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($utilisateurs as $u): ?>
                    <?php
                        $id = (int) ($u['id'] ?? 0);
                        $estMoi = $id === (int) $utilisateurConnecteId;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars((string) ($u['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($u['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($u['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($u['role'] ?? 'USER'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="count-badge">
                                <?= htmlspecialchars((string) ($u['status'] ?? 'actif'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                                                <td class="table-actions">
                            <a href="/utilisateurs/<?= $id ?>/modifier" class="btn-secondary">Modifier</a>
                            <?php if ($estMoi): ?>
                                <span class="btn-secondary" style="opacity:.6; cursor:not-allowed;">Vous</span>
                            <?php else: ?>
                                <form method="POST" action="/utilisateurs/<?= $id ?>/desactiver" style="display:inline;" onsubmit="return confirm('Désactiver cet utilisateur ?');">
                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn-delete">Désactiver</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION -->

    <?php if ($nombrePages > 1): ?>

        <div class="pagination">

            <?php for ($i = 1; $i <= $nombrePages; $i++): ?>

                <?php

                $url = '/utilisateurs?' . http_build_query([
                    'recherche' => $recherche,
                    'role' => $role,
                    'statut' => $statut,
                    'page' => $i
                ]);

                ?>

                <a
                    href="<?= htmlspecialchars(
                        $url,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    class="page-link <?= $page === $i ? 'active' : '' ?>"
                >

                    <?= $i ?>

                </a>

            <?php endfor; ?>

        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>

