<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary', 'patient']);
include 'db.php';

$stmt = $conn->prepare('SELECT closure_date, reason FROM clinic_closures');
$stmt->execute();
$result = $stmt->get_result();

$events = [];
while ($row = $result->fetch_assoc()) {
    $events[] = [
        'title' => (string)($row['reason'] ?: 'Clinic Closed'),
        'start' => (string)$row['closure_date'],
        'allDay' => true,
        'display' => 'background',
        'color' => '#ff4d4d',
    ];
}

json_response($events);

