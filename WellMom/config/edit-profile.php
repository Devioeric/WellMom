<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth();
require_post();
include 'db.php';

if (!\WellMom\Security\CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
if (!$userId) {
    http_response_code(422);
    exit('Invalid user ID.');
}

require_owner_or_staff($userId);

$firstName = trim((string)($_POST['first_name'] ?? ''));
$middleName = trim((string)($_POST['middle_name'] ?? ''));
$lastName = trim((string)($_POST['last_name'] ?? ''));
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$phone = trim((string)($_POST['phone'] ?? ''));
$dateOfBirth = trim((string)($_POST['date_of_birth'] ?? ''));
$city = trim((string)($_POST['city'] ?? ''));
$barangay = trim((string)($_POST['barangay'] ?? ''));
$street = trim((string)($_POST['street'] ?? ''));
$zipCode = trim((string)($_POST['zip_code'] ?? ''));
$emergencyName = trim((string)($_POST['emergency_contact_name'] ?? ''));
$emergencyPhone = trim((string)($_POST['emergency_contact_phone'] ?? ''));

if ($firstName === '' || $lastName === '' || !$email) {
    http_response_code(422);
    exit('Invalid profile details.');
}

$roleStmt = $conn->prepare('SELECT role FROM users WHERE id = ?');
$roleStmt->bind_param('i', $userId);
$roleStmt->execute();
$roleRow = $roleStmt->get_result()->fetch_assoc();
$role = (string)($roleRow['role'] ?? '');

$tableMap = [
    'patient' => 'patients',
    'doctors' => 'doctors',
    'secretary' => 'secretary',
];

$conn->begin_transaction();
try {
    $userStmt = $conn->prepare('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, email = ? WHERE id = ?');
    $userStmt->bind_param('ssssi', $firstName, $middleName, $lastName, $email, $userId);
    $userStmt->execute();

    if (isset($tableMap[$role])) {
        $table = $tableMap[$role];
        $profileStmt = $conn->prepare(
            "UPDATE {$table}
             SET first_name = ?, middle_name = ?, last_name = ?, email = ?, phone = ?, date_of_birth = ?, city = ?, barangay = ?, street = ?, zip_code = ?, emergency_contact_name = ?, emergency_contact_phone = ?
             WHERE user_id = ?"
        );
        $profileStmt->bind_param(
            'ssssssssssssi',
            $firstName,
            $middleName,
            $lastName,
            $email,
            $phone,
            $dateOfBirth,
            $city,
            $barangay,
            $street,
            $zipCode,
            $emergencyName,
            $emergencyPhone,
            $userId
        );
        $profileStmt->execute();
    }

    $conn->commit();
    \WellMom\Security\CSRF::rotate();
    header('Location: ../dashboard/profile.php?updated=1');
    exit();
} catch (\Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    exit('Error updating profile.');
}
