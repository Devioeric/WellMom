<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
include 'db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = json_decode((string)file_get_contents('php://input'), true);
$csrfToken = (string)($input['csrf_token'] ?? '');
if (!\WellMom\Security\CSRF::verify($csrfToken)) {
    json_response(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
}

$closureDate = trim((string)($input['closure_date'] ?? ''));
$reason = trim((string)($input['reason'] ?? ''));

$dateObj = \DateTime::createFromFormat('Y-m-d', $closureDate);
if (!$dateObj || $dateObj->format('Y-m-d') !== $closureDate) {
    json_response(['success' => false, 'message' => 'Date is required.'], 422);
}

$stmt = $conn->prepare(
    'INSERT INTO clinic_closures (closure_date, reason)
     VALUES (?, ?)
     ON DUPLICATE KEY UPDATE reason = VALUES(reason)'
);
$stmt->bind_param('ss', $closureDate, $reason);

if ($stmt->execute()) {
    json_response(['success' => true]);
}

json_response(['success' => false, 'message' => 'Unable to save closure.'], 500);
