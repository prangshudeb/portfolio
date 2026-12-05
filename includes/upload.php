<?php
/**
 * File upload helper.
 *
 * handle_upload($fieldName, $subfolder, $allowedExts) inspects
 * $_FILES[$fieldName]. If a file was actually sent, it validates the
 * extension + size, moves it into UPLOAD_DIR/$subfolder with a safe
 * unique name, and returns the path *relative to the site root*
 * (e.g. "uploads/certs/ab12cd34-my-badge.jpg") so it can be stored
 * directly in the database and used as an <img src> / <a href>.
 *
 * Returns null if no file was uploaded in that field (so existing
 * forms can leave a file field blank to keep the current value).
 * Throws a RuntimeException on validation failure.
 */

require_once __DIR__ . '/../config.php';

function handle_upload(string $fieldName, string $subfolder, array $allowedExts): ?string {
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$fieldName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (error code ' . $file['error'] . ') for ' . $fieldName);
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('File too large — max ' . round(MAX_UPLOAD_BYTES / 1024 / 1024) . ' MB.');
    }

    $origName = $file['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        throw new RuntimeException('Unsupported file type ".' . $ext . '" — allowed: ' . implode(', ', $allowedExts));
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9\-]+/', '-', pathinfo($origName, PATHINFO_FILENAME));
    $safeBase = trim($safeBase, '-');
    if ($safeBase === '') $safeBase = 'file';
    $uniqueName = substr(bin2hex(random_bytes(6)), 0, 12) . '-' . $safeBase . '.' . $ext;

    $targetDir = rtrim(UPLOAD_DIR, '/') . '/' . trim($subfolder, '/');
    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Could not create upload directory: ' . $targetDir);
        }
    }
    $targetPath = $targetDir . '/' . $uniqueName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('Could not save uploaded file to ' . $targetPath);
    }

    // Path relative to the site root, for storing in DB / using in <img>/<a>.
    return 'uploads/' . trim($subfolder, '/') . '/' . $uniqueName;
}

const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
const PDF_EXTS = ['pdf'];

/**
 * Deletes a previously-uploaded file given its relative path
 * (as stored in the DB), if it exists inside UPLOAD_DIR. Safe to
 * call with null/empty or a non-uploads path — it just no-ops.
 */
function delete_uploaded_file(?string $relativePath): void {
    if (!$relativePath) return;
    if (strpos($relativePath, 'uploads/') !== 0) return; // only ever delete our own uploads
    $full = rtrim(dirname(UPLOAD_DIR), '/') . '/' . $relativePath;
    if (is_file($full)) {
        @unlink($full);
    }
}
