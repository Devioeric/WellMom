<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin']);
require_post();
include 'db.php';

if (!isset($_FILES['sql_file']) || !is_uploaded_file($_FILES['sql_file']['tmp_name'])) {
    exit('No file uploaded.');
}

$uploadedName = (string)($_FILES['sql_file']['name'] ?? '');
$tmpFile = (string)($_FILES['sql_file']['tmp_name'] ?? '');

if (strtolower((string)pathinfo($uploadedName, PATHINFO_EXTENSION)) !== 'sql') {
    http_response_code(422);
    exit('Invalid file type. Please upload a .sql file.');
}

$sqlContent = file_get_contents($tmpFile);
@unlink($tmpFile);

if ($sqlContent === false || trim($sqlContent) === '') {
    http_response_code(422);
    exit('Uploaded SQL file is empty or unreadable.');
}

$conn->query('SET foreign_key_checks = 0');

$tablesResult = $conn->query('SHOW TABLES');
while ($row = $tablesResult->fetch_row()) {
    $table = str_replace('`', '``', (string)$row[0]);
    $conn->query("DROP TABLE IF EXISTS `{$table}`");
}

if ($conn->multi_query($sqlContent)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());

    $conn->query('SET foreign_key_checks = 1');
    header('Location: ../dashboard/user-management.php?restore=1');
    exit();
}

$conn->query('SET foreign_key_checks = 1');
http_response_code(500);
exit('Restore failed.');

