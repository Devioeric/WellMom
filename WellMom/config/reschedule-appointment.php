<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!isset($_POST['reschedule_appointment'])) {
    header('Location: ../dashboard/appointments.php');
    exit();
}

$appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
$newDate = trim((string)($_POST['new_date'] ?? ''));
$newTime = trim((string)($_POST['new_time'] ?? ''));

if (!$appointmentId || $newDate === '' || $newTime === '') {
    header('Location: ../dashboard/appointments.php?error=not_found');
    exit();
}

$newDateObj = \DateTime::createFromFormat('Y-m-d', $newDate);
if (!$newDateObj || $newDateObj < new \DateTime('today')) {
    header('Location: ../dashboard/appointments.php?error=invalid_date');
    exit();
}

$fetchStmt = $conn->prepare('SELECT date, time FROM appointments WHERE id = ?');
$fetchStmt->bind_param('i', $appointmentId);
$fetchStmt->execute();
$previous = $fetchStmt->get_result()->fetch_assoc();

if (!$previous) {
    header('Location: ../dashboard/appointments.php?error=not_found');
    exit();
}

$oldDate = (string)$previous['date'];
$oldTime = (string)$previous['time'];

$stmt = $conn->prepare(
    "UPDATE appointments
     SET date = ?, time = ?, role = 'rescheduled', previous_date = ?, previous_time = ?
     WHERE id = ?"
);
$stmt->bind_param('ssssi', $newDate, $newTime, $oldDate, $oldTime, $appointmentId);
$stmt->execute();

header('Location: ../dashboard/appointments.php?success=2');
exit();

