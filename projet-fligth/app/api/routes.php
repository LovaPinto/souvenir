<?php

declare(strict_types=1);

use App\api\v1\CommandeControllerV1;
use App\Middleware\GestionnaireMiddleware;
use flight\net\Router;

require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/v1/CommandeControllerV1.php';

$router->group('/api/v1', function (Router $router): void {

    $router->get(
        '/commandes',
        [CommandeControllerV1::class, 'lister']
    );

    $router->get(
        '/commandes/@id:[0-9]+',
        [CommandeControllerV1::class, 'lire']
    );

}, [GestionnaireMiddleware::class]);
