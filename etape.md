# Étapes réalisées

## Étape 1 : Mot de passe oublié

**Fichiers créés ou modifiés**

- `projet-fligth/app/Controller/AuthController.php` : ajout des actions pour demander une réinitialisation et enregistrer un nouveau mot de passe.
- `projet-fligth/app/Model/PasswordResetModel.php` : gestion des demandes limitées, des jetons et de la mise à jour du mot de passe.
- `projet-fligth/app/Utils/DevelopmentEmailOutbox.php` : dépôt local du lien de réinitialisation pour le développement.
- `projet-fligth/app/views/password_reset_request.twig` et `projet-fligth/app/views/password_reset_form.twig` : formulaires de demande et de changement du mot de passe.
- `projet-fligth/app/views/login.twig` : lien vers la demande de réinitialisation.
- `projet-fligth/app/config/routes.php` : routes des deux pages de réinitialisation.
- `projet-fligth/migrations/20261211000001_create_password_reset.sql` et `projet-fligth/schemas.sql` : tables et index nécessaires aux jetons et aux limites de demandes.
- `projet-fligth/SECURITY.md` et `Avancement_binome_niveau3_partie1.md` : documentation et suivi de l’étape.
- Tests : `projet-fligth/tests/Unit/PasswordResetControllerTest.php`, `PasswordResetModelTest.php`, `PasswordResetOutboxTest.php`, `AuthControllerTest.php` et `MigrateCommandTest.php`.

**Fonctions créées ou adaptées**

- `showPasswordResetRequest()` affiche le formulaire permettant de demander un lien.
- `requestPasswordReset()` vérifie la demande, applique la limite d’envoi et retourne un message identique que le compte existe ou non.
- `showPasswordResetForm()` affiche le formulaire de nouveau mot de passe à partir du jeton reçu.
- `resetPassword()` vérifie le jeton et enregistre le nouveau mot de passe.
- `registerRequest()` limite le nombre de demandes pour une adresse IP sur une période donnée.
- `findActiveUserIdByEmail()` recherche le compte actif correspondant à l’adresse fournie.
- `createToken()` crée et stocke le jeton de réinitialisation avec sa date d’expiration.
- `findValidTokenUserId()` vérifie que le jeton existe, n’a pas expiré et n’a pas déjà été utilisé.
- `resetPassword()` dans le modèle met à jour le mot de passe et invalide le jeton utilisé.
- `deliverPasswordReset()` écrit le lien de réinitialisation dans la boîte d’envoi locale de développement.

## Étape 2 : Vérification de l’adresse e-mail

**Fichiers créés ou modifiés**

- `projet-fligth/app/Controller/AuthController.php` : envoi, renvoi et confirmation du lien; connexion refusée tant que l’adresse n’est pas vérifiée.
- `projet-fligth/app/Controller/UtilisateurController.php` : vérification à l’inscription et demande de confirmation lors d’un changement d’adresse.
- `projet-fligth/app/Model/EmailVerificationModel.php` : création et validation des jetons de vérification, avec limitation des demandes.
- `projet-fligth/app/Model/UtilisateurModel.php` : conservation de la nouvelle adresse en attente sans remplacer immédiatement l’adresse actuelle.
- `projet-fligth/app/Utils/DevelopmentEmailOutbox.php` : écriture locale des liens de vérification.
- `projet-fligth/app/views/login.twig`, `register.twig` et `utilisateurs/modifier.php` : messages et formulaires liés à la vérification.
- `projet-fligth/app/config/routes.php` : routes de confirmation et de renvoi.
- `projet-fligth/migrations/20261211000002_create_email_verification.sql` et `projet-fligth/schemas.sql` : tables et index nécessaires; la migration marque aussi les comptes existants comme vérifiés pour préserver leur accès.
- `projet-fligth/SECURITY.md` et `Avancement_binome_niveau3_partie1.md` : documentation et suivi de l’étape.
- Tests : `projet-fligth/tests/Unit/EmailVerificationControllerTest.php`, `EmailVerificationModelTest.php`, `PasswordResetControllerTest.php`, `PasswordResetOutboxTest.php`, `AuthControllerTest.php`, `UtilisateurControllerTest.php`, `UtilisateurModelTest.php` et `MigrateCommandTest.php`.

