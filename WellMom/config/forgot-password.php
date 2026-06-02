<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\SessionManager;
use WellMom\Security\CSRF;
use WellMom\Mail\Mailer;
use PHPMailer\PHPMailer\Exception;

SessionManager::start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot-password.php');
    exit();
}

// CSRF check
if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
    header('Location: ../forgot-password.php?error=1');
    exit();
}

$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // Always show "success" to prevent email enumeration
    header('Location: ../forgot-password.php?success=1');
    exit();
}

date_default_timezone_set('Asia/Manila');

$stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Whether or not the email exists, we always respond identically (anti-enumeration)
if ($user) {
    $token  = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', time() + 3600);

    $update = $conn->prepare('UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?');
    $update->bind_param('sss', $token, $expiry, $email);
    $update->execute();
    $update->close();

    $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $resetLink = $protocol . '://' . $_SERVER['HTTP_HOST'] . '/WellMom/reset-password.php?token=' . urlencode($token);

    try {
        $mail = Mailer::create();
        $mail->addAddress($email);
        $mail->Subject = 'Password Reset Request — Santa Matilda Clinic';
        $mail->Body    = "
            <p>Hello,</p>
            <p>Click the link below to reset your password. This link is valid for 1 hour:</p>
            <p><a href='" . htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8') . "'>Reset Password</a></p>
            <p>If you did not request this, you can safely ignore this email.</p>
        ";
        $mail->AltBody = "Reset your password: {$resetLink}";
        $mail->send();
    } catch (Exception $e) {
        error_log('Forgot-password mailer error: ' . $e->getMessage());
        // Intentionally swallow the error — do not leak to the client
    }
}

CSRF::rotate();
// Always redirect to the same success URL regardless of whether the email was found
header('Location: ../forgot-password.php?success=1');
exit();
