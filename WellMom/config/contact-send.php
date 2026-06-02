<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use PHPMailer\PHPMailer\Exception;
use WellMom\Mail\Mailer;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../contact.php?error=1');
    exit();
}

$fullName = trim((string)($_POST['fullName'] ?? ''));
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$phoneNumber = trim((string)($_POST['phoneNumber'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
$adminEmail = (string)($_ENV['CONTACT_RECEIVER_EMAIL'] ?? '');

if ($fullName === '' || !$email || $message === '' || $adminEmail === '') {
    header('Location: ../contact.php?error=1');
    exit();
}

try {
    $mail = Mailer::create();
    $mail->addReplyTo($email, $fullName);
    $mail->addAddress($adminEmail, 'Admin');
    $mail->Subject = 'Santa Matilda Clinic Contact Form';
    $mail->Body = '
        <strong>Name:</strong> ' . htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') . '<br>
        <strong>Email:</strong> ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '<br>
        <strong>Phone:</strong> ' . htmlspecialchars($phoneNumber, ENT_QUOTES, 'UTF-8') . '<br>
        <strong>Message:</strong><br>' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
    $mail->AltBody = "Name: {$fullName}\nEmail: {$email}\nPhone: {$phoneNumber}\n\n{$message}";
    $mail->send();

    header('Location: ../contact.php?success=1');
    exit();
} catch (Exception $e) {
    error_log('contact-send mailer error: ' . $e->getMessage());
    header('Location: ../contact.php?error=1');
    exit();
}
