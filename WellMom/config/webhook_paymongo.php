<?php

declare(strict_types=1);

include 'db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit();
}

$payload = (string)file_get_contents('php://input');
if ($payload === '') {
    http_response_code(200);
    exit();
}

$event = json_decode($payload, true);
if (!is_array($event)) {
    http_response_code(400);
    exit();
}

$status = (string)($event['data']['attributes']['status'] ?? '');
$appointmentId = (int)($event['data']['attributes']['metadata']['appointment_id'] ?? 0);

if ($status === 'paid' && $appointmentId > 0) {
    $stmt = $conn->prepare("UPDATE invoices SET status = 'Paid' WHERE appointment_id = ?");
    $stmt->bind_param('i', $appointmentId);
    $stmt->execute();

    $apptStmt = $conn->prepare("UPDATE appointments SET payment_status = 'Paid' WHERE id = ?");
    $apptStmt->bind_param('i', $appointmentId);
    $apptStmt->execute();
}

http_response_code(200);
exit();

