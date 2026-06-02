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
$newEmail = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

if (!$userId || !$newEmail) {
    header('Location: ../dashboard/profile.php?updatefail=1');
    exit();
}

require_owner_or_staff($userId);

$check = $conn->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
$check->bind_param('si', $newEmail, $userId);
$check->execute();
$exists = $check->get_result()->fetch_assoc();

if ($exists) {
    header('Location: ../dashboard/profile.php?exist=1');
    exit();
}

$token = bin2hex(random_bytes(32));
$stmt = $conn->prepare('UPDATE users SET pending_email = ?, verification_token = ?, is_verified = 0 WHERE id = ?');
$stmt->bind_param('ssi', $newEmail, $token, $userId);

if (!$stmt->execute()) {
    header('Location: ../dashboard/profile.php?updatefail=1');
    exit();
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$verifyLink = $protocol . $_SERVER['HTTP_HOST'] . '/WellMom/config/verify-new-email.php?token=' . urlencode($token);

try {
    $mail = Mailer::create();
    $mail->addAddress($newEmail);
    $mail->Subject = 'Verify Your New Email Address';
    $mail->Body = "
        <p>Hello,</p>
        <p>Please verify your new email address by clicking the link below:</p>
        <p><a href='" . htmlspecialchars($verifyLink, ENT_QUOTES, 'UTF-8') . "'>Verify New Email</a></p>
        <p>If you did not request this change, please ignore this email.</p>
    ";
    $mail->AltBody = "Verify your new email address: {$verifyLink}";
    $mail->send();

    CSRF::rotate();
    header('Location: ../dashboard/profile.php?emailverification=sent');
    exit();
} catch (Exception $e) {
    error_log('change-email mailer error: ' . $e->getMessage());
    header('Location: ../dashboard/profile.php?emailverification=fail');
    exit();
}
