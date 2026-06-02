<?php

declare(strict_types=1);

namespace WellMom\Security;

/**
 * Synchronizer-token CSRF protection.
 * A per-session token is stored in $_SESSION and must be echoed into every
 * state-changing HTML form; the corresponding handler verifies it before
 * processing any POST data.
 */
class CSRF
{
    private const TOKEN_KEY = 'csrf_token';

    /**
     * Returns the current session CSRF token, creating one if it does not exist.
     * Session must be started before calling this.
     */
    public static function generate(): string
    {
        if (empty($_SESSION[self::TOKEN_KEY])) {
            $_SESSION[self::TOKEN_KEY] = bin2hex(random_bytes(32));
        }
        /** @var string */
        return $_SESSION[self::TOKEN_KEY];
    }

    /**
     * Constant-time comparison of the submitted token against the session token.
     * Returns false (and rotates the token) if the check fails.
     */
    public static function verify(string $submitted): bool
    {
        $stored = $_SESSION[self::TOKEN_KEY] ?? '';

        if (!is_string($stored) || $stored === '' || !hash_equals($stored, $submitted)) {
            unset($_SESSION[self::TOKEN_KEY]);
            return false;
        }

        return true;
    }

    /**
     * Convenience method: renders a hidden <input> containing the CSRF token.
     * Safe to echo directly into an HTML form.
     */
    public static function field(): string
    {
        $token = htmlspecialchars(self::generate(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    /**
     * Rotates the token. Call after a successful form submission so that
     * replaying the same POST (e.g., back-button) is rejected.
     */
    public static function rotate(): void
    {
        unset($_SESSION[self::TOKEN_KEY]);
    }
}
