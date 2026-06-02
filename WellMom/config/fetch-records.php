<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\Encryption;

require_auth();
include 'db.php';

$patientId = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patientId) {
    json_response([]);
}

require_owner_or_staff($patientId);

$stmt = $conn->prepare('SELECT * FROM test_results WHERE patient_id = ? ORDER BY test_date DESC');
$stmt->bind_param('i', $patientId);
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
$encryptedFields = ['notes', 'findings', 'result', 'reference_range', 'dosage', 'duration', 'refills'];

while ($row = $result->fetch_assoc()) {
    foreach ($encryptedFields as $field) {
        if (!isset($row[$field]) || $row[$field] === null || $row[$field] === '') {
            continue;
        }

        $value = (string)$row[$field];
        if (!Encryption::isEncrypted($value)) {
            continue;
        }

        try {
            $row[$field] = Encryption::decrypt($value);
        } catch (\Throwable $e) {
            $row[$field] = '';
        }
    }

    // Backward-compatible alias used by existing records view script.
    if (isset($row['reference_range']) && !isset($row['range'])) {
        $row['range'] = $row['reference_range'];
    }

    $rows[] = $row;
}

json_response($rows);
