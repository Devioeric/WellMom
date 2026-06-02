<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use PHPMailer\PHPMailer\Exception;
use WellMom\Mail\Mailer;
use WellMom\Security\CSRF;

require_auth(['admin']);
require_post();
include 'db.php';

if (!CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

if (!isset($_POST['register_user'])) {
    header('Location: ../dashboard/user-management.php?error=1');
    exit();
}

$role = trim((string)($_POST['role'] ?? ''));
$firstName = trim((string)($_POST['first_name'] ?? ''));
$middleName = trim((string)($_POST['middle_name'] ?? ''));
$lastName = trim((string)($_POST['last_name'] ?? ''));
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$phone = trim((string)($_POST['phone'] ?? ''));
$dob = trim((string)($_POST['date_of_birth'] ?? ''));
$street = trim((string)($_POST['street'] ?? ''));
$barangay = trim((string)($_POST['barangay'] ?? ''));
$city = trim((string)($_POST['city'] ?? ''));
$zip = trim((string)($_POST['zip_code'] ?? ''));
$emergencyName = trim((string)($_POST['emergency_contact_name'] ?? ''));
$emergencyPhone = trim((string)($_POST['emergency_contact_phone'] ?? ''));
$passwordRaw = (string)($_POST['password'] ?? '');

$allowedRoles = ['doctors', 'patient', 'secretary'];
if (
    !in_array($role, $allowedRoles, true) ||
    $firstName === '' ||
    $lastName === '' ||
    !$email
) {
    header('Location: ../dashboard/user-management.php?error=1');
    exit();
}

if (
    strlen($passwordRaw) < 8 ||
    !preg_match('/[A-Z]/', $passwordRaw) ||
    !preg_match('/\d/', $passwordRaw) ||
    !preg_match('/[\W_]/', $passwordRaw)
) {
    header('Location: ../dashboard/user-management.php?error=1');
    exit();
}

$checkStmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$checkStmt->bind_param('s', $email);
$checkStmt->execute();
if ($checkStmt->get_result()->fetch_assoc()) {
    header('Location: ../dashboard/profile.php?exist=1');
    exit();
}

$password = password_hash($passwordRaw, PASSWORD_BCRYPT);
$verificationToken = bin2hex(random_bytes(32));
$isVerified = 0;

$conn->begin_transaction();
try {
    $userStmt = $conn->prepare(
        'INSERT INTO users (first_name, middle_name, last_name, email, role, password, verification_token, is_verified)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $userStmt->bind_param('sssssssi', $firstName, $middleName, $lastName, $email, $role, $password, $verificationToken, $isVerified);
    $userStmt->execute();
    $userId = $userStmt->insert_id;

    $table = $role === 'doctors' ? 'doctors' : ($role === 'patient' ? 'patients' : 'secretary');
    $profileStmt = $conn->prepare(
        "INSERT INTO {$table}
            (user_id, first_name, middle_name, last_name, email, phone, date_of_birth, street, barangay, city, zip_code, emergency_contact_name, emergency_contact_phone, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
    );
    $profileStmt->bind_param(
        'issssssssssss',
        $userId,
        $firstName,
        $middleName,
        $lastName,
        $email,
        $phone,
        $dob,
        $street,
        $barangay,
        $city,
        $zip,
        $emergencyName,
        $emergencyPhone
    );
    $profileStmt->execute();

    $conn->commit();
} catch (\Throwable $e) {
    $conn->rollback();
    header('Location: ../dashboard/user-management.php?error=1');
    exit();
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$verifyLink = $protocol . $_SERVER['HTTP_HOST'] . '/WellMom/config/verify.php?token=' . urlencode($verificationToken);

try {
    $mail = Mailer::create();
    $mail->addAddress((string)$email, $firstName);
    $mail->Subject = 'Verify Your Email';
    $mail->Body = "
        <p>Hello " . htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') . ",</p>
        <p>Click the link below to verify your email address and activate your account:</p>
        <p><a href='" . htmlspecialchars($verifyLink, ENT_QUOTES, 'UTF-8') . "'>Verify Email</a></p>
        <p>Thank you.</p>
    ";
    $mail->AltBody = "Verify your account: {$verifyLink}";
    $mail->send();
} catch (Exception $e) {
    error_log('add-new-user mailer error: ' . $e->getMessage());
}

header('Location: ../dashboard/user-management.php?success=1');
CSRF::rotate();
exit();
