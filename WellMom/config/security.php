<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\Auth;
use WellMom\Security\SessionManager;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

/**
 * Start a hardened session and require an authenticated user.
 *
 * @param list<string> $roles
 */
function require_auth(array $roles = []): void
{
    SessionManager::start();
    if ($roles === []) {
        Auth::require();
        return;
    }

    Auth::require(...$roles);
}

function current_user_id(): int
{
    return (int)($_SESSION['user'] ?? 0);
}

function current_user_role(): string
{
    return (string)($_SESSION['user_role'] ?? '');
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
}

function require_owner_or_staff(int $resourceOwnerId): void
{
    $role = current_user_role();
    if (!in_array($role, ['admin', 'doctors', 'secretary'], true) && current_user_id() !== $resourceOwnerId) {
        http_response_code(403);
        exit('Access denied.');
    }
}

/**
 * @param array<string, mixed> $payload
 */
function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload);
    exit();
}
