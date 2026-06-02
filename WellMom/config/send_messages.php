<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth();
require_post();
include 'db.php';

if (!\WellMom\Security\CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    json_response(['error' => 'Invalid CSRF token.'], 403);
}

$senderId = current_user_id();
$senderRole = current_user_role();
$receiverId = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT);
$message = trim((string)($_POST['message'] ?? ''));

if (!$receiverId || $message === '') {
    json_response(['error' => 'Invalid request.'], 422);
}

if ($receiverId === $senderId) {
    json_response(['error' => 'Cannot message yourself.'], 422);
}

if (mb_strlen($message) > 2000) {
    json_response(['error' => 'Message is too long.'], 422);
}

if ($senderRole === 'patient') {
    $roleStmt = $conn->prepare('SELECT role FROM users WHERE id = ?');
    $roleStmt->bind_param('i', $receiverId);
    $roleStmt->execute();
    $receiver = $roleStmt->get_result()->fetch_assoc();
    if ($receiver && (string)$receiver['role'] === 'patient') {
        json_response(['error' => 'Access denied.'], 403);
    }
}

$stmt = $conn->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)');
$stmt->bind_param('iis', $senderId, $receiverId, $message);
$stmt->execute();

json_response(['status' => 'success']);
