<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

class CsrfToken
{
    private const SESSION_KEY = 'auth_csrf';

    /** @var Session */
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function generate(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * @param mixed $candidate
     */
    public function isValid($candidate): bool
    {
        $token = $this->session->get(self::SESSION_KEY);

        return is_string($candidate)
            && is_string($token)
            && $token !== ''
            && hash_equals($token, $candidate);
    }
}
