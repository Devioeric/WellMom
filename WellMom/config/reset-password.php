<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\CSRF;
use WellMom\Security\SessionManager;

SessionManager::start();
include 'db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../forgot-password.php');
    exit();
}

if (!CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    header('Location: ../forgot-password.php?error=1');
    exit();
}

$token = trim((string)($_POST['token'] ?? ''));
$newPassword = (string)($_POST['password'] ?? '');

if ($token === '' || $newPassword === '') {
    http_response_code(422);
    exit('Invalid request.');
}

if (
    strlen($newPassword) < 8 ||
    !preg_match('/[A-Z]/', $newPassword) ||
    !preg_match('/\d/', $newPassword) ||
    !preg_match('/[\W_]/', $newPassword)
) {
    header('Location: ../reset-password.php?token=' . urlencode($token) . '&error=weak');
    exit();
}

$stmt = $conn->prepare('SELECT id FROM users WHERE reset_token = ? AND token_expiry > NOW() LIMIT 1');
$stmt->bind_param('s', $token);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    http_response_code(400);
    exit('Invalid or expired token.');
}

$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
$update = $conn->prepare('UPDATE users SET password = ?, reset_token = NULL, token_expiry = NULL WHERE id = ?');
$update->bind_param('si', $hashedPassword, $user['id']);
$update->execute();

CSRF::rotate();
header('Location: ../login.php?reset=1');
exit();

