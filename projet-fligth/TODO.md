# TODO — Espace Gestionnaire My Memories

Branche de travail : `Tsiky` (aucun commit, aucun push).
Base de travail : aucune migration appliquée sans autorisation.

## Statut

- Espace gestionnaire terminé et vérifié sur une base SQLite isolée.
- `composer check` : PHPUnit OK (69 tests, 461 assertions) et PHPStan niveau 8 sans erreur.
- Les migrations ne sont **pas** appliquées à `app/database/database.sqlite`.
  Application à la base de travail à faire uniquement après autorisation explicite :
  `cd projet-fligth && php migrate.php` (ou `php runway migrate`).

## Analyse de l'existant

- [x] Vérifier l'espace gestionnaire, le menu et le middleware `GestionnaireMiddleware`.
- [x] Vérifier la gestion des catégories de produits (déjà opérationnelle, non recréée).
- [x] Vérifier le schéma commercial existant (`produit`, `commande`, `commande_detail`, `historique_commande`).
- [x] Vérifier `migrate.php`, `schema.sql` / `seed.sql` absents, CSS bleu marine et architecture MVC.

## 1. Base de données et migrations

- [x] Migration `client` (suppression logique, index, contraintes).
- [x] Migration champs produit : `actif`, `deleted_at`, index.
- [x] Migration historique des prix (`produit_prix_historique`).
- [x] Migration mouvements de stock (`stock_mouvement`).
- [x] Migration commandes : statuts `draft`, `validated`, `delivered`, `cancelled`, `client_id`, conservation de l'auteur.
- [x] Migration historique des commandes avec les nouveaux statuts.
- [x] Créer `schema.sql` complet.
- [x] Créer `seed.sql` de démonstration sans réinitialiser la base.
- [x] Tester toutes les migrations sur une base SQLite isolée.

## 2. Modèles

- [x] `Client` : liste, recherche, tri, filtres, ajout, modification, détail, suppression logique, commandes.
- [x] `Produit` : liste, recherche, tri, filtres, CRUD logique, activation, disponibilité, image.
- [x] `ProduitPrixHistorique` : liste et historique.
- [x] `StockMouvement` : liste, entrées, sorties, alertes.
- [x] `Commande` : création multi-lignes, prix unitaire figé, total, transitions de statut, transactions.
- [x] `HistoriqueCommande` : liste globale et par commande.
- [x] Gestion automatique des stocks à la validation et à l'annulation, sans double mouvement.

## 3. Contrôleurs et routes

- [x] `GestionnaireClientController` + routes.
- [x] `GestionnaireProduitController` + routes.
- [x] `GestionnairePrixController` + routes.
- [x] `GestionnaireStockController` + routes.
- [x] `GestionnaireCommandeController` + routes.
- [x] `GestionnaireHistoriqueController` + routes.
- [x] Base commune (CSRF, jetons anti-double envoi, flashs, pagination).
- [x] Vérification des autorisations (groupe gestionnaire uniquement).
- [x] URLs de formulaires sans double slash.

## 4. Interfaces Twig

- [x] Liste / ajout / modification / détail / suppression des clients.
- [x] Liste / ajout / modification / détail / suppression des produits.
- [x] Gestion des prix et historique.
- [x] Gestion des stocks, entrées, sorties, mouvements et alertes.
- [x] Liste / création / détail / traitement des commandes.
- [x] Historique global des commandes.
- [x] Messages de succès, d'erreur, listes vides, pagination, filtres conservés.

## 5. Exigences du professeur

- [x] Validation serveur et erreurs près des champs.
- [x] Conservation des saisies après erreur.
- [x] Protection contre le double envoi (jetons à usage unique + PRG).
- [x] Suppression logique `deleted_at`.
- [x] Suppression définitive réservée à l'administrateur (non exposée au gestionnaire).
- [x] Protection des données liées.
- [x] Protection CSRF sur toutes les écritures.
- [x] Recherche, tri, filtres et pagination côté serveur.
- [x] Paramètres conservés dans les URLs.

## 6. Tests et qualité

- [x] Tests PHPUnit des migrations.
- [x] Tests PHPUnit des modèles (prix, stocks, commandes).
- [x] Tests PHPUnit des contrôleurs (CSRF, validations, autorisations).
- [x] Tests des vues (pas de `//`, pas de JavaScript).
- [x] Exécuter `composer test`.
- [x] Exécuter `composer analyse` (PHPStan niveau 8).
- [x] Corriger toutes les erreurs.

## 7. Rapport final

- [x] Fonctionnalités terminées / restantes.
- [x] Liste des migrations, fichiers créés et modifiés.
- [x] Résultats PHPUnit et PHPStan.
- [x] Commandes de migration.
- [x] Scénarios de test dans Firefox.
