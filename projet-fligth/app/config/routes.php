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
use App\Controller\UtilisateurController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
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
    $router->get('/categories', [CategorieController::class, 'index']);

    // Espace personnel - accessible Ã  tout utilisateur connectÃ© (USER ou ADMIN)
    $router->group('', function (Router $router) {
        $router->get('/dashboard', [DashboardController::class, 'index']);
    }, [AuthMiddleware::class]);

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
        $router->get('/email-verifier', [AuthController::class, 'verifyEmail']);
        $router->post('/email-verification/renvoyer', [AuthController::class, 'resendEmailVerification']);
        $router->get('/mot-de-passe-oublie', [AuthController::class, 'showPasswordResetRequest']);
        $router->post('/mot-de-passe-oublie', [AuthController::class, 'requestPasswordReset']);
        $router->get('/mot-de-passe-reinitialiser', [AuthController::class, 'showPasswordResetForm']);
        $router->post('/mot-de-passe-reinitialiser', [AuthController::class, 'resetPassword']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/me', [AuthController::class, 'me']);

        // Gestion des utilisateurs - réservé aux administrateurs
        $router->group('', function (Router $router) {
            $router->get(
                '/utilisateurs',
                [UtilisateurController::class, 'index']
            );

            $router->get(
                '/utilisateurs/ajouter',
                [UtilisateurController::class, 'ajouter']
            );

            $router->post(
                '/utilisateurs/ajouter',
                [UtilisateurController::class, 'enregistrer']
            );

            $router->get(
                '/utilisateurs/@id:[0-9]+/modifier',
                [UtilisateurController::class, 'modifier']
            );

            $router->post(
                '/utilisateurs/@id:[0-9]+/modifier',
                [UtilisateurController::class, 'mettreAJour']
            );

            $router->post(
                '/utilisateurs/@id:[0-9]+/desactiver',
                [UtilisateurController::class, 'desactiver']
            );
        }, [AuthMiddleware::class, AdminMiddleware::class]);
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

