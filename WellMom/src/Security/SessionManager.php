<?php

declare(strict_types=1);

namespace WellMom\Security;

/**
 * Configures and manages the PHP session with security-hardened cookie settings.
 * Must be the first call in every entry point before any output is sent.
 */
class SessionManager
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        if (!isset($_ENV['APP_ENV']) && class_exists(\Dotenv\Dotenv::class)) {
            $projectRoot = dirname(__DIR__, 2);
            if (is_file($projectRoot . '/.env')) {
                \Dotenv\Dotenv::createImmutable($projectRoot)->safeLoad();
            }
        }

        // Enforce HTTPS in production before any session cookie is issued.
        $isProduction = isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'production';
        $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        if ($isProduction && !$isHttps && isset($_SERVER['HTTP_HOST'])) {
            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: https://' . $_SERVER['HTTP_HOST'] . $uri, true, 301);
            exit();
        }

        // Prevent JS from reading the session cookie (XSS mitigation)
        ini_set('session.cookie_httponly', '1');

        // Only send the cookie over HTTPS in production
        $isSecure = $isHttps || $isProduction;
        ini_set('session.cookie_secure', $isSecure ? '1' : '0');

        // Prevents the cookie from being sent in cross-site requests (CSRF mitigation)
        ini_set('session.cookie_samesite', 'Strict');

        // Reject session IDs not created by the server
        ini_set('session.use_strict_mode', '1');

        // Disallow session IDs passed in the URL
        ini_set('session.use_only_cookies', '1');

        // Session lifetime: 60 minutes of inactivity
        ini_set('session.gc_maxlifetime', '3600');

        session_start();
    }

    /**
     * Regenerates the session ID to prevent session fixation attacks.
     * Call this immediately after a privilege change (login, role switch).
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => 'Strict',
                ]
            );
        }

        session_destroy();
    }
}
