<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth();
include 'db.php';

$patientId = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
if (!$patientId) {
    json_response(['error' => 'Missing user_id'], 400);
}

require_owner_or_staff($patientId);

$stmt = $conn->prepare('SELECT first_name, middle_name, last_name, date_of_birth, email, phone FROM patients WHERE user_id = ?');
$stmt->bind_param('i', $patientId);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();

if (!$patient) {
    json_response(['error' => 'Patient not found'], 404);
}

$dob = new DateTime((string)$patient['date_of_birth']);
$now = new DateTime();
$age = $dob->diff($now)->y;

$stmtLast = $conn->prepare('SELECT MAX(date) AS last_visit FROM appointments WHERE patient_id = ? AND date <= CURDATE()');
$stmtLast->bind_param('i', $patientId);
$stmtLast->execute();
$resultLast = $stmtLast->get_result();
$lastVisit = $resultLast->fetch_assoc()['last_visit'] ?? 'N/A';

json_response([
    'first_name' => $patient['first_name'],
    'middle_name' => $patient['middle_name'],
    'last_name' => $patient['last_name'],
    'age' => $age,
    'email' => $patient['email'],
    'phone' => $patient['phone'],
    'last_visit' => $lastVisit,
]);
