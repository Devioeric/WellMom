<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\CSRF;

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$patientId = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
$description = trim((string)($_POST['description'] ?? ''));
$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
$status = trim((string)($_POST['status'] ?? 'Pending'));

if (!$patientId || $description === '' || !$amount || $amount <= 0) {
    http_response_code(422);
    exit('Invalid invoice details.');
}

$dateCreated = date('Y-m-d H:i:s');

$nextNumberStmt = $conn->prepare('SELECT COALESCE(MAX(invoice_number), 0) + 1 AS next_invoice FROM invoices');
$nextNumberStmt->execute();
$nextInvoiceNumber = (int)($nextNumberStmt->get_result()->fetch_assoc()['next_invoice'] ?? 1);

$stmt = $conn->prepare(
    'INSERT INTO invoices (invoice_number, patient_id, description, amount, status, date_created)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param('iisdss', $nextInvoiceNumber, $patientId, $description, $amount, $status, $dateCreated);

if ($stmt->execute()) {
    CSRF::rotate();
    header('Location: ../dashboard/payments.php?success=1');
    exit();
}

http_response_code(500);
exit('Error adding invoice.');
