<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!isset($_POST['cancel_appointment'])) {
    header('Location: ../dashboard/appointments.php');
    exit();
}

$appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
if (!$appointmentId) {
    http_response_code(422);
    exit('Invalid appointment ID.');
}

$stmt = $conn->prepare('SELECT patient_id FROM appointments WHERE id = ?');
$stmt->bind_param('i', $appointmentId);
$stmt->execute();
$stmt->bind_result($patientId);
$stmt->fetch();
$stmt->close();

if (!$patientId) {
    http_response_code(404);
    exit('Invalid appointment ID.');
}

$update = $conn->prepare("UPDATE appointments SET role = 'cancelled' WHERE id = ?");
$update->bind_param('i', $appointmentId);
$update->execute();

$deleteInvoice = $conn->prepare('DELETE FROM invoices WHERE appointment_id = ? AND patient_id = ?');
$deleteInvoice->bind_param('ii', $appointmentId, $patientId);
$deleteInvoice->execute();

header('Location: ../dashboard/appointments.php?cancel=1');
exit();

