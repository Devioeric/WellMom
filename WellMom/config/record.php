<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\Encryption;
use WellMom\Security\CSRF;

require_auth(['admin', 'doctors', 'secretary']);
require_post();
include 'db.php';

if (!CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

/**
 * @param mixed $value
 */
function encrypt_nullable($value): ?string
{
    if ($value === null) {
        return null;
    }

    $text = trim((string)$value);
    if ($text === '') {
        return null;
    }

    return Encryption::encrypt($text);
}

$patientId = filter_input(INPUT_POST, 'patients', FILTER_VALIDATE_INT);
$testDate = trim((string)($_POST['date'] ?? ''));
$testType = trim((string)($_POST['test_type'] ?? ''));
$testStatus = trim((string)($_POST['test_status'] ?? ''));

$allowedTypes = ['Blood Test', 'Imaging', 'Medication'];
if (!$patientId || $testDate === '' || !in_array($testType, $allowedTypes, true) || $testStatus === '') {
    http_response_code(422);
    exit('Invalid or missing required fields.');
}

$validDate = \DateTime::createFromFormat('Y-m-d', $testDate);
if (!$validDate || $validDate->format('Y-m-d') !== $testDate) {
    http_response_code(422);
    exit('Invalid date format.');
}

$notes = encrypt_nullable($_POST['notes'] ?? null);
$findings = encrypt_nullable($_POST['findings'] ?? null);
$dosage = encrypt_nullable($_POST['dosage'] ?? null);
$duration = encrypt_nullable($_POST['duration'] ?? null);
$refills = encrypt_nullable($_POST['Refills'] ?? null);

$findingsName = trim((string)($_POST['findings_name'] ?? ''));
$medicationName = trim((string)($_POST['medication_name'] ?? ''));
$bloodTestName = trim((string)($_POST['blood_test_name'] ?? ''));

$singleTest = null;
$singleResult = null;
$singleRange = null;
$singleStatus = null;

if ($testType === 'Blood Test' && !empty($_POST['blood_tests']) && is_array($_POST['blood_tests'])) {
    $firstTest = $_POST['blood_tests'][0];
    $singleTest = trim((string)($firstTest['test'] ?? ''));
    $singleResult = encrypt_nullable($firstTest['result'] ?? null);
    $singleRange = encrypt_nullable($firstTest['reference_range'] ?? null);
    $singleStatus = trim((string)($firstTest['status'] ?? ''));
}

$stmt = $conn->prepare(
    'INSERT INTO test_results
     (patient_id, test_date, test_type, test_status, notes, test, result, reference_range, status, dosage, duration, refills, findings, findings_name, blood_test_name, medication_name)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

$stmt->bind_param(
    'isssssssssssssss',
    $patientId,
    $testDate,
    $testType,
    $testStatus,
    $notes,
    $singleTest,
    $singleResult,
    $singleRange,
    $singleStatus,
    $dosage,
    $duration,
    $refills,
    $findings,
    $findingsName,
    $bloodTestName,
    $medicationName
);

if (!$stmt->execute()) {
    http_response_code(500);
    exit('Unable to save record.');
}

$testResultId = $stmt->insert_id;
$stmt->close();

if ($testType === 'Blood Test' && !empty($_POST['blood_tests']) && is_array($_POST['blood_tests'])) {
    $insertBlood = $conn->prepare(
        'INSERT INTO blood_tests (test_result_id, test, result, reference_range, status) VALUES (?, ?, ?, ?, ?)'
    );

    foreach ($_POST['blood_tests'] as $bloodTest) {
        $btTest = trim((string)($bloodTest['test'] ?? ''));
        $btResult = encrypt_nullable($bloodTest['result'] ?? null);
        $btRange = encrypt_nullable($bloodTest['reference_range'] ?? null);
        $btStatus = trim((string)($bloodTest['status'] ?? ''));

        $insertBlood->bind_param('issss', $testResultId, $btTest, $btResult, $btRange, $btStatus);
        $insertBlood->execute();
    }

    $insertBlood->close();
}

CSRF::rotate();
header('Location: ../dashboard/records.php?success=1');
exit();
