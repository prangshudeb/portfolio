<?php
require_once __DIR__ . '/db.php';

function client_ip_hash(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash('sha256', $ip . '|' . (defined('APP_SECRET') ? APP_SECRET : ''));
}

/** Logs one page view. Call once near the top of a public page. */
function track_visit(string $page = 'home'): void {
    try {
        $stmt = db()->prepare('INSERT INTO page_visits (page, ip_hash, user_agent) VALUES (?, ?, ?)');
        $stmt->execute([
            $page,
            client_ip_hash(),
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ]);
    } catch (Throwable $e) {
        // Never let analytics break the page.
    }
}

/** Logs one download event ('cv' or 'certificate'). */
function track_download(string $type, ?string $label, string $path): void {
    try {
        $stmt = db()->prepare('INSERT INTO downloads (type, ref_label, file_path, ip_hash) VALUES (?, ?, ?, ?)');
        $stmt->execute([$type, $label, $path, client_ip_hash()]);
    } catch (Throwable $e) {
        // Never let analytics break the download.
    }
}

/**
 * Returns ['total' => int, 'monthly' => [['ym'=>'2026-08','c'=>N], ...] (last 3 months),
 *          'yearly' => [['yr'=>'2026','c'=>N], ...] (last 3 years)]
 * $table must be 'page_visits' or 'downloads' (never user input — always a literal at the call site).
 * $whereType optionally filters downloads by type ('cv' | 'certificate' | 'service_record').
 */
function get_time_series_counts(string $table, ?string $dateCol = null, ?string $whereType = null): array {
    $dateCol = $dateCol ?? ($table === 'downloads' ? 'downloaded_at' : 'visited_at');
    $pdo = db();
    $params = [];
    $whereSql = '';
    if ($whereType !== null) {
        $whereSql = ' WHERE type = ?';
        $params[] = $whereType;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM $table" . $whereSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT DATE_FORMAT($dateCol, '%Y-%m') ym, COUNT(*) c FROM $table" . $whereSql . " GROUP BY ym ORDER BY ym DESC LIMIT 3");
    $stmt->execute($params);
    $monthly = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT YEAR($dateCol) yr, COUNT(*) c FROM $table" . $whereSql . " GROUP BY yr ORDER BY yr DESC LIMIT 3");
    $stmt->execute($params);
    $yearly = $stmt->fetchAll();

    return ['total' => $total, 'monthly' => $monthly, 'yearly' => $yearly];
}

/**
 * Per-item download breakdown for a given type — "which certificate /
 * which service-record entry was downloaded, and how many times."
 * Returns rows: ['ref_label' => ..., 'c' => N, 'last_at' => 'Y-m-d H:i:s']
 * Paginated: $perPage rows starting at ($page - 1) * $perPage, page 1-indexed.
 */
function get_download_breakdown(string $type, int $page = 1, int $perPage = 5): array {
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $stmt = db()->prepare(
        'SELECT ref_label, COUNT(*) c, MAX(downloaded_at) last_at
         FROM downloads
         WHERE type = ? AND ref_label IS NOT NULL AND ref_label != ""
         GROUP BY ref_label
         ORDER BY c DESC, last_at DESC
         LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset
    );
    $stmt->execute([$type]);
    return $stmt->fetchAll();
}

/** Total number of distinct downloaded items for a type — for pagination. */
function count_download_breakdown_items(string $type): int {
    $stmt = db()->prepare(
        'SELECT COUNT(DISTINCT ref_label) c FROM downloads WHERE type = ? AND ref_label IS NOT NULL AND ref_label != ""'
    );
    $stmt->execute([$type]);
    return (int)$stmt->fetch()['c'];
}

/**
 * This-month-vs-last-month percentage change, for the trend arrow next
 * to an analytics card's Total. Returns null if there's no data to
 * compare (e.g. nothing last month), otherwise a signed percentage
 * (e.g. 18.0 for +18%, -12.5 for -12.5%).
 */
function get_month_over_month_delta(string $table, ?string $whereType = null): ?float {
    $dateCol = $table === 'downloads' ? 'downloaded_at' : 'visited_at';
    $pdo = db();
    $params = [];
    $whereSql = '';
    if ($whereType !== null) {
        $whereSql = ' AND type = ?';
        $params[] = $whereType;
    }
    $stmt = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN $dateCol >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN 1 ELSE 0 END) this_month,
            SUM(CASE WHEN $dateCol >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01')
                      AND $dateCol < DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN 1 ELSE 0 END) last_month
         FROM $table WHERE 1=1" . $whereSql
    );
    $stmt->execute($params);
    $row = $stmt->fetch();
    $thisMonth = (int)($row['this_month'] ?? 0);
    $lastMonth = (int)($row['last_month'] ?? 0);
    if ($lastMonth === 0) {
        return $thisMonth > 0 ? 100.0 : null; // no prior data to compare against
    }
    return round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1);
}

/** The single most-downloaded item for a type, or null if nothing logged yet. */
function get_top_download(string $type): ?array {
    $stmt = db()->prepare(
        'SELECT ref_label, COUNT(*) c, MAX(downloaded_at) last_at
         FROM downloads
         WHERE type = ? AND ref_label IS NOT NULL AND ref_label != ""
         GROUP BY ref_label
         ORDER BY c DESC, last_at DESC
         LIMIT 1'
    );
    $stmt->execute([$type]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Rough browser/device breakdown from stored user_agent strings on
 * page_visits. Not a substitute for a real analytics library — just
 * simple substring matching, good enough for "mostly Chrome vs Safari"
 * type insight without adding a dependency.
 */
function get_browser_breakdown(int $limit = 6): array {
    $rows = db()->query('SELECT user_agent FROM page_visits WHERE user_agent IS NOT NULL AND user_agent != ""')->fetchAll();
    $counts = [];
    foreach ($rows as $r) {
        $ua = $r['user_agent'];
        $label = 'Other';
        if (stripos($ua, 'Edg/') !== false) $label = 'Edge';
        elseif (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) $label = 'Opera';
        elseif (stripos($ua, 'Chrome') !== false && stripos($ua, 'Chromium') === false) $label = 'Chrome';
        elseif (stripos($ua, 'CriOS') !== false) $label = 'Chrome (iOS)';
        elseif (stripos($ua, 'Firefox') !== false) $label = 'Firefox';
        elseif (stripos($ua, 'Safari') !== false && stripos($ua, 'Chrome') === false) $label = 'Safari';
        $counts[$label] = ($counts[$label] ?? 0) + 1;
    }
    arsort($counts);
    $total = array_sum($counts) ?: 1;
    $out = [];
    $i = 0;
    foreach ($counts as $label => $c) {
        if ($i++ >= $limit) break;
        $out[] = ['label' => $label, 'count' => $c, 'pct' => round($c / $total * 100, 1)];
    }
    return $out;
}

/**
 * Page visits for each of the last 12 calendar months (rolling), oldest
 * first — used by the Dashboard's "Page Visitors Overview" bar chart.
 */
function get_full_year_monthly_visits(): array {
    $stmt = db()->query("SELECT DATE_FORMAT(visited_at, '%Y-%m') ym, COUNT(*) c FROM page_visits GROUP BY ym");
    $counts = [];
    foreach ($stmt->fetchAll() as $r) {
        $counts[$r['ym']] = (int)$r['c'];
    }
    $out = [];
    for ($i = 11; $i >= 0; $i--) {
        $ts = strtotime("-$i months");
        $ym = date('Y-m', $ts);
        $out[] = ['ym' => $ym, 'label' => date('M', $ts), 'c' => $counts[$ym] ?? 0];
    }
    return $out;
}
