<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \App\Utils\Config $config
 */

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
});