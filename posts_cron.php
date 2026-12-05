<?php
/**
 * Optional: schedule this to run periodically (e.g. hourly, via your
 * host's cron job manager) to auto-refresh Latest Posts from the
 * RSS/Atom feed URL configured under Site Settings, instead of
 * clicking "Fetch from RSS feed" by hand.
 *
 * Example cron line (adjust the path):
 *   0 * * * * php /home/youruser/public_html/posts_cron.php >> /home/youruser/posts_cron.log 2>&1
 *
 * Safe to run even if no feed URL is configured — it just does nothing.
 * Not required — the Latest Posts admin page has the same "Fetch from
 * RSS feed" button for manual refreshing.
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/rss.php';

$feedUrl = get_setting('posts_rss_url');

if (!$feedUrl) {
    echo "[posts_cron] No RSS/Atom feed URL configured -- nothing to do.\n";
    exit(0);
}

try {
    $added = refresh_posts_from_rss($feedUrl);
    set_setting('posts_rss_last_run', date('Y-m-d H:i:s'));
    set_setting('posts_rss_last_added', (string)$added);
    set_setting('posts_rss_last_status', 'ok');
    echo "[posts_cron] Fetched from $feedUrl -- $added new post(s) added.\n";
} catch (Throwable $e) {
    set_setting('posts_rss_last_run', date('Y-m-d H:i:s'));
    set_setting('posts_rss_last_status', 'error: ' . $e->getMessage());
    echo "[posts_cron] Failed: " . $e->getMessage() . "\n";
    exit(1);
}
