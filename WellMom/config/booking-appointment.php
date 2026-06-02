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

$serviceId = filter_input(INPUT_POST, 'services', FILTER_VALIDATE_INT);
$doctorName = trim((string)($_POST['doctor_name'] ?? ''));
$date = trim((string)($_POST['date'] ?? ''));
$time = trim((string)($_POST['time'] ?? ''));
$notes = trim((string)($_POST['notes'] ?? ''));
$postedPatientId = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);

$currentRole = current_user_role();
$patientId = $currentRole === 'patient' ? current_user_id() : $postedPatientId;

if (!$serviceId || !$patientId || $doctorName === '' || $date === '' || $time === '') {
    header('Location: ../dashboard/appointments.php?error=1');
    exit();
}

$chosenDate = \DateTime::createFromFormat('Y-m-d', $date);
$today = new \DateTime('today');
if (!$chosenDate || $chosenDate < $today) {
    header('Location: ../dashboard/appointments.php?error=1');
    exit();
}

$patientStmt = $conn->prepare("SELECT CONCAT_WS(' ', first_name, middle_name, last_name) AS full_name FROM patients WHERE user_id = ?");
$patientStmt->bind_param('i', $patientId);
$patientStmt->execute();
$patientStmt->bind_result($patientName);
$patientStmt->fetch();
$patientStmt->close();

if (!$patientName) {
    header('Location: ../dashboard/appointments.php?error=2');
    exit();
}

$serviceStmt = $conn->prepare('SELECT name, price FROM services WHERE id = ?');
$serviceStmt->bind_param('i', $serviceId);
$serviceStmt->execute();
$serviceStmt->bind_result($serviceName, $servicePrice);
$serviceStmt->fetch();
$serviceStmt->close();

if ($serviceName === null) {
    header('Location: ../dashboard/appointments.php?error=1');
    exit();
}

$paymentStatus = 'Pending';
$appointmentStmt = $conn->prepare(
    'INSERT INTO appointments (service_id, doctor_name, date, time, notes, patient_id, patient_name, payment_status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$appointmentStmt->bind_param('issssiss', $serviceId, $doctorName, $date, $time, $notes, $patientId, $patientName, $paymentStatus);

if (!$appointmentStmt->execute()) {
    header('Location: ../dashboard/appointments.php?error=1');
    exit();
}

$appointmentId = $conn->insert_id;
$appointmentStmt->close();

$invoiceNoStmt = $conn->prepare('SELECT COALESCE(MAX(invoice_number), 0) + 1 AS next_invoice FROM invoices WHERE patient_id = ?');
$invoiceNoStmt->bind_param('i', $patientId);
$invoiceNoStmt->execute();
$nextInvoiceNumber = (int)($invoiceNoStmt->get_result()->fetch_assoc()['next_invoice'] ?? 1);

$description = (string)$serviceName;
$amount = (float)$servicePrice;
$status = $paymentStatus;
$dateCreated = date('Y-m-d');
$yearCreated = date('Y');

$invoiceStmt = $conn->prepare(
    'INSERT INTO invoices (appointment_id, patient_id, invoice_number, description, amount, status, date_created, year)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$invoiceStmt->bind_param('iiisdsss', $appointmentId, $patientId, $nextInvoiceNumber, $description, $amount, $status, $dateCreated, $yearCreated);
$invoiceStmt->execute();

CSRF::rotate();
header('Location: ../dashboard/appointments.php?success=1');
exit();
