<?php
require_once __DIR__ . '/auth.php';
app_start_session();

try {
    $currentUser = require_login();
} catch (PDOException | RuntimeException $error) {
    error_log('Unduh laporan tidak dapat memeriksa autentikasi: ' . $error->getMessage());
    redirect_to('login.php');
}
require_menu_access($currentUser, 'reports');

$reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!is_int($reportId) || $reportId < 1) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}

$isAdmin = $currentUser['role'] === 'admin';
$assignedOfficeCode = (string) ($currentUser['office_code'] ?? '');

try {
    $query = 'SELECT report_name, stored_filename FROM report_uploads WHERE id = :id';
    $parameters = ['id' => $reportId];
    if (!$isAdmin) {
        $query .= " AND (office_code = :office_code OR category IN ('menrisk_sop', 'menrisk_other'))";
        $parameters['office_code'] = $assignedOfficeCode;
    }
    $statement = app_db()->prepare($query);
    $statement->execute($parameters);
    $report = $statement->fetch();
} catch (PDOException | RuntimeException $error) {
    error_log('Data laporan tidak dapat diperiksa untuk diunduh: ' . $error->getMessage());
    http_response_code(500);
    exit('Laporan belum dapat diunduh.');
}

if (!$report || !preg_match('/^[a-f0-9]{32}$/D', (string) $report['stored_filename'])) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}

$filePath = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'reports'
    . DIRECTORY_SEPARATOR . $report['stored_filename'] . '.pdf';
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('File laporan tidak ditemukan.');
}

$downloadName = rawurlencode((string) $report['report_name'] . '.pdf');
header('Content-Type: application/pdf');
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: attachment; filename="laporan.pdf"; filename*=UTF-8\'\'' . $downloadName);
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
