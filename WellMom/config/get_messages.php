<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth();
require_post();
include 'db.php';

if (!\WellMom\Security\CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    json_response(['error' => 'Invalid CSRF token.'], 403);
}

$currentUser = current_user_id();
$currentRole = current_user_role();
$receiverId = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT);

if (!$receiverId) {
    json_response(['error' => 'Invalid receiver_id'], 422);
}

if ($receiverId === $currentUser) {
    json_response([]);
}

// Patients cannot open conversations with other patients.
if ($currentRole === 'patient') {
    $roleStmt = $conn->prepare('SELECT role FROM users WHERE id = ?');
    $roleStmt->bind_param('i', $receiverId);
    $roleStmt->execute();
    $receiver = $roleStmt->get_result()->fetch_assoc();
    if ($receiver && (string)$receiver['role'] === 'patient') {
        json_response(['error' => 'Access denied.'], 403);
    }
}

$stmt = $conn->prepare(
    'SELECT sender_id, receiver_id, message, timestamp
     FROM messages
     WHERE (sender_id = ? AND receiver_id = ?)
        OR (sender_id = ? AND receiver_id = ?)
     ORDER BY timestamp ASC'
);
$stmt->bind_param('iiii', $currentUser, $receiverId, $receiverId, $currentUser);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'sender_id' => (int)$row['sender_id'],
        'receiver_id' => (int)$row['receiver_id'],
        'message' => (string)$row['message'],
        'timestamp' => (string)$row['timestamp'],
    ];
}

$updateStmt = $conn->prepare(
    'UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0'
);
$updateStmt->bind_param('ii', $receiverId, $currentUser);
$updateStmt->execute();

json_response($messages);
