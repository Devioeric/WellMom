<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\SessionManager;
use WellMom\Security\CSRF;
use WellMom\Security\RateLimiter;

SessionManager::start();
include 'db.php';

// Reject non-POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit();
}

// CSRF verification — must happen before any other POST processing
if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
    header('Location: ../login.php?error=1');
    exit();
}

// Validate presence of required fields
$email    = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

if ($email === '' || $password === '') {
    header('Location: ../login.php?error=1');
    exit();
}

// Brute-force protection: check if the account is locked
$rateLimiter = new RateLimiter($conn);
if ($rateLimiter->isLocked($email)) {
    header('Location: ../login.php?error=locked');
    exit();
}

// Fetch user — deliberately do not reveal whether email or password is wrong
$stmt = $conn->prepare('SELECT id, password, role, first_name, last_name, is_verified FROM users WHERE email = ?');
if (!$stmt) {
    header('Location: ../login.php?error=1');
    exit();
}

$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Use a dummy hash to keep timing consistent even when user is not found
$dummyHash = '$2y$10$invalidhashpaddingtoensureconstanttimexxxxxxxxxxxxxxxx';
$hashToVerify = $user ? (string)$user['password'] : $dummyHash;

if (!$user || !password_verify($password, $hashToVerify)) {
    if ($user) {
        $rateLimiter->increment($email);
    }
    // Generic message — never tell the client whether email or password was wrong
    header('Location: ../login.php?error=1');
    exit();
}

// Verified check
if ((int)$user['is_verified'] !== 1) {
    header('Location: ../login.php?error=verify');
    exit();
}

// --- Successful login ---

$rateLimiter->reset($email);

// Regenerate session ID to prevent session fixation
SessionManager::regenerate();

// Rotate CSRF token after privilege change
CSRF::rotate();

$_SESSION['user']      = (int)$user['id'];
$_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
$_SESSION['user_role'] = $user['role'];

$cookieOptions = [
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Strict',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
];

if ($remember) {
    setcookie('remember_email', $email, array_merge($cookieOptions, ['expires' => time() + 86400 * 30]));
} else {
    setcookie('remember_email', '', array_merge($cookieOptions, ['expires' => time() - 3600]));
}

header('Location: ../dashboard/');
exit();
