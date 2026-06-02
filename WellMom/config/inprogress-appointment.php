<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!isset($_POST['inprogress_appointment'])) {
    header('Location: ../dashboard/appointments.php');
    exit();
}

$appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
if (!$appointmentId) {
    http_response_code(422);
    exit('Invalid appointment ID.');
}

$stmt = $conn->prepare("UPDATE appointments SET role = 'in_progress' WHERE id = ?");
$stmt->bind_param('i', $appointmentId);

if ($stmt->execute()) {
    header('Location: ../dashboard/appointments.php?success=6');
    exit();
}

http_response_code(500);
exit('Error updating appointment.');

