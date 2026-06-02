<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\CSRF;

require_auth(['admin', 'doctors', 'secretary', 'patient']);
require_post();
include 'db.php';

if (!CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$startDate = trim((string)($_POST['start_date'] ?? ''));
$postedUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$targetUserId = current_user_role() === 'patient' ? current_user_id() : $postedUserId;

if (!$targetUserId || $startDate === '') {
    http_response_code(422);
    exit('Invalid request.');
}

require_owner_or_staff($targetUserId);

$dateObj = \DateTime::createFromFormat('Y-m-d', $startDate);
if (!$dateObj || $dateObj->format('Y-m-d') !== $startDate) {
    http_response_code(422);
    exit('Invalid date.');
}

$stmt = $conn->prepare('INSERT INTO pregnancy_journeys (user_id, start_date) VALUES (?, ?)');
$stmt->bind_param('is', $targetUserId, $startDate);

if ($stmt->execute()) {
    CSRF::rotate();
    header('Location: ../dashboard/pregnancy.php?success=1');
    exit();
}

http_response_code(500);
exit('Unable to save pregnancy journey.');
