<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

class DashboardController
{
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        require __DIR__ . '/../views/dashboard/index.php';
    }
}