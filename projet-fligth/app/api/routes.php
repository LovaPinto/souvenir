<?php

declare(strict_types=1);

use App\api\v1\CommandeControllerV1;
use App\Middleware\GestionnaireMiddleware;
use flight\net\Router;
use App\api\v2\CommandeControllerV2;
use App\api\DeprecationMiddleware;

require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/v1/CommandePresenterV1.php';
require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/v2/CommandePresenterV2.php';
require_once __DIR__ . '/v2/CommandeControllerV2.php';
require_once __DIR__ . '/DeprecationMiddleware.php';

$router->group('/api/v1', function (Router $router): void {

    // Lister
    $router->get(
        '/commandes',
        [CommandeControllerV1::class, 'lister']
    );

    // Consulter
    $router->get(
        '/commandes/@id:[0-9]+',
        [CommandeControllerV1::class, 'lire']
    );

    // Créer
    $router->post(
        '/commandes',
        [CommandeControllerV1::class, 'creer']
    );

    // Modifier
    $router->put(
        '/commandes/@id:[0-9]+',
        [CommandeControllerV1::class, 'modifier']
    );

    // Supprimer
    $router->delete(
        '/commandes/@id:[0-9]+',
        [CommandeControllerV1::class, 'supprimer']
    );

}, [
    DeprecationMiddleware::class,
    GestionnaireMiddleware::class
]);

$router->group('/api/v2', function (Router $router): void {

    $router->get(
        '/commandes',
        [CommandeControllerV2::class, 'lister']
    );

    $router->get(
        '/commandes/@id:[0-9]+',
        [CommandeControllerV2::class, 'lire']
    );

    $router->post(
        '/commandes',
        [CommandeControllerV2::class, 'creer']
    );

    $router->put(
        '/commandes/@id:[0-9]+',
        [CommandeControllerV2::class, 'modifier']
    );

    $router->delete(
        '/commandes/@id:[0-9]+',
        [CommandeControllerV2::class, 'supprimer']
    );

}, [
    DeprecationMiddleware::class,
    GestionnaireMiddleware::class
]);
