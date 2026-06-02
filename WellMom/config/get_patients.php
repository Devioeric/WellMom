<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
include 'db.php';

$stmt = $conn->prepare(
    "SELECT id, CONCAT_WS(' ', first_name, middle_name, last_name) AS full_name
     FROM users
     WHERE role = 'patient'
     ORDER BY first_name ASC, last_name ASC"
);
$stmt->execute();
$result = $stmt->get_result();

$patients = [];
while ($row = $result->fetch_assoc()) {
    $patients[] = [
        'id' => (int)$row['id'],
        'fullName' => htmlspecialchars((string)$row['full_name'], ENT_QUOTES, 'UTF-8'),
    ];
}

json_response($patients);

