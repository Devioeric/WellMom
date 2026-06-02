<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth();
include 'db.php';

$currentUserId = current_user_id();
$currentUserRole = current_user_role();

$sql = "
    SELECT 
        u.id, u.first_name, u.middle_name, u.last_name, u.role,
        (
            SELECT COUNT(*)
            FROM messages m
            WHERE m.sender_id = u.id
              AND m.receiver_id = ?
              AND m.is_read = 0
        ) AS unread_count
    FROM users u
    WHERE u.id != ?
";

if ($currentUserRole === 'patient') {
    $sql .= " AND u.role != 'patient'";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $currentUserId, $currentUserId);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $fullName = trim((string)$row['first_name'] . ' ' . (string)$row['middle_name'] . ' ' . (string)$row['last_name']);
    $users[] = [
        'id' => (int)$row['id'],
        'fullName' => htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'),
        'role' => htmlspecialchars((string)$row['role'], ENT_QUOTES, 'UTF-8'),
        'unread_count' => (int)$row['unread_count'],
    ];
}

json_response($users);
