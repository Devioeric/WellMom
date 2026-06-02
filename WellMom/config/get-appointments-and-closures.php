<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary', 'patient']);
include 'db.php';

$appointmentsStmt = $conn->prepare('SELECT date, time FROM appointments');
$appointmentsStmt->execute();
$appointmentsResult = $appointmentsStmt->get_result();

$closuresStmt = $conn->prepare('SELECT closure_date FROM clinic_closures');
$closuresStmt->execute();
$closuresResult = $closuresStmt->get_result();

$appointments = [];
while ($row = $appointmentsResult->fetch_assoc()) {
    $date = (string)$row['date'];
    $time = substr((string)$row['time'], 0, 5);
    if (!isset($appointments[$date])) {
        $appointments[$date] = [];
    }
    $appointments[$date][] = $time;
}

$closures = [];
while ($row = $closuresResult->fetch_assoc()) {
    $closures[] = (string)$row['closure_date'];
}

json_response([
    'appointments' => $appointments,
    'closures' => $closures,
]);

