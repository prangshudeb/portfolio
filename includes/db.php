<?php
/**
 * Returns a shared PDO connection. Include this file, then call db().
 */

$configPath = __DIR__ . '/../config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    die(
        "config.php was not found in the project root.\n\n" .
        "Fix: copy config.sample.php to config.php (same folder as index.php) " .
        "and fill in your real database credentials, then reload this page.\n"
    );
}
require_once $configPath;

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(
                "Database connection failed.\n\n" .
                "Check config.php: DB_HOST='" . (defined('DB_HOST') ? DB_HOST : '?') . "', " .
                "DB_NAME='" . (defined('DB_NAME') ? DB_NAME : '?') . "', DB_USER='" . (defined('DB_USER') ? DB_USER : '?') . "'.\n" .
                "Raw error: " . htmlspecialchars($e->getMessage()) . "\n"
            );
        }
    }
    return $pdo;
}
