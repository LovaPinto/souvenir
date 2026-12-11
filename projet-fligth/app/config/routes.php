<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\BoutiqueController;
use App\Controller\CategorieController;
use App\Controller\DashboardController;
use App\Controller\GestionnaireCategorieProduitController;
use App\Controller\GestionnaireController;
use App\Controller\PostController;
use App\Controller\SouvenirController;
use App\Controller\VisiteurController;
use App\Middleware\AuthMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config): void {
    $router->get('/', [VisiteurController::class, 'index']);
    $router->get('/boutique', [BoutiqueController::class, 'index']);

    if (!DatabaseFactory::isEnabled($config)) {
        return;
    }

    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login/traitement', [AuthController::class, 'login']);
    $router->get('/inscription', [AuthController::class, 'showRegister']);
    $router->post('/inscription/traitement', [AuthController::class, 'register']);

    $router->group('', function (Router $router): void {
        $router->get('/dashboard', [DashboardController::class, 'index']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/me', [AuthController::class, 'me']);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);
        $router->group('/api', function (Router $router): void {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });

        $router->get('/categories', [CategorieController::class, 'index']);
        $router->get('/categories/ajouter', [CategorieController::class, 'ajouter']);
        $router->post('/categories/ajouter', [CategorieController::class, 'enregistrer']);
        $router->get('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'modifier']);
        $router->post('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'mettreAJour']);
        $router->get('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'supprimer']);
        $router->post('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'confirmerSuppression']);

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

    $router->group('/gestionnaire', function (Router $router): void {
        $router->get('', [GestionnaireController::class, 'index']);
        $router->get(
            '/categories-produits',
            [GestionnaireCategorieProduitController::class, 'index']
        );
        $router->get(
            '/categories-produits/ajouter',
            [GestionnaireCategorieProduitController::class, 'ajouter']
        );
        $router->post(
            '/categories-produits/ajouter',
            [GestionnaireCategorieProduitController::class, 'enregistrer']
        );
        $router->get(
            '/categories-produits/@id:[0-9]+',
            [GestionnaireCategorieProduitController::class, 'detail']
        );
        $router->get(
            '/categories-produits/@id:[0-9]+/modifier',
            [GestionnaireCategorieProduitController::class, 'modifier']
        );
        $router->post(
            '/categories-produits/@id:[0-9]+/modifier',
            [GestionnaireCategorieProduitController::class, 'mettreAJour']
        );
        $router->get(
            '/categories-produits/@id:[0-9]+/supprimer',
            [GestionnaireCategorieProduitController::class, 'confirmerSuppression']
        );
        $router->post(
            '/categories-produits/@id:[0-9]+/supprimer',
            [GestionnaireCategorieProduitController::class, 'supprimer']
        );
        $router->get('/@section:[a-z-]+', [GestionnaireController::class, 'section']);
        $router->post('/deconnexion', [AuthController::class, 'logout']);
    }, [GestionnaireMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
