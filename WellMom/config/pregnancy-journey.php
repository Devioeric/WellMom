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

$postedUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$targetUserId = current_user_role() === 'patient' ? current_user_id() : $postedUserId;

if (!$targetUserId) {
    http_response_code(422);
    exit('Invalid user.');
}

require_owner_or_staff($targetUserId);

$size = trim((string)($_POST['baby_size'] ?? ''));
$weight = trim((string)($_POST['baby_weight'] ?? ''));
$highlights = trim((string)($_POST['development_highlights'] ?? ''));
$expectations = trim((string)($_POST['expectations'] ?? ''));

$stmt = $conn->prepare(
    'UPDATE pregnancy_journeys
     SET baby_size = ?, baby_weight = ?, development_highlights = ?, expectations = ?
     WHERE user_id = ?'
);
$stmt->bind_param('ssssi', $size, $weight, $highlights, $expectations, $targetUserId);

if ($stmt->execute()) {
    CSRF::rotate();
    header('Location: ../dashboard/pregnancy.php?updated=1');
    exit();
}

http_response_code(500);
exit('Update failed.');
