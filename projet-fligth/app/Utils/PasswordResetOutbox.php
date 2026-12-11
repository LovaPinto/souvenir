<?php

declare(strict_types=1);

namespace App\Utils;

use LogicException;
use RuntimeException;

class PasswordResetOutbox
{
    private Config $config;

    private string $path;

    public function __construct(Config $config, ?string $path = null)
    {
        $this->config = $config;
        $this->path = $path ?? dirname(__DIR__)
            . DIRECTORY_SEPARATOR . 'log'
            . DIRECTORY_SEPARATOR . 'password-reset-outbox.json';
    }

    public function deliver(string $email, string $url, string $expiresAt): void
    {
        $this->assertAvailable();

        $directory = dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the password-reset outbox directory.');
        }

        $message = json_encode([
            'to' => $email,
            'subject' => 'Réinitialisation du mot de passe',
            'reset_url' => $url,
            'expires_at' => $expiresAt,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (file_put_contents($this->path, $message . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the password-reset outbox.');
        }
    }

    public function assertAvailable(): void
    {
        if (strtolower($this->config->env()) !== 'development') {
            throw new LogicException(
                'Simulated password-reset delivery is only available in development.'
            );
        }
    }
}
