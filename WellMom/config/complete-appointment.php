<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!isset($_POST['complete_appointment'])) {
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

$updateAppointment = $conn->prepare("UPDATE appointments SET role = 'completed', payment_status = 'unpaid' WHERE id = ?");
$updateAppointment->bind_param('i', $appointmentId);
$updateAppointment->execute();

$updateInvoice = $conn->prepare("UPDATE invoices SET status = 'unpaid' WHERE appointment_id = ? AND patient_id = ?");
$updateInvoice->bind_param('ii', $appointmentId, $patientId);
$updateInvoice->execute();

header('Location: ../dashboard/appointments.php?success=4');
exit();

