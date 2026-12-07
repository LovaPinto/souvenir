# TO-DO LIST — My Memories

## Informations du projet

- Thème : Gestion de souvenirs personnels
- Framework : FlightPHP
- Base de données : SQLite3
- Frontend : HTML et CSS
- Acteurs : Administrateur et Utilisateur

---

## 1. Tâches communes

### Conception
- [ ] Définir le contexte
- [ ] Définir la problématique
- [ ] Définir la solution
- [ ] Lister les fonctionnalités
- [ ] Définir les règles de gestion
- [ ] Créer le MCD
- [ ] Créer le MLD

### Configuration du projet
- [ ] Créer le repository GitHub
- [ ] Installer FlightPHP
- [ ] Configurer SQLite3
- [ ] Créer les tables de la base de données
- [ ] Insérer les données de test
- [ ] Mettre en place l'architecture MVC
- [ ] Définir le design général
- [ ] Créer la branche feature/admin
- [ ] Créer la branche feature/user

---

## 2. PERSONNE 1 — ADMINISTRATEUR

### 2.1. Authentification commune
- [ ] Interface de connexion
- [ ] Interface d'inscription
- [ ] Connexion
- [ ] Inscription
- [ ] Déconnexion
- [ ] Mot de passe oublié
- [ ] Réinitialisation du mot de passe
- [ ] Vérification de l'adresse e-mail
- [ ] Hachage des mots de passe
- [ ] Gestion des sessions
- [ ] Limitation des tentatives de connexion

### 2.2. Autorisation
- [ ] Gestion des rôles Admin et User
- [ ] Protection des routes
- [ ] Vérification des permissions
- [ ] Redirection selon le rôle
- [ ] Vérification du statut du compte

### 2.3. Navigation
- [ ] Créer le menu administrateur
- [ ] Créer les liens de navigation
- [ ] Ajouter les boutons de retour
- [ ] Ajouter le fil d'Ariane

### 2.4. Tableau de bord administrateur
- [ ] Afficher le nombre total d'utilisateurs
- [ ] Afficher le nombre de comptes actifs
- [ ] Afficher le nombre de comptes inactifs
- [ ] Afficher le nombre de catégories
- [ ] Afficher les derniers utilisateurs inscrits
- [ ] Afficher les nouveaux utilisateurs du mois

### 2.5. Gestion des utilisateurs
- [ ] Afficher la liste des utilisateurs
- [ ] Rechercher un utilisateur
- [ ] Filtrer les utilisateurs par statut
- [ ] Trier les utilisateurs
- [ ] Ajouter la pagination
- [ ] Consulter le détail d'un utilisateur
- [ ] Désactiver un compte
- [ ] Réactiver un compte
- [ ] Confirmer la désactivation
- [ ] Confirmer la réactivation

### 2.6. Gestion des catégories
- [ ] Afficher la liste des catégories
- [ ] Rechercher une catégorie
- [ ] Trier les catégories
- [ ] Ajouter la pagination
- [ ] Créer le formulaire d'ajout
- [ ] Ajouter une catégorie
- [ ] Créer le formulaire de modification
- [ ] Modifier une catégorie
- [ ] Vérifier si une catégorie est utilisée
- [ ] Confirmer la suppression
- [ ] Supprimer une catégorie non utilisée
- [ ] Vérifier les doublons

### 2.7. Retour utilisateur
- [ ] Afficher les messages de succès
- [ ] Afficher les messages d'erreur
- [ ] Afficher les messages de confirmation
- [ ] Gérer les listes vides
- [ ] Valider les formulaires côté serveur

---

## 3. PERSONNE 2 — UTILISATEUR

### 3.1. Navigation
- [ ] Créer le menu utilisateur
- [ ] Créer les liens de navigation
- [ ] Ajouter les boutons de retour
- [ ] Ajouter le fil d'Ariane

### 3.2. Tableau de bord utilisateur
- [ ] Afficher le nombre total de souvenirs
- [ ] Afficher le nombre de favoris
- [ ] Afficher le nombre de catégories utilisées
- [ ] Afficher les derniers souvenirs ajoutés
- [ ] Afficher les souvenirs par catégorie
- [ ] Créer un graphique en HTML et CSS
- [ ] Ajouter un filtre par période
- [ ] Ajouter un raccourci pour créer un souvenir

### 3.3. Gestion des souvenirs

#### Liste
- [ ] Afficher la liste des souvenirs
- [ ] Rechercher un souvenir
- [ ] Filtrer par catégorie
- [ ] Filtrer par année
- [ ] Trier par titre
- [ ] Trier par date
- [ ] Ajouter la pagination

#### Ajout
- [ ] Créer le formulaire d'ajout
- [ ] Saisir le titre
- [ ] Sélectionner une catégorie
- [ ] Saisir la date du souvenir
- [ ] Saisir le lieu
- [ ] Saisir la description
- [ ] Valider les champs
- [ ] Enregistrer le souvenir

