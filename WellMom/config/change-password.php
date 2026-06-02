<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Mail\Mailer;
use PHPMailer\PHPMailer\Exception;
use WellMom\Security\CSRF;

require_auth();
require_post();
include 'db.php';

if (!CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$userId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$newPassword = (string)($_POST['password'] ?? '');

if (!$userId || $newPassword === '') {
    header('Location: ../dashboard/profile.php?password=invalid_format');
    exit();
}

require_owner_or_staff($userId);

if (
    strlen($newPassword) < 8 ||
    !preg_match('/[A-Z]/', $newPassword) ||
    !preg_match('/\d/', $newPassword) ||
    !preg_match('/[\W_]/', $newPassword)
) {
    header('Location: ../dashboard/profile.php?password=invalid_format');
    exit();
}

$verificationToken = bin2hex(random_bytes(32));
$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

$stmt = $conn->prepare('UPDATE users SET new_password = ?, password_verification_token = ? WHERE id = ?');
$stmt->bind_param('ssi', $hashedPassword, $verificationToken, $userId);
$stmt->execute();

$emailStmt = $conn->prepare('SELECT email FROM users WHERE id = ?');
$emailStmt->bind_param('i', $userId);
$emailStmt->execute();
$user = $emailStmt->get_result()->fetch_assoc();

if (!$user || empty($user['email'])) {
    header('Location: ../dashboard/profile.php?password=email_error');
    exit();
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$verifyLink = $protocol . $_SERVER['HTTP_HOST'] . '/WellMom/config/verify-new-password.php?token=' . urlencode($verificationToken) . '&id=' . $userId;

try {
    $mail = Mailer::create();
    $mail->addAddress((string)$user['email']);
    $mail->Subject = 'Verify Your New Password';
    $mail->Body = "
        <p>You requested a password change.</p>
        <p>Click the link below to verify and update your password:</p>
        <p><a href='" . htmlspecialchars($verifyLink, ENT_QUOTES, 'UTF-8') . "'>Verify Password Change</a></p>
        <p>If you did not request this, please ignore this email.</p>
    ";
    $mail->AltBody = "Verify password change: {$verifyLink}";
    $mail->send();

    CSRF::rotate();
    header('Location: ../dashboard/profile.php?password=verification_sent');
    exit();
} catch (Exception $e) {
    error_log('change-password mailer error: ' . $e->getMessage());
    header('Location: ../dashboard/profile.php?password=email_error');
    exit();
}
