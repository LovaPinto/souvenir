<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\DashboardController;
use App\Controller\CategorieController;
use App\Controller\SouvenirController;

// GESTION DES CATEGORIES

$router->get('/categories', [CategorieController::class, 'index']);

$router->get('/categories/ajouter', [CategorieController::class, 'ajouter']);

$router->post('/categories/ajouter', [CategorieController::class, 'enregistrer']);

$router->get('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'modifier']);

$router->post('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'mettreAJour']);

$router->get('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'supprimer']);

$router->post('/categories/@id:[0-9]+/supprimer', [CategorieController::class, 'confirmerSuppression']);

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/dashboard', [DashboardController::class, 'index']);
    $router->get('/categories', [CategorieController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });

        $router->get('/login', [AuthController::class, 'showLogin']);
        $router->post('/login/traitement', [AuthController::class, 'login']);
        $router->get('/inscription', [AuthController::class, 'showRegister']);
        $router->post('/inscription/traitement', [AuthController::class, 'register']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/me', [AuthController::class, 'me']);
    }
}, [SecurityHeadersMiddleware::class]);

// GESTION DES CATEGORIES

$router->get(
    '/categories',
    [CategorieController::class, 'index']
);

$router->get(
    '/categories/ajouter',
    [CategorieController::class, 'ajouter']
);

$router->post(
    '/categories/ajouter',
    [CategorieController::class, 'enregistrer']
);

$router->get(
    '/categories/@id:[0-9]+/modifier',
    [CategorieController::class, 'modifier']
);

$router->post(
    '/categories/@id:[0-9]+/modifier',
    [CategorieController::class, 'mettreAJour']
);

$router->get(
    '/categories/@id:[0-9]+/supprimer',
    [CategorieController::class, 'supprimer']
);

$router->post(
    '/categories/@id:[0-9]+/supprimer',
    [CategorieController::class, 'confirmerSuppression']
);


// GESTION DES SOUVENIRS

// Corbeille
$router->get('/corbeille', [
    SouvenirController::class, 'corbeille'
]);
$router->post('/corbeille/@id:[0-9]+/restaurer', [
    SouvenirController::class, 'restaurerSouvenir'
]);
$router->get('/corbeille/@id:[0-9]+/supprimer', [
    SouvenirController::class, 'confirmerSuppressionDefinitive'
]);
$router->post('/corbeille/@id:[0-9]+/supprimer', [
    SouvenirController::class, 'supprimerDefinitivement'
]);
$router->get('/corbeille/vider', [
    SouvenirController::class, 'confirmerViderCorbeille'
]);
$router->post('/corbeille/vider', [
    SouvenirController::class, 'viderCorbeille'
]);

// Favoris
$router->get('/favoris', [
    SouvenirController::class, 'favoris'
]);

// Basculer l'etat favori depuis la liste ou la page favoris
$router->post('/souvenirs/@id:[0-9]+/favori', [
    SouvenirController::class, 'basculerFavori'
]);

// Liste et recherche
$router->get('/souvenirs', [
    SouvenirController::class, 'index'
]);

// Ajouter
$router->get('/souvenirs/ajouter', [
    SouvenirController::class, 'ajouter'
]);

$router->post('/souvenirs/ajouter', [
    SouvenirController::class, 'enregistrer'
]);

// Voir
$router->get('/souvenirs/@id', [
    SouvenirController::class, 'detail'
]);

// Modifier
$router->get('/souvenirs/@id/modifier', [
    SouvenirController::class, 'modifier'
]);

$router->post('/souvenirs/@id/modifier', [
    SouvenirController::class, 'mettreAJour'
]);

// Supprimer
$router->get('/souvenirs/@id/supprimer', [
    SouvenirController::class, 'supprimer'
]);

$router->post('/souvenirs/@id/supprimer', [
    SouvenirController::class, 'confirmerSuppression'
]);