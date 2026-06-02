<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin', 'doctors', 'secretary', 'patient']);
require_post();
include 'db.php';

$secretKey = (string)($_ENV['PAYMONGO_SECRET_KEY'] ?? '');
if ($secretKey === '') {
    http_response_code(500);
    exit('Payment service is not configured.');
}

$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
$appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);

if (!$amount || !$appointmentId || $amount <= 0) {
    http_response_code(422);
    exit('Invalid payment request.');
}

$ownerStmt = $conn->prepare('SELECT patient_id FROM appointments WHERE id = ? LIMIT 1');
$ownerStmt->bind_param('i', $appointmentId);
$ownerStmt->execute();
$appointment = $ownerStmt->get_result()->fetch_assoc();

if (!$appointment) {
    http_response_code(404);
    exit('Appointment not found.');
}

if (current_user_role() === 'patient' && (int)$appointment['patient_id'] !== current_user_id()) {
    http_response_code(403);
    exit('Access denied.');
}

$amountInCentavos = (int)round($amount * 100);

$data = [
    'data' => [
        'attributes' => [
            'amount' => $amountInCentavos,
            'currency' => 'PHP',
            'description' => "Payment for Appointment #{$appointmentId}",
            'remarks' => 'Appointment Payment',
            'metadata' => [
                'appointment_id' => $appointmentId,
                'user_id' => current_user_id(),
            ],
        ],
    ],
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.paymongo.com/v1/links');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Basic ' . base64_encode($secretKey . ':'),
]);

$result = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$response = json_decode((string)$result, true);
if ($httpCode >= 200 && $httpCode < 300 && isset($response['data']['attributes']['checkout_url'])) {
    header('Location: ' . $response['data']['attributes']['checkout_url']);
    exit();
}

http_response_code(502);
exit('Unable to create payment link at the moment.');
