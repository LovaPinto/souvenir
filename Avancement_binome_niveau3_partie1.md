# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.
&
## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | LovaPinto |
| ETU 1 (numéro étudiant du membre 1) | 4526 |
| Membre 2 (nom, prénom) | Tsiky2006 |
| ETU 2 (numéro étudiant du membre 2) | 4139 |
| Contexte choisi (gargote, papeterie, autre) | … |
| Nom du projet | Mes souvenirs |
| Adresse du dépôt Git | https://github.com/LovaPinto/souvenir/tree/main/projet-fligth |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-11 |
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-11 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-11 |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-11 | 4526 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-11 | 4526 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-11 | 4526 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-11 | 4526 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-11 | 4526 |
| Message identique que le compte existe ou non | [x] | 2026-12-11 | 4526 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-11 | 4526 |

**Choix à justifier :**

- Durée de validité du jeton : 30 minutes, afin de limiter la période d'exposition en cas de fuite du lien.
- Le jeton est généré aléatoirement (256 bits) et seul son SHA-256 est stocké en base ; le lien brut est conservé dans la boîte d'envoi simulée locale.
- Envoi simulé en développement : le dernier lien est écrit dans `projet-fligth/app/log/password-reset-outbox.json`, hors du dossier public et ignoré par Git. Ce mode est désactivé hors développement.
- Limitation : 5 demandes par adresse IP sur une période glissante de 15 minutes.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

L'expiration limite la durée pendant laquelle un lien intercepté peut être utilisé.
L'usage unique empêche de rejouer le même lien après une réinitialisation réussie.
Une nouvelle demande invalide aussi les anciens jetons encore actifs du compte.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | … | … |
| Lien de vérification envoyé à l'inscription | [x] | … | … |
| Renvoi possible du lien | [x] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Les anciens comptes sont considérés comme vérifiés par la migration afin de préserver leur accès. Les nouveaux comptes ne peuvent pas se connecter avant d'avoir confirmé leur adresse. Lors d'un changement d'adresse, l'ancienne reste utilisée jusqu'à la confirmation de la nouvelle.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-11 | 4526 |
| Connexions échouées enregistrées | [x] | 2026-12-11 | 4526 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-11 | 4526 |
| Changements de rôle enregistrés | [x] | 2026-12-11 | 4526 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | 4526 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-11 | 4526 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-11 | 4526 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée | Repérer les tentatives d'accès non abouties sans conserver l'adresse saisie, le mot de passe ou l'IP. |
| Suppression logique d'un compte | Garder une trace de la désactivation et de l'administrateur qui l'a déclenchée. |
| Suppression définitive d'une catégorie | Conserver une trace d'une suppression irréversible et de son auteur. |
| Changement de rôle | Comprendre quand et par qui les privilèges d'un compte ont été modifiés. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [ ] | … | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | … |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| … | … | … |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Conforme — test PHPUnit réussi : le jeton expiré est refusé avec « Ce lien est invalide ou expiré. Demandez-en un nouveau. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Conforme — test PHPUnit réussi : le second usage du jeton est refusé |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Conforme — test PHPUnit réussi : les adresses connue et inconnue reçoivent le même message |
| Plusieurs demandes rapprochées | Limite appliquée | Conforme — test PHPUnit réussi : cinq demandes sont acceptées puis la demande suivante est limitée par adresse IP |
| Accès au journal avec un compte non administrateur | Refus (403) | Non conforme — l'accès est refusé, mais le middleware redirige vers le tableau de bord au lieu de retourner HTTP 403 |
| Changement de statut non autorisé par un utilisateur | Refus | Conforme — les routes de gestion des utilisateurs sont protégées par `AuthMiddleware` et `AdminMiddleware` ; un utilisateur non administrateur est redirigé |

**Autres tests réalisés :** 13 tests PHPUnit ciblés, 66 assertions au total : réinitialisation du mot de passe, limitation des demandes, accès administrateur, contrôle du journal et mise à jour des utilisateurs.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : https://github.com/LovaPinto/souvenir/commit/870fd5ef46fc94aefbb90bc4e1f0db034e7ebd93**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** ecriture de code(syntaxe) ,  

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** beaucoup de verification a faire en utilisa 

**Points à reprendre avec l'enseignant :** …
