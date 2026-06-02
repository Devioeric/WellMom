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
    header('Location: ../register.php');
    exit();
}

// CSRF check
if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
    header('Location: ../register.php?error=1');
    exit();
}

// Sanitize and validate inputs
$email      = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
$first_name = htmlspecialchars(trim($_POST['first_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$middle_name= htmlspecialchars(trim($_POST['middle_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$last_name  = htmlspecialchars(trim($_POST['last_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$phone      = htmlspecialchars(trim($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
$date_of_birth = $_POST['date_of_birth'] ?? '';
$street     = htmlspecialchars(trim($_POST['street'] ?? ''), ENT_QUOTES, 'UTF-8');
$barangay   = htmlspecialchars(trim($_POST['barangay'] ?? ''), ENT_QUOTES, 'UTF-8');
$city       = htmlspecialchars(trim($_POST['city'] ?? ''), ENT_QUOTES, 'UTF-8');
$zip_code   = htmlspecialchars(trim($_POST['zip_code'] ?? ''), ENT_QUOTES, 'UTF-8');
$emergency_contact_name  = htmlspecialchars(trim($_POST['emergency_contact_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$emergency_contact_phone = htmlspecialchars(trim($_POST['emergency_contact_phone'] ?? ''), ENT_QUOTES, 'UTF-8');

$rawPassword = $_POST['password'] ?? '';

// Server-side validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $first_name === '' || $last_name === '' || $rawPassword === '') {
    header('Location: ../register.php?error=1');
    exit();
}

// Enforce password policy: min 8 chars, uppercase, number, symbol
if (
    strlen($rawPassword) < 8 ||
    !preg_match('/[A-Z]/', $rawPassword) ||
    !preg_match('/[0-9]/', $rawPassword) ||
    !preg_match('/[^A-Za-z0-9]/', $rawPassword)
) {
    header('Location: ../register.php?error=1');
    exit();
}

$password = password_hash($rawPassword, PASSWORD_BCRYPT);

// Check for duplicate email
$check = $conn->prepare('SELECT id FROM users WHERE email = ?');
$check->bind_param('s', $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    header('Location: ../register.php?exist=1');
    exit();
}
$check->close();

// Generate secure email verification token
$token       = bin2hex(random_bytes(32));
$is_verified = 0;

$stmt = $conn->prepare(
    'INSERT INTO users (email, password, first_name, middle_name, last_name, is_verified, verification_token)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param('sssssis', $email, $password, $first_name, $middle_name, $last_name, $is_verified, $token);

if (!$stmt->execute()) {
    error_log('Registration INSERT failed: ' . $stmt->error);
    header('Location: ../register.php?error=1');
    exit();
}

$user_id = $conn->insert_id;
$stmt->close();

// Store pending patient profile in session (completed on email verification)
$_SESSION['pending_patient'] = [
    'user_id'                 => $user_id,
    'role'                    => 'patient',
    'first_name'              => $first_name,
    'middle_name'             => $middle_name,
    'last_name'               => $last_name,
    'email'                   => $email,
    'phone'                   => $phone,
    'date_of_birth'           => $date_of_birth,
    'street'                  => $street,
    'barangay'                => $barangay,
    'city'                    => $city,
    'zip_code'                => $zip_code,
    'emergency_contact_name'  => $emergency_contact_name,
    'emergency_contact_phone' => $emergency_contact_phone,
];

// Build verification link
$protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base_url  = $protocol . '://' . $_SERVER['HTTP_HOST'];
$verifyLink = $base_url . '/WellMom/config/verify.php?token=' . urlencode($token);

// Send verification email using PHPMailer loaded from Composer
try {
    $mail = Mailer::create();
    $mail->addAddress($email, $first_name . ' ' . $last_name);
    $mail->Subject = 'Email Verification — Santa Matilda Clinic';
    $mail->Body    = "
        <p>Hi " . htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') . ",</p>
        <p>Thank you for registering. Please verify your email by clicking the link below:</p>
        <p><a href='" . htmlspecialchars($verifyLink, ENT_QUOTES, 'UTF-8') . "'>Verify Email</a></p>
        <p>Santa Matilda Clinic</p>
    ";
    $mail->AltBody = "Hi {$first_name}, please verify your email: {$verifyLink}";
    $mail->send();

    CSRF::rotate();
    header('Location: ../register.php?sent=1');
    exit();
} catch (Exception $e) {
    error_log('Mailer Error: ' . $e->getMessage());
    header('Location: ../register.php?email_error=1');
    exit();
}
