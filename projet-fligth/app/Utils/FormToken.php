<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * One-time form tokens used in addition to CSRF protection.
 *
 * A token is generated when a form is rendered and consumed once when the
 * form is successfully submitted. A double submission therefore fails while
 * a validation error can render a fresh token and preserve the entered data.
 */
class FormToken
{
    private const SESSION_KEY = 'gestionnaire_form_tokens';

    /** @var Session */
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function generate(string $form): string
    {
        $tokens = $this->tokens();
        $token = bin2hex(random_bytes(24));
        $tokens[$form] = $token;
        $this->session->set(self::SESSION_KEY, $tokens);

        return $token;
    }

    /**
     * @param mixed $candidate
     */
    public function isValid(string $form, $candidate): bool
    {
        if (!is_string($candidate) || $candidate === '') {
            return false;
        }

        $tokens = $this->tokens();
        $expected = $tokens[$form] ?? null;

        return is_string($expected) && hash_equals($expected, $candidate);
    }

    /**
     * Validate and remove a token so the same submission cannot be replayed.
     *
     * @param mixed $candidate
     */
    public function consume(string $form, $candidate): bool
    {
        if (!$this->isValid($form, $candidate)) {
            return false;
        }

        $tokens = $this->tokens();
        unset($tokens[$form]);
        $this->session->set(self::SESSION_KEY, $tokens);

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function tokens(): array
    {
        $tokens = $this->session->get(self::SESSION_KEY);
        if (!is_array($tokens)) {
            return [];
        }

        $clean = [];
        foreach ($tokens as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
