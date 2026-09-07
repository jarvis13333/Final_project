<?php
/**
 * Admin — Report CSV export
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/_helpers.php';

$types = reportTypes();
$type = $_GET['type'] ?? '';

if ($type === '' || !isset($types[$type])) {
    flash('error', 'Invalid report type.');
    header('Location: ' . APP_URL . '/admin/reports/index.php');
    exit;
}

$pdo = getDB();
$filters = reportFiltersFromRequest();
$data = fetchReportData($pdo, $type, $filters);

$filename = 'flower_stock_' . $type . '_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// UTF-8 BOM for Excel
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, $data['headers']);
foreach ($data['rows'] as $row) {
    fputcsv($out, $row);
}
fclose($out);
exit;
