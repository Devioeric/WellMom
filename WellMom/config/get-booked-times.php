<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary', 'patient']);
include 'db.php';

$date = trim((string)($_GET['date'] ?? ''));
$doctor = trim((string)($_GET['doctor'] ?? ''));

$dateObj = \DateTime::createFromFormat('Y-m-d', $date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
    json_response([], 422);
}

if ($doctor !== '') {
    $stmt = $conn->prepare('SELECT time FROM appointments WHERE date = ? AND doctor_name = ?');
    $stmt->bind_param('ss', $date, $doctor);
} else {
    $stmt = $conn->prepare('SELECT time FROM appointments WHERE date = ?');
    $stmt->bind_param('s', $date);
}

$stmt->execute();
$result = $stmt->get_result();

$bookedTimes = [];
while ($row = $result->fetch_assoc()) {
    $bookedTimes[] = (string)$row['time'];
}

json_response($bookedTimes);