#### Détail
- [ ] Afficher le titre
- [ ] Afficher la catégorie
- [ ] Afficher la date du souvenir
- [ ] Afficher le lieu
- [ ] Afficher la description
- [ ] Afficher la date de création
- [ ] Afficher la date de modification
- [ ] Afficher l'historique
- [ ] Ajouter les boutons d'action
- [ ] Ajouter le bouton de retour

#### Modification
- [ ] Créer le formulaire de modification
- [ ] Préremplir les informations
- [ ] Valider les nouvelles informations
- [ ] Enregistrer les modifications

#### Autorisation
- [ ] Vérifier la propriété des souvenirs
- [ ] Empêcher l'accès aux souvenirs des autres
- [ ] Protéger les routes utilisateur

### 3.4. Gestion des favoris
- [ ] Ajouter un souvenir aux favoris
- [ ] Retirer un souvenir des favoris
- [ ] Afficher la liste des favoris
- [ ] Rechercher dans les favoris

### 3.5. Suppression et corbeille
- [ ] Créer la page de confirmation
- [ ] Effectuer la suppression logique
- [ ] Afficher la liste des souvenirs supprimés
- [ ] Restaurer un souvenir
- [ ] Confirmer la suppression définitive
- [ ] Supprimer définitivement un souvenir
- [ ] Journaliser les suppressions

### 3.6. Profil et paramètres communs
- [ ] Afficher les informations personnelles
- [ ] Modifier le nom
- [ ] Modifier l'adresse e-mail
- [ ] Vérifier la nouvelle adresse e-mail
- [ ] Changer le mot de passe
- [ ] Vérifier l'ancien mot de passe
- [ ] Gérer les préférences
- [ ] Gérer les notifications

### 3.7. Retour utilisateur
- [ ] Afficher les messages de succès
- [ ] Afficher les messages d'erreur
- [ ] Afficher les messages de confirmation
- [ ] Gérer les listes vides
- [ ] Gérer les recherches sans résultat
- [ ] Conserver les saisies en cas d'erreur
- [ ] Créer la page 403
- [ ] Créer la page 404

---

## 4. Tests et intégration finale

### Tests administrateur
- [ ] Tester la connexion
- [ ] Tester les autorisations
- [ ] Tester la gestion des utilisateurs
- [ ] Tester la désactivation des comptes
- [ ] Tester la réactivation des comptes
- [ ] Tester l'ajout des catégories
- [ ] Tester la modification des catégories
- [ ] Tester la suppression des catégories
- [ ] Tester le tableau de bord

### Tests utilisateur
- [ ] Tester l'inscription
- [ ] Tester la connexion
- [ ] Tester l'ajout d'un souvenir
- [ ] Tester la modification d'un souvenir
- [ ] Tester la consultation d'un souvenir
- [ ] Tester la recherche
- [ ] Tester les filtres
- [ ] Tester la pagination
- [ ] Tester les favoris
- [ ] Tester la suppression
- [ ] Tester la restauration
- [ ] Tester la suppression définitive
- [ ] Tester la modification du profil
- [ ] Tester le changement de mot de passe
- [ ] Tester la confidentialité des souvenirs

### Intégration
- [ ] Fusionner les branches Git
- [ ] Vérifier la cohérence de la base de données
- [ ] Vérifier les permissions
- [ ] Vérifier les routes
- [ ] Sécuriser les formulaires contre les attaques CSRF
- [ ] Utiliser les requêtes SQL préparées
- [ ] Corriger les erreurs
- [ ] Finaliser le design
- [ ] Rédiger le README.md
- [ ] Préparer la présentation du projet

---

## 5. Validation des 10 besoins fondamentaux

- [ ] Besoin 01 : Authentification
- [ ] Besoin 02 : Autorisation
- [ ] Besoin 03 : Navigation
- [ ] Besoin 04 : Liste
- [ ] Besoin 05 : Détail
- [ ] Besoin 06 : Formulaire
- [ ] Besoin 07 : Suppression
- [ ] Besoin 08 : Tableau de bord
- [ ] Besoin 09 : Profil et paramètres
- [ ] Besoin 10 : Retour utilisateur

---

## 6. Fonctionnalités facultatives

- [ ] Ajouter une photo à un souvenir
- [ ] Modifier une photo
- [ ] Supprimer une photo
- [ ] Choisir la langue de l'application

---

## 7. Contraintes du projet

- Utiliser FlightPHP.
- Utiliser SQLite3.
- Utiliser HTML et CSS.
- Ne pas utiliser JavaScript.
- Respecter les 10 besoins fondamentaux.
- Respecter la confidentialité des souvenirs.
- L'administrateur ne peut pas consulter les souvenirs privés.
- L'administrateur ne consulte pas les statistiques des souvenirs.
- Chaque utilisateur possède ses propres souvenirs.
- Ne pas développer deux fois les fonctionnalités communes.