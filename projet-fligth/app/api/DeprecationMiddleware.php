<?php

declare(strict_types=1);

namespace App\api;

use flight\Engine;

class DeprecationMiddleware
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(): void
    {
        $response = $this->app->response();

        $response->header(
            'Deprecation',
            'true'
        );

        $response->header(
            'Sunset',
            'Wed, 30 Jun 2027 23:59:59 GMT'
        );

        $response->header(
            'Link',
            '</api/v2/commandes>; rel="successor-version"'
        );
    }
}
