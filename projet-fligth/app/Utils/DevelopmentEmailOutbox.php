<?php

declare(strict_types=1);

namespace App\Utils;

use LogicException;
use RuntimeException;

class DevelopmentEmailOutbox
{
    private Config $config;

    private string $directory;

    public function __construct(Config $config, ?string $directory = null)
    {
        $this->config = $config;
        $this->directory = $directory ?? dirname(__DIR__)
            . DIRECTORY_SEPARATOR . 'log';
    }

    public function deliverPasswordReset(
        string $email,
        string $url,
        string $expiresAt
    ): void {
        $this->write(
            'password-reset-outbox.json',
            'reset_url',
            $email,
            'Réinitialisation du mot de passe',
            $url,
            $expiresAt
        );
    }

    public function deliverEmailVerification(
        string $email,
        string $url,
        string $expiresAt
    ): void {
        $this->write(
            'email-verification-outbox.json',
            'verification_url',
            $email,
            'Vérification de l’adresse e-mail',
            $url,
            $expiresAt
        );
    }

    public function assertAvailable(): void
    {
        if (strtolower($this->config->env()) !== 'development') {
            throw new LogicException(
                'Simulated email delivery is only available in development.'
            );
        }
    }

    private function write(
        string $fileName,
        string $urlKey,
        string $email,
        string $subject,
        string $url,
        string $expiresAt
    ): void {
        $this->assertAvailable();

        if (!is_dir($this->directory)
            && !mkdir($this->directory, 0775, true)
            && !is_dir($this->directory)
        ) {
            throw new RuntimeException('Unable to create the development email outbox directory.');
        }

        $message = json_encode([
            'to' => $email,
            'subject' => $subject,
            $urlKey => $url,
            'expires_at' => $expiresAt,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $path = $this->directory . DIRECTORY_SEPARATOR . $fileName;
        if (file_put_contents($path, $message . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the development email outbox.');
        }
    }
}
