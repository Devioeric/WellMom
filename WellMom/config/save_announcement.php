<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!\WellMom\Security\CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    json_response(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
}

date_default_timezone_set('Asia/Manila');

$title = trim((string)($_POST['title'] ?? ''));
$content = trim((string)($_POST['content'] ?? ''));
$priority = trim((string)($_POST['priority'] ?? 'normal'));
$expiryDate = trim((string)($_POST['expiry_date'] ?? ''));
$actionType = trim((string)($_POST['action_type'] ?? 'draft'));
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($title === '' || $content === '') {
    json_response(['success' => false, 'message' => 'Title and content are required.'], 422);
}

$isPublished = $actionType === 'publish' ? 1 : 0;
$publishedAt = $isPublished ? date('Y-m-d H:i:s') : null;
$expiryDateValue = $expiryDate !== '' ? $expiryDate : null;

if ($id) {
    $stmt = $conn->prepare(
        'UPDATE announcements
         SET title = ?, content = ?, priority = ?, expiry_date = ?, is_published = ?, published_at = ?
         WHERE id = ?'
    );
    $stmt->bind_param('ssssisi', $title, $content, $priority, $expiryDateValue, $isPublished, $publishedAt, $id);
} else {
    $stmt = $conn->prepare(
        'INSERT INTO announcements (title, content, priority, expiry_date, is_published, published_at)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssssis', $title, $content, $priority, $expiryDateValue, $isPublished, $publishedAt);
}

if ($stmt->execute()) {
    \WellMom\Security\CSRF::rotate();
    json_response(['success' => true]);
}

json_response(['success' => false, 'message' => 'Unable to save announcement.'], 500);
