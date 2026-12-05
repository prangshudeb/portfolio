<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Records one activity-log entry. $action is 'created' | 'updated' | 'deleted'.
 * $entity is a short lowercase noun ('certification', 'education', etc).
 * Never lets logging failure break the actual action it's attached to.
 */
function log_activity(string $action, string $entity, ?string $label = null): void {
    try {
        $admin = current_admin();
        $stmt = db()->prepare(
            'INSERT INTO activity_log (admin_username, action, entity, entity_label) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$admin['username'] ?? 'unknown', $action, $entity, $label !== null ? mb_substr($label, 0, 255) : null]);
    } catch (Throwable $e) {
        // Never let activity logging break the actual save/delete.
    }
}

/** Most recent activity-log entries, newest first. */
function get_recent_activity(int $limit = 10): array {
    $stmt = db()->prepare('SELECT * FROM activity_log ORDER BY created_at DESC LIMIT ' . (int)$limit);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Paginated activity log, optionally filtered to one admin's username.
 * $page is 1-indexed. Returns ['rows' => [...], 'total' => int].
 */
function get_activity_page(int $page = 1, int $perPage = 20, ?string $username = null): array {
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $pdo = db();
    $params = [];
    $whereSql = '';
    if ($username !== null) {
        $whereSql = ' WHERE admin_username = ?';
        $params[] = $username;
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) c FROM activity_log" . $whereSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetch()['c'];

    $stmt = $pdo->prepare(
        "SELECT * FROM activity_log" . $whereSql . " ORDER BY created_at DESC LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return ['rows' => $rows, 'total' => $total];
}

/** All distinct admin_username values that have ever appeared in the log, for a filter dropdown. */
function get_activity_log_usernames(): array {
    $stmt = db()->query('SELECT DISTINCT admin_username FROM activity_log ORDER BY admin_username ASC');
    return array_column($stmt->fetchAll(), 'admin_username');
}
