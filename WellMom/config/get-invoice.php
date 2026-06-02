<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth();
include 'db.php';

$invoiceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$invoiceId) {
    http_response_code(400);
    exit('No invoice ID provided.');
}

$stmt = $conn->prepare(
    'SELECT i.*, p.first_name, p.middle_name, p.last_name
     FROM invoices i
     JOIN patients p ON i.patient_id = p.user_id
     WHERE i.id = ?'
);
$stmt->bind_param('i', $invoiceId);
$stmt->execute();
$result = $stmt->get_result();

if (!$row = $result->fetch_assoc()) {
    http_response_code(404);
    exit('Invoice not found.');
}

require_owner_or_staff((int)$row['patient_id']);

$fullName = trim(
    htmlspecialchars((string)$row['first_name'], ENT_QUOTES, 'UTF-8') . ' ' .
    htmlspecialchars((string)$row['middle_name'], ENT_QUOTES, 'UTF-8') . ' ' .
    htmlspecialchars((string)$row['last_name'], ENT_QUOTES, 'UTF-8')
);

$invoiceNumber = str_pad((string)$row['invoice_number'], 3, '0', STR_PAD_LEFT);
$amount = number_format((float)$row['amount'], 2);
$date = date('F j, Y', strtotime((string)$row['date_created']));
$status = htmlspecialchars((string)$row['status'], ENT_QUOTES, 'UTF-8');
$description = htmlspecialchars((string)$row['description'], ENT_QUOTES, 'UTF-8');

echo "<p><strong>Invoice #:</strong> INV-{$invoiceNumber}</p>";
echo "<p><strong>Patient Name:</strong> {$fullName}</p>";
echo "<p><strong>Date:</strong> {$date}</p>";
echo "<p><strong>Description:</strong> {$description}</p>";
echo "<p><strong>Amount: </strong>PHP {$amount}</p>";
echo "<p><strong>Status: </strong>{$status}</p>";

