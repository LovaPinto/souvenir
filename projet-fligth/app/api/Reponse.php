<?php

declare(strict_types=1);

namespace App\api;

use flight\Engine;

class Reponse
{
    public static function ok(
        Engine $app,
        mixed $data,
        int $code = 200
    ): void {
        $app->json($data, $code);
    }

    public static function erreur(
        Engine $app,
        string $message,
        int $code
    ): void {
        $app->json([
            'erreur' => $message
        ], $code);
    }
}
