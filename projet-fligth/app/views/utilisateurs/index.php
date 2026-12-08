<?php
require __DIR__ . '/../layouts/header.php';

$csrf = $csrf ?? '';
$erreur = $erreur ?? '';
$succes = $succes ?? '';
$utilisateurs = $utilisateurs ?? [];
$utilisateurConnecteId = $utilisateurConnecteId ?? 0;
?>

<section class="page-heading">
    <div>
        <h1>Utilisateurs inscrits</h1>
        <p>Liste des utilisateurs actifs. La désactivation ne supprime pas le compte de la base.</p>
    </div>

    <a href="/utilisateurs/ajouter" class="btn-primary">
        + Créer un administrateur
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
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($utilisateurs)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Aucun utilisateur actif trouvé.</td>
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
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
