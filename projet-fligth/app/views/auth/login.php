<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion - My Memories</title>

    <link rel="stylesheet" href="/css/auth.css">
</head>

<body>

    <main class="auth-container">

        <section class="presentation">

            <div class="presentation-content">

                <span class="brand">My Memories</span>

                <h1>Chaque souvenir raconte une histoire.</h1>

                <p>
                    Conservez les moments importants de votre vie
                    dans votre espace personnel.
                </p>

            </div>

        </section>

        <section class="auth-section">

            <div class="login-card">

                <div class="logo">M</div>

                <h1>Bienvenue</h1>

                <p class="subtitle">
                    Connectez-vous à votre espace personnel.
                </p>

                <form method="POST" action="/login">

                    <div class="form-group">

                        <label for="email">Adresse e-mail</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="exemple@email.com"
                            autocomplete="email"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="password">Mot de passe</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Votre mot de passe"
                            autocomplete="current-password"
                            required
                        >

                    </div>

                    <div class="forgot-password">

                        <a href="/forgot-password">
                            Mot de passe oublié ?
                        </a>

                    </div>

                    <button type="submit" class="btn-login">
                        Se connecter
                    </button>

                </form>

                <p class="register-link">

                    Vous n'avez pas de compte ?

                    <a href="/register">
                        S'inscrire
                    </a>

                </p>

                <p class="copyright">
                    &copy; 2026 My Memories
                </p>

            </div>

        </section>

    </main>

</body>

</html>