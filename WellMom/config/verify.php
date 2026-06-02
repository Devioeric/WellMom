<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\SessionManager;

SessionManager::start();
include 'db.php'; // Adjust the path as needed

function jsAlertAndRedirect($message, $redirectUrl) {
    echo "<script>
        alert(" . json_encode($message) . ");
        window.location.href = '$redirectUrl';
    </script>";
    exit();
}

// Check for token
if (!isset($_GET['token']) || empty($_GET['token'])) {
    jsAlertAndRedirect("No verification token provided.", "/index.php");
}

$token = $_GET['token'];

// Check if the token exists and get user info
$stmt = $conn->prepare("SELECT id, is_verified FROM users WHERE verification_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    jsAlertAndRedirect("Invalid or expired verification link.", "/index.php");
}

$user = $result->fetch_assoc();

if ((int)$user['is_verified'] === 1) {
    jsAlertAndRedirect("Your account is already verified.", "./login.php");
}

$user_id = (int)$user['id'];

// Mark user as verified and activate the account
$update = $conn->prepare("UPDATE users SET is_verified = 1, status = 'active', verification_token = NULL WHERE id = ?");
$update->bind_param("i", $user_id);
$update->execute();

// Handle role-specific data insertion
if (isset($_SESSION['pending_patient']) && $_SESSION['pending_patient']['user_id'] == $user_id) {
    $data = $_SESSION['pending_patient'];
    $role = $data['role'] ?? 'patient';

    if ($role === 'patient') {
        $stmt2 = $conn->prepare("
            INSERT INTO patients 
                (user_id, first_name, middle_name, last_name, email, phone, date_of_birth, street, barangay, city, zip_code, emergency_contact_name, emergency_contact_phone)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt2->bind_param(
            "issssssssssss",
            $data['user_id'], $data['first_name'], $data['middle_name'], $data['last_name'], $data['email'],
            $data['phone'], $data['date_of_birth'], $data['street'], $data['barangay'], $data['city'],
            $data['zip_code'], $data['emergency_contact_name'], $data['emergency_contact_phone']
        );
    } elseif ($role === 'doctor') {
        $stmt2 = $conn->prepare("
            INSERT INTO doctors 
                (user_id, first_name, middle_name, last_name, email, phone, specialization)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt2->bind_param(
            "issssss",
            $data['user_id'], $data['first_name'], $data['middle_name'], $data['last_name'],
            $data['email'], $data['phone'], $data['specialization']
        );
    } elseif ($role === 'secretary') {
        $stmt2 = $conn->prepare("
            INSERT INTO secretary 
                (user_id, first_name, middle_name, last_name, email, phone)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt2->bind_param(
            "isssss",
            $data['user_id'], $data['first_name'], $data['middle_name'], $data['last_name'],
            $data['email'], $data['phone']
        );
    } else {
        jsAlertAndRedirect("Unrecognized role type. Please contact support.", "/index.php");
    }

    if ($stmt2->execute()) {
        unset($_SESSION['pending_patient']);
        jsAlertAndRedirect("Your email has been verified and your account is now active.", "/index.php");
    } else {
        error_log('verify.php profile insert error: ' . $stmt2->error);
        jsAlertAndRedirect("Verification succeeded, but we could not save your additional information. Please contact support.", "/index.php");
    }

} else {
    jsAlertAndRedirect("Email verified successfully. You may now log in.", "/index.php");
}
?>
