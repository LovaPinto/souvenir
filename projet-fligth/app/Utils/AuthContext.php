<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * Contexte d'authentification partagé, utilisable depuis les vues PHP.
 *
 * La session (objet, non stockée dans $_SESSION) est enregistrée une fois
 * dans `services.php` afin que les layouts puissent connaître l'utilisateur
 * courant et son rôle sans dépendre du contrôleur.
 */
final class AuthContext
{
    /** @var Session|null */
    private static $session = null;

    public static function setSession(Session $session): void
    {
        self::$session = $session;
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$session === null) {
            return null;
        }

        $utilisateur = self::$session->get('utilisateur');

        return is_array($utilisateur) ? $utilisateur : null;
    }

    public static function isAuthenticated(): bool
    {
        $utilisateur = self::user();

        return $utilisateur !== null && isset($utilisateur['id']);
    }

    public static function csrfToken(): string
    {
        if (self::$session === null) {
            throw new \LogicException('AuthContext session has not been initialized.');
        }

        return (new CsrfToken(self::$session))->generate();
    }

    public static function role(): string
    {
        $utilisateur = self::user();

        return strtoupper((string) ($utilisateur['role'] ?? ''));
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'ADMIN';
    }
}
