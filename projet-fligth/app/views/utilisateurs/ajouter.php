<?php
$csrf = $csrf ?? '';
$valeurs = $valeurs ?? ['nom' => '', 'prenom' => '', 'email' => ''];
$erreur = $erreur ?? '';
$succes = $succes ?? '';

require __DIR__ . '/../layouts/header.php';
?>

<!-- EN-TETE DE LA PAGE -->

<section class="page-heading">

    <div>
        <h1>Créer un administrateur</h1>

        <p>
            Créez un nouveau compte disposant des droits d'administration.
        </p>
    </div>

    <a href="/dashboard" class="btn-secondary">
        ← Retour au tableau de bord
    </a>

</section>

<!-- FORMULAIRE DE CREATION -->

<section class="panel form-panel">

    <div class="form-heading">

        <div class="form-icon">＋</div>

        <h2>Nouvel administrateur</h2>

        <p>Renseignez les informations du compte à créer.</p>

    </div>

    <!-- MESSAGE DE SUCCES -->

    <?php if (!empty($succes)): ?>

        <div class="alert-success">

            <?= htmlspecialchars(
                $succes,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <!-- MESSAGE D'ERREUR -->

    <?php if (!empty($erreur)): ?>

        <div class="alert-error">

            <?= htmlspecialchars(
                $erreur,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <!-- FORMULAIRE -->

    <form method="POST" action="/utilisateurs/ajouter">

        <!-- PROTECTION CSRF -->

        <input
            type="hidden"
            name="csrf"
            value="<?= htmlspecialchars(
                $csrf,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <!-- NOM -->

        <div class="form-group">

            <label for="nom">
                Nom *
            </label>

            <input
                type="text"
                id="nom"
                name="nom"
                placeholder="Nom de l'administrateur"
                value="<?= htmlspecialchars(
                    $valeurs['nom'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                autocomplete="family-name"
                required
            >

        </div>

        <!-- PRENOM -->

        <div class="form-group">

            <label for="prenom">
                Prénom *
            </label>

            <input
                type="text"
                id="prenom"
                name="prenom"
                placeholder="Prénom de l'administrateur"
                value="<?= htmlspecialchars(
                    $valeurs['prenom'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                autocomplete="given-name"
                required
            >

        </div>

        <!-- EMAIL -->

        <div class="form-group">

            <label for="email">
                Adresse e-mail *
            </label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="exemple@gmail.com"
                value="<?= htmlspecialchars(
                    $valeurs['email'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                autocomplete="email"
                required
            >

        </div>

        <!-- ROLE (FIXE) -->

        <div class="form-group">

            <label for="role">
                Rôle
            </label>

            <input
                type="text"
                id="role"
                name="role"
                value="ADMIN"
                readonly
            >

            <small>
                Ce compte disposera des droits d'administration.
            </small>

        </div>

        <!-- MOT DE PASSE -->

        <div class="form-group">

            <label for="mot_de_passe">
                Mot de passe *
            </label>

            <input
                type="password"
                id="mot_de_passe"
                name="mot_de_passe"
                placeholder="Au moins 8 caractères"
                autocomplete="new-password"
                required
            >

        </div>

        <!-- CONFIRMATION -->

        <div class="form-group">

            <label for="confirmation">
                Confirmer le mot de passe *
            </label>

            <input
                type="password"
                id="confirmation"
                name="confirmation"
                placeholder="Répétez le mot de passe"
                autocomplete="new-password"
                required
            >

        </div>

        <!-- BOUTONS -->

        <div class="form-actions">

            <a href="/dashboard" class="btn-secondary">
                Annuler
            </a>

            <button type="submit" class="btn-primary">
                Créer l'administrateur
            </button>

        </div>

    </form>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
