<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary', 'patient']);
include 'db.php';

$stmt = $conn->prepare('SELECT closure_date FROM clinic_closures');
$stmt->execute();
$result = $stmt->get_result();

$dates = [];
while ($row = $result->fetch_assoc()) {
    $dates[] = (string)$row['closure_date'];
}

json_response($dates);

