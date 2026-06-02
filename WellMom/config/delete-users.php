<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin']);
require_post();
include 'db.php';

$userId = filter_input(INPUT_POST, 'delete_user_id', FILTER_VALIDATE_INT);
if (!$userId) {
    http_response_code(422);
    exit('Invalid user id.');
}

$conn->begin_transaction();
try {
    $queries = [
        'DELETE FROM users WHERE id = ?',
        'DELETE FROM doctors WHERE user_id = ?',
        'DELETE FROM secretary WHERE user_id = ?',
        'DELETE FROM patients WHERE user_id = ?',
    ];

    foreach ($queries as $query) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
    }

    $conn->commit();
    header('Location: ../dashboard/user-management.php?deleted=1');
    exit();
} catch (\Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    exit('Unable to delete user.');
}