**Fonctions créées ou adaptées**

- `verifyEmail()` confirme une adresse après validation de son jeton.
- `resendEmailVerification()` permet de renvoyer le lien en respectant la limite de demandes.
- `envoyerLienVerification()` prépare un jeton et transmet le lien à la boîte d’envoi de développement.
- `registerRequest()` limite le nombre de demandes de vérification par adresse IP.
- `findUserIdForEmail()` recherche le compte associé à l’adresse à vérifier.
- `createToken()` crée un jeton de vérification temporaire et n’en conserve que l’empreinte.
- `verifyToken()` confirme le jeton et active l’adresse correspondante.
- `setPendingEmail()` conserve la nouvelle adresse en attente jusqu’à sa confirmation.
- `deliverEmailVerification()` écrit le lien de confirmation dans la boîte d’envoi locale.
- `mettreAJour()` dans le contrôleur garde l’adresse actuelle jusqu’à la vérification de la nouvelle.
- `login()` et `register()` ont été adaptés pour empêcher la connexion d’un nouveau compte non vérifié et lancer la vérification à l’inscription.

## Étape 3 : Journal des actions sensibles

**Fichiers créés ou modifiés**

- `projet-fligth/app/Model/AuditLogModel.php` : enregistrement et recherche des événements du journal.
- `projet-fligth/app/Controller/AdminJournalController.php` : préparation des filtres, de la pagination et des données affichées.
- `projet-fligth/app/views/admin/journal.php` : page d’administration utilisant la même barre latérale, barre supérieure et feuille de style que les autres pages administrateur.
- `projet-fligth/app/Controller/AuthController.php` : enregistrement des connexions échouées.
- `projet-fligth/app/Controller/UtilisateurController.php` : enregistrement des changements de rôle et des désactivations de comptes.
- `projet-fligth/app/Controller/CategorieController.php` : enregistrement des suppressions définitives de catégories.
- `projet-fligth/app/config/routes.php` et `projet-fligth/app/views/layouts/sidebar.php` : accès protégé par le rôle administrateur et lien dans la barre latérale.
- `projet-fligth/public/css/user.css` : styles des filtres et de la pagination assortis aux autres pages administrateur.
- `projet-fligth/migrations/20261211000003_create_audit_log.sql` et `projet-fligth/schemas.sql` : table `AuditLog` et index.
- `projet-fligth/SECURITY.md` et `Avancement_binome_niveau3_partie1.md` : règles de journalisation et suivi de l’étape.
- Tests : `projet-fligth/tests/Unit/AuditLogModelTest.php`, `AdminJournalControllerTest.php`, `AuthControllerTest.php`, `UtilisateurControllerTest.php`, `SidebarTest.php` et `MigrateCommandTest.php`.

**Fonctions créées ou adaptées**

- `recordFailedLogin()` enregistre un échec de connexion sans stocker l’adresse e-mail, le mot de passe ou l’adresse IP.
- `recordRoleChange()` conserve l’auteur, le compte concerné et les anciens et nouveaux rôles.
- `recordSoftDeletion()` enregistre la désactivation logique d’un compte.
- `recordPermanentDeletion()` enregistre la suppression définitive d’une catégorie.
- `getEntries()` récupère une page d’événements en appliquant les filtres choisis.
- `countEntries()` calcule le nombre d’événements correspondant aux filtres.
- `getUsers()` fournit les comptes disponibles dans le filtre utilisateur.
- `buildFilters()` construit les critères SQL paramétrés pour les recherches.
- `index()` valide les filtres, prépare la pagination et affiche la page du journal.
- `parseDate()`, `targetLabel()` et `detailsSummary()` valident les dates et préparent les libellés lisibles.
- `login()`, `mettreAJour()`, `desactiver()` et `confirmerSuppression()` ont été adaptés pour enregistrer les événements aux moments concernés.
