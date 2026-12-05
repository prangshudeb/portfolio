<?php
/**
 * CSV export for the Dashboard's analytics data. View-only — available
 * to both admin roles (exporting isn't a delete/write action).
 * Usage: export.php?type=visits | cv | certificate | service_record
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$type = $_GET['type'] ?? '';
$allowed = ['visits', 'cv', 'certificate', 'service_record'];
if (!in_array($type, $allowed, true)) {
    http_response_code(400);
    exit('Invalid export type.');
}

$pdo = db();
if ($type === 'visits') {
    $filename = 'page-visits.csv';
    $stmt = $pdo->query('SELECT visited_at, page FROM page_visits ORDER BY visited_at DESC');
    $header = ['Visited At', 'Page'];
} else {
    $filename = $type . '-downloads.csv';
    $stmt = $pdo->prepare('SELECT downloaded_at, ref_label, file_path FROM downloads WHERE type = ? ORDER BY downloaded_at DESC');
    $stmt->execute([$type]);
    $header = ['Downloaded At', 'Item', 'File Path'];
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, $header);
foreach ($stmt as $row) {
    fputcsv($out, array_values($row));
}
fclose($out);
exit;
