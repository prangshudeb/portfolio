<?php
/**
 * All CV / certificate download links point here instead of straight at the
 * PDF, so we can count them, then we redirect to the real file.
 * Usage: download.php?type=cv&path=assets/pdfs/PrangshuDeb.pdf&label=CV
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/track.php';

$type  = $_GET['type'] ?? '';
$path  = ltrim((string)($_GET['path'] ?? ''), '/');
$label = substr((string)($_GET['label'] ?? ''), 0, 255);

if (!in_array($type, ['cv', 'certificate', 'service_record'], true)) {
    http_response_code(400);
    exit('Invalid download type.');
}

// Only ever serve files under assets/ or uploads/, and only PDFs — never an
// arbitrary path, so this can't be used to read other files on the server.
if (!preg_match('#^(assets|uploads)/[A-Za-z0-9 ._\-\/]+\.pdf$#i', $path)) {
    http_response_code(400);
    exit('Invalid file path.');
}

$full = realpath(__DIR__ . '/' . $path);
$root = realpath(__DIR__);
if ($full === false || strpos($full, $root) !== 0 || !is_file($full)) {
    http_response_code(404);
    exit('File not found.');
}

track_download($type, $label ?: null, $path);

header('Location: ' . base_url($path));
exit;
