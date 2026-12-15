<?php

use App\Controller\CommandeControllerV1;

$router->group('/api/v1', function (\flight\net\Router $router): void {
    $router->get('/commandes', [CommandeControllerV1::class, 'lister']);
    $router->get('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
});
