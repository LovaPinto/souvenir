<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \App\Utils\Config $config
 */

use App\Controller\AdminJournalController;
use App\Controller\AuthController;
use App\Controller\BoutiqueController;
use App\Controller\CategorieController;
use App\Controller\CompteController;
use App\Controller\DashboardController;
use App\Controller\GestionnaireCategorieProduitController;
use App\Controller\GestionnaireClientController;
use App\Controller\GestionnaireCommandeController;
use App\Controller\GestionnaireController;
use App\Controller\GestionnaireHistoriqueController;
use App\Controller\GestionnairePrixController;
use App\Controller\GestionnaireProduitController;
use App\Controller\GestionnaireStockController;
use App\Controller\MesCommandesController;
use App\Controller\NotificationController;
use App\Controller\PanierController;
use App\Controller\PostController;
use App\Controller\SouvenirController;
use App\Controller\UtilisateurController;
use App\Controller\VisiteurController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config): void {
    $router->get('/', [VisiteurController::class, 'index']);

    if (!DatabaseFactory::isEnabled($config)) {
        $router->get('/boutique', [VisiteurController::class, 'boutiqueIndisponible']);
        return;
    }

    $router->get('/boutique', [BoutiqueController::class, 'index']);
    $router->get('/boutique/@id:[0-9]+', [BoutiqueController::class, 'detail']);

    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login/traitement', [AuthController::class, 'login']);
    $router->get('/inscription', [AuthController::class, 'showRegister']);
    $router->post('/inscription/traitement', [AuthController::class, 'register']);

    $router->get('/email-verifier', [AuthController::class, 'verifyEmail']);
    $router->post('/email-verification/renvoyer', [AuthController::class, 'resendEmailVerification']);
    $router->get('/mot-de-passe-oublie', [AuthController::class, 'showPasswordResetRequest']);
    $router->post('/mot-de-passe-oublie', [AuthController::class, 'requestPasswordReset']);
    $router->get('/mot-de-passe-reinitialiser', [AuthController::class, 'showPasswordResetForm']);
    $router->post('/mot-de-passe-reinitialiser', [AuthController::class, 'resetPassword']);

    $router->group('', function (Router $router): void {
        $router->get('/dashboard', [DashboardController::class, 'index']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/me', [AuthController::class, 'me']);

        $router->get('/panier', [PanierController::class, 'index']);
        $router->post('/panier/ajouter/@id:[0-9]+', [PanierController::class, 'ajouter']);
        $router->post('/panier/@id:[0-9]+/modifier', [PanierController::class, 'modifier']);
        $router->post('/panier/@id:[0-9]+/supprimer', [PanierController::class, 'supprimer']);
        $router->get('/panier/commander', [PanierController::class, 'commander']);
        $router->post('/panier/commander', [PanierController::class, 'creerCommande']);

        $router->get('/mes-commandes', [MesCommandesController::class, 'index']);
        $router->get('/mes-commandes/@id:[0-9]+', [MesCommandesController::class, 'detail']);
        $router->get(
            '/mes-commandes/@id:[0-9]+/annuler',
            [MesCommandesController::class, 'confirmerAnnulation']
        );
        $router->post(
            '/mes-commandes/@id:[0-9]+/annuler',
            [MesCommandesController::class, 'annuler']
        );

        $router->get('/notifications', [NotificationController::class, 'index']);
        $router->post(
            '/notifications/tout-marquer-lues',
            [NotificationController::class, 'toutMarquerLues']
        );
        $router->post(
            '/notifications/@id:[0-9]+/lue',
            [NotificationController::class, 'marquerLue']
        );

        $router->get('/profil', [CompteController::class, 'profil']);
        $router->post('/profil', [CompteController::class, 'mettreAJourProfil']);
        $router->get('/parametres', [CompteController::class, 'parametres']);
        $router->post('/parametres/preferences', [CompteController::class, 'mettreAJourPreferences']);
        $router->post('/parametres/mot-de-passe', [CompteController::class, 'changerMotDePasse']);
        $router->get('/historique', [CompteController::class, 'historique']);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);
        $router->group('/api', function (Router $router): void {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });

        $router->group('', function (Router $router): void {
            $router->get('/categories', [CategorieController::class, 'index']);
            $router->get('/categories/ajouter', [CategorieController::class, 'ajouter']);
            $router->post('/categories/ajouter', [CategorieController::class, 'enregistrer']);
            $router->get('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'modifier']);
            $router->post('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'mettreAJour']);
            $router->get('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'supprimer']);
            $router->post('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'confirmerSuppression']);

            $router->get('/utilisateurs', [UtilisateurController::class, 'index']);
            $router->get('/utilisateurs/ajouter', [UtilisateurController::class, 'ajouter']);
            $router->post('/utilisateurs/ajouter', [UtilisateurController::class, 'enregistrer']);
            $router->get('/utilisateurs/@id:[0-9]+/modifier', [UtilisateurController::class, 'modifier']);
            $router->post('/utilisateurs/@id:[0-9]+/modifier', [UtilisateurController::class, 'mettreAJour']);
            $router->post('/utilisateurs/@id:[0-9]+/desactiver', [UtilisateurController::class, 'desactiver']);
            $router->get('/admin/journal', [AdminJournalController::class, 'index']);
        }, [AdminMiddleware::class]);

        $router->get('/souvenirs', [SouvenirController::class, 'index']);
        $router->get('/souvenirs/ajouter', [SouvenirController::class, 'ajouter']);
        $router->post('/souvenirs/ajouter', [SouvenirController::class, 'enregistrer']);
        $router->get('/souvenirs/@id', [SouvenirController::class, 'detail']);
        $router->get('/souvenirs/@id/modifier', [SouvenirController::class, 'modifier']);
        $router->post('/souvenirs/@id/modifier', [SouvenirController::class, 'mettreAJour']);
        $router->get('/souvenirs/@id/supprimer', [SouvenirController::class, 'supprimer']);
        $router->post('/souvenirs/@id/supprimer', [SouvenirController::class, 'confirmerSuppression']);
        $router->get('/favoris', [SouvenirController::class, 'favoris']);
        $router->post('/souvenirs/@id:[0-9]+/favori', [SouvenirController::class, 'basculerFavori']);
        $router->get('/corbeille', [SouvenirController::class, 'corbeille']);
        $router->post('/corbeille/@id:[0-9]+/restaurer', [SouvenirController::class, 'restaurerSouvenir']);
        $router->get('/corbeille/@id:[0-9]+/supprimer', [SouvenirController::class, 'confirmerSuppressionDefinitive']);
        $router->post('/corbeille/@id:[0-9]+/supprimer', [SouvenirController::class, 'supprimerDefinitivement']);
        $router->get('/corbeille/vider', [SouvenirController::class, 'confirmerViderCorbeille']);
        $router->post('/corbeille/vider', [SouvenirController::class, 'viderCorbeille']);
    }, [AuthMiddleware::class]);


    require __DIR__ . '/../api/routes.php';
    $router->group('/gestionnaire', function (Router $router): void {
        $router->get('', [GestionnaireController::class, 'index']);
        $router->get('/categories-produits', [GestionnaireCategorieProduitController::class, 'index']);
        $router->get('/categories-produits/ajouter', [GestionnaireCategorieProduitController::class, 'ajouter']);
        $router->post('/categories-produits/ajouter', [GestionnaireCategorieProduitController::class, 'enregistrer']);
        $router->get('/categories-produits/@id:[0-9]+', [GestionnaireCategorieProduitController::class, 'detail']);
        $router->get('/categories-produits/@id:[0-9]+/modifier', [GestionnaireCategorieProduitController::class, 'modifier']);
        $router->post('/categories-produits/@id:[0-9]+/modifier', [GestionnaireCategorieProduitController::class, 'mettreAJour']);
        $router->get('/categories-produits/@id:[0-9]+/supprimer', [GestionnaireCategorieProduitController::class, 'confirmerSuppression']);
        $router->post('/categories-produits/@id:[0-9]+/supprimer', [GestionnaireCategorieProduitController::class, 'supprimer']);

        $router->get('/clients', [GestionnaireClientController::class, 'index']);
        $router->get('/clients/ajouter', [GestionnaireClientController::class, 'ajouter']);
        $router->post('/clients/ajouter', [GestionnaireClientController::class, 'enregistrer']);
        $router->get('/clients/@id:[0-9]+', [GestionnaireClientController::class, 'detail']);
        $router->get('/clients/@id:[0-9]+/modifier', [GestionnaireClientController::class, 'modifier']);
        $router->post('/clients/@id:[0-9]+/modifier', [GestionnaireClientController::class, 'mettreAJour']);
        $router->get('/clients/@id:[0-9]+/supprimer', [GestionnaireClientController::class, 'confirmerSuppression']);
        $router->post('/clients/@id:[0-9]+/supprimer', [GestionnaireClientController::class, 'supprimer']);

        $router->get('/produits', [GestionnaireProduitController::class, 'index']);
        $router->get('/produits/ajouter', [GestionnaireProduitController::class, 'ajouter']);
        $router->post('/produits/ajouter', [GestionnaireProduitController::class, 'enregistrer']);
        $router->get('/produits/@id:[0-9]+', [GestionnaireProduitController::class, 'detail']);
        $router->get('/produits/@id:[0-9]+/modifier', [GestionnaireProduitController::class, 'modifier']);
        $router->post('/produits/@id:[0-9]+/modifier', [GestionnaireProduitController::class, 'mettreAJour']);
        $router->get('/produits/@id:[0-9]+/supprimer', [GestionnaireProduitController::class, 'confirmerSuppression']);
        $router->post('/produits/@id:[0-9]+/supprimer', [GestionnaireProduitController::class, 'supprimer']);
        $router->post('/produits/@id:[0-9]+/activer', [GestionnaireProduitController::class, 'activer']);
        $router->post('/produits/@id:[0-9]+/desactiver', [GestionnaireProduitController::class, 'desactiver']);
        $router->post('/produits/@id:[0-9]+/disponible', [GestionnaireProduitController::class, 'rendreDisponible']);
        $router->post('/produits/@id:[0-9]+/indisponible', [GestionnaireProduitController::class, 'rendreIndisponible']);

        $router->get('/prix', [GestionnairePrixController::class, 'index']);
        $router->get('/prix/historique', [GestionnairePrixController::class, 'historique']);
        $router->get('/prix/@id:[0-9]+/historique', [GestionnairePrixController::class, 'historiqueProduit']);
        $router->get('/prix/@id:[0-9]+', [GestionnairePrixController::class, 'modifier']);
        $router->post('/prix/@id:[0-9]+', [GestionnairePrixController::class, 'mettreAJour']);

        $router->get('/stocks', [GestionnaireStockController::class, 'index']);
        $router->get('/stocks/mouvements', [GestionnaireStockController::class, 'mouvements']);
        $router->get('/stocks/@id:[0-9]+/historique', [GestionnaireStockController::class, 'historique']);
        $router->get('/stocks/@id:[0-9]+/entree', [GestionnaireStockController::class, 'entree']);
        $router->post('/stocks/@id:[0-9]+/entree', [GestionnaireStockController::class, 'enregistrerEntree']);
        $router->get('/stocks/@id:[0-9]+/sortie', [GestionnaireStockController::class, 'sortie']);
        $router->post('/stocks/@id:[0-9]+/sortie', [GestionnaireStockController::class, 'enregistrerSortie']);

        $router->get('/commandes', [GestionnaireCommandeController::class, 'index']);
        $router->get('/commandes/ajouter', [GestionnaireCommandeController::class, 'ajouter']);
        $router->post('/commandes/ajouter', [GestionnaireCommandeController::class, 'enregistrer']);
        $router->get('/commandes/@id:[0-9]+', [GestionnaireCommandeController::class, 'detail']);
        $router->post('/commandes/@id:[0-9]+/valider', [GestionnaireCommandeController::class, 'valider']);
        $router->post('/commandes/@id:[0-9]+/livrer', [GestionnaireCommandeController::class, 'livrer']);
        $router->get('/commandes/@id:[0-9]+/annuler', [GestionnaireCommandeController::class, 'confirmerAnnulation']);
        $router->post('/commandes/@id:[0-9]+/annuler', [GestionnaireCommandeController::class, 'annuler']);

        $router->get('/historique', [GestionnaireHistoriqueController::class, 'index']);
        $router->get('/@section:[a-z-]+', [GestionnaireController::class, 'section']);
        $router->post('/deconnexion', [AuthController::class, 'logout']);
    }, [GestionnaireMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
