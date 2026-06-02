<?php

declare(strict_types=1);

namespace WellMom\Security;

/**
 * Session-based role guard.
 * Include at the top of every protected page (after SessionManager::start()).
 */
class Auth
{
    /**
     * Aborts the request if the user is not authenticated, or if their role
     * is not in the optional $roles allowlist.
     *
     * @param string ...$roles  Zero or more allowed role strings.
     *                          Pass none to require only authentication.
     */
    public static function require(string ...$roles): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: /WellMom/login.php');
            exit();
        }

        if (!empty($roles)) {
            $current = $_SESSION['user_role'] ?? '';
            if (!in_array($current, $roles, true)) {
                http_response_code(403);
                exit('Access denied.');
            }
        }
    }

    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function id(): int
    {
        return (int)($_SESSION['user'] ?? 0);
    }

    public static function role(): string
    {
        return (string)($_SESSION['user_role'] ?? '');
    }

    /**
     * Verifies that the authenticated user is accessing their own resource.
     * Admins and doctors are allowed to access any resource.
     */
    public static function ownsResource(int $resourceOwnerId): bool
    {
        $role = self::role();
        if (in_array($role, ['admin', 'doctors', 'secretary'], true)) {
            return true;
        }
        return self::id() === $resourceOwnerId;
    }
}
