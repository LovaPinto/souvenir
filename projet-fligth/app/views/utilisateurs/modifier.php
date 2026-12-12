<?php
$csrf = $csrf ?? '';
$valeurs = $valeurs ?? ['nom' => '', 'prenom' => '', 'email' => '', 'role' => 'USER', 'status' => 'actif'];
$erreur = $erreur ?? '';
$succes = $succes ?? '';
$avertissement = $avertissement ?? '';
$pendingEmail = $pendingEmail ?? '';
$estMoi = $estMoi ?? false;
$id = isset($utilisateur['id']) ? (int) $utilisateur['id'] : 0;

if (!isset($cspNonce) || !is_string($cspNonce) || $cspNonce === '') {
    throw new \LogicException('A CSP nonce is required to confirm user modifications.');
}

require __DIR__ . '/../layouts/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Modifier un utilisateur</h1>
        <p>Mettez à jour les informations du compte. Après modification, vérifiez les données affichées.</p>
    </div>

    <a href="/utilisateurs" class="btn-secondary">← Retour à la liste</a>
</section>

<section class="panel form-panel">
    <div class="form-heading">
        <div class="form-icon">✎</div>
        <h2>Informations du compte</h2>
        <p>Les champs marqués * sont obligatoires.</p>
    </div>

    <?php if (!empty($avertissement)): ?>
        <div class="alert-warning">
            <?= htmlspecialchars($avertissement, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($pendingEmail !== ''): ?>
        <div class="alert-warning">
            Nouvelle adresse en attente de confirmation : <?= htmlspecialchars($pendingEmail, ENT_QUOTES, 'UTF-8') ?>.
            L'adresse actuelle restera active jusqu'à sa vérification.
        </div>
    <?php endif; ?>

    <?php if (!empty($succes)): ?>
        <div class="alert-success">
            <?= htmlspecialchars($succes, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($erreur)): ?>
        <div class="alert-error">
            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form id="form-modifier-utilisateur" method="POST" action="/utilisateurs/<?= $id ?>/modifier">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="nom">Nom *</label>
            <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($valeurs['nom'], ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div class="form-group">
            <label for="prenom">Prénom *</label>
            <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($valeurs['prenom'], ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Adresse e-mail *</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($valeurs['email'], ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div class="form-group">
            <label for="role">Rôle *</label>
            <select id="role" name="role" <?= $estMoi ? 'disabled' : '' ?>>
                <?php foreach ($roles as $roleDisponible): ?>
                    <option
                        value="<?= htmlspecialchars($roleDisponible, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $valeurs['role'] === $roleDisponible ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($roleDisponible, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($estMoi): ?>
                <input type="hidden" name="role" value="<?= htmlspecialchars($valeurs['role'], ENT_QUOTES, 'UTF-8') ?>">
                <small>Vous ne pouvez pas modifier votre propre rôle.</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="status">Statut *</label>
            <select id="status" name="status" <?= $estMoi ? 'disabled' : '' ?>>
                <option value="actif" <?= $valeurs['status'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="inactif" <?= $valeurs['status'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
            </select>
            <?php if ($estMoi): ?>
                <input type="hidden" name="status" value="actif">
                <small>Vous ne pouvez pas désactiver votre propre compte.</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="mot_de_passe">Nouveau mot de passe (optionnel)</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Laisser vide pour ne pas changer" autocomplete="new-password">
            <small>Remplissez uniquement si vous souhaitez changer le mot de passe (min. 8 caractères).</small>
        </div>

        <div class="form-group">
            <label for="confirmation">Confirmer le nouveau mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" placeholder="Répétez le nouveau mot de passe" autocomplete="new-password">
        </div>

        <div class="form-actions">
            <a href="/utilisateurs" class="btn-secondary">Annuler</a>
            <button type="submit" class="btn-primary">Enregistrer les modifications</button>
        </div>
    </form>

    <script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>">
        document.getElementById('form-modifier-utilisateur').addEventListener('submit', function (event) {
            if (!window.confirm('Êtes-vous sûr de vouloir enregistrer cette modification ?')) {
                event.preventDefault();
            }
        });
    </script>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
