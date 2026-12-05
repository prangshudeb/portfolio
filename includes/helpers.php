<?php
require_once __DIR__ . '/db.php';

function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string {
    return rtrim(BASE_PATH, '/') . '/' . ltrim($path, '/');
}

/** Reads a single setting, with fallback. */
function get_setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT meta_key, meta_value FROM settings') as $row) {
            $cache[$row['meta_key']] = $row['meta_value'];
        }
    }
    return $cache[$key] ?? $default;
}

/** Upserts one setting. */
function set_setting(string $key, string $value): void {
    $stmt = db()->prepare(
        'INSERT INTO settings (meta_key, meta_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)'
    );
    $stmt->execute([$key, $value]);
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function flash_set(string $message, string $type = 'success'): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function flash_get(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/** Human-readable file size, e.g. 1536000 -> "1.5 MB". */
function human_filesize(int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    $size = (float)$bytes;
    while ($size >= 1024 && $i < count($units) - 1) {
        $size /= 1024;
        $i++;
    }
    return round($size, $i === 0 ? 0 : 1) . ' ' . $units[$i];
}

/** Total size in bytes of everything under UPLOAD_DIR. */
function get_uploads_dir_size(): int {
    if (!is_dir(UPLOAD_DIR)) return 0;
    $total = 0;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(UPLOAD_DIR, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if ($file->isFile()) $total += $file->getSize();
    }
    return $total;
}

/**
 * Scans every certificate/education/experience/achievement file path
 * stored in the database and checks whether the file actually exists
 * on disk (relative to the site root, one level up from includes/).
 * Returns a flat list of ['entity' => ..., 'label' => ..., 'field' => ...,
 * 'path' => ...] for anything missing. Cheap enough to run on every
 * dashboard load for a personal-portfolio-sized dataset.
 */
function get_broken_file_references(): array {
    $siteRoot = dirname(UPLOAD_DIR);
    $missing = [];
    $checkPath = function (?string $path) use ($siteRoot): bool {
        if (!$path) return true; // no path set — not "broken", just empty
        return is_file($siteRoot . '/' . ltrim($path, '/'));
    };

    $pdo = db();

    foreach ($pdo->query('SELECT title, cert_image, cert_pdf FROM certifications') as $r) {
        if ($r['cert_image'] && !$checkPath($r['cert_image'])) $missing[] = ['entity' => 'Certification', 'label' => $r['title'], 'field' => 'image', 'path' => $r['cert_image']];
        if ($r['cert_pdf'] && !$checkPath($r['cert_pdf'])) $missing[] = ['entity' => 'Certification', 'label' => $r['title'], 'field' => 'PDF', 'path' => $r['cert_pdf']];
    }
    foreach ($pdo->query('SELECT title, cert_image, cert_pdf FROM cert_items') as $r) {
        if ($r['cert_image'] && !$checkPath($r['cert_image'])) $missing[] = ['entity' => 'Bundled course', 'label' => $r['title'], 'field' => 'image', 'path' => $r['cert_image']];
        if ($r['cert_pdf'] && !$checkPath($r['cert_pdf'])) $missing[] = ['entity' => 'Bundled course', 'label' => $r['title'], 'field' => 'PDF', 'path' => $r['cert_pdf']];
    }
    foreach ($pdo->query('SELECT title, letter_image, letter_pdf FROM education') as $r) {
        if ($r['letter_image'] && !$checkPath($r['letter_image'])) $missing[] = ['entity' => 'Education', 'label' => $r['title'], 'field' => 'image', 'path' => $r['letter_image']];
        if ($r['letter_pdf'] && !$checkPath($r['letter_pdf'])) $missing[] = ['entity' => 'Education', 'label' => $r['title'], 'field' => 'PDF', 'path' => $r['letter_pdf']];
    }
    foreach ($pdo->query('SELECT title, letter_image, letter_pdf FROM experience') as $r) {
        if ($r['letter_image'] && !$checkPath($r['letter_image'])) $missing[] = ['entity' => 'Service record', 'label' => $r['title'], 'field' => 'image', 'path' => $r['letter_image']];
        if ($r['letter_pdf'] && !$checkPath($r['letter_pdf'])) $missing[] = ['entity' => 'Service record', 'label' => $r['title'], 'field' => 'PDF', 'path' => $r['letter_pdf']];
    }
    foreach ($pdo->query('SELECT title, cert_image, cert_pdf FROM achievement_slides') as $r) {
        if ($r['cert_image'] && !$checkPath($r['cert_image'])) $missing[] = ['entity' => 'Achievement slide', 'label' => $r['title'], 'field' => 'image', 'path' => $r['cert_image']];
        if ($r['cert_pdf'] && !$checkPath($r['cert_pdf'])) $missing[] = ['entity' => 'Achievement slide', 'label' => $r['title'], 'field' => 'PDF', 'path' => $r['cert_pdf']];
    }

    $cv = get_setting('cv_pdf');
    if ($cv && !$checkPath($cv)) $missing[] = ['entity' => 'Site Settings', 'label' => 'CV file', 'field' => 'PDF', 'path' => $cv];
    $sr = get_setting('service_record_pdf');
    if ($sr && !$checkPath($sr)) $missing[] = ['entity' => 'Site Settings', 'label' => 'Service Record file', 'field' => 'PDF', 'path' => $sr];

    return $missing;
}

function lines_to_array(string $text): array {
    $lines = preg_split('/\r\n|\r|\n/', $text);
    $lines = array_map('trim', $lines);
    return array_values(array_filter($lines, fn($l) => $l !== ''));
}

function array_to_lines(array $lines): string {
    return implode("\n", $lines);
}
