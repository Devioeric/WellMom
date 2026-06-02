<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!\WellMom\Security\CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    json_response(['success' => false, 'message' => 'Invalid CSRF token'], 403);
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    json_response(['success' => false, 'message' => 'No ID provided'], 422);
}

$stmt = $conn->prepare('DELETE FROM announcements WHERE id = ?');
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    \WellMom\Security\CSRF::rotate();
    json_response(['success' => true]);
}

json_response(['success' => false, 'message' => 'Deletion failed'], 500);
