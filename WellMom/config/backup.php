<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_auth(['admin']);
include 'db.php';

$tables = [];
$tablesResult = $conn->query('SHOW TABLES');
while ($row = $tablesResult->fetch_row()) {
    $tables[] = (string)$row[0];
}

$sqlScript = '';
foreach ($tables as $table) {
    $tableNameEscaped = str_replace('`', '``', $table);

    $createResult = $conn->query("SHOW CREATE TABLE `{$tableNameEscaped}`");
    $createRow = $createResult->fetch_row();
    $sqlScript .= "\n\n" . $createRow[1] . ";\n\n";

    $dataResult = $conn->query("SELECT * FROM `{$tableNameEscaped}`");
    while ($row = $dataResult->fetch_row()) {
        $values = [];
        foreach ($row as $value) {
            if ($value === null) {
                $values[] = 'NULL';
            } else {
                $values[] = "'" . $conn->real_escape_string((string)$value) . "'";
            }
        }
        $sqlScript .= "INSERT INTO `{$tableNameEscaped}` VALUES(" . implode(',', $values) . ");\n";
    }

    $sqlScript .= "\n";
}

if ($sqlScript === '') {
    http_response_code(500);
    exit('Unable to generate backup.');
}

$backupFile = tempnam(sys_get_temp_dir(), 'wellmom_backup_');
if ($backupFile === false) {
    http_response_code(500);
    exit('Unable to create backup file.');
}

$downloadName = ($_ENV['DB_NAME'] ?? 'wellmom') . '_backup_' . time() . '.sql';
file_put_contents($backupFile, $sqlScript);

header('Content-Description: File Transfer');
header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename=' . basename($downloadName));
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($backupFile));
ob_clean();
flush();
readfile($backupFile);
unlink($backupFile);
exit();

