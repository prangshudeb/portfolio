<?php
require_once __DIR__ . '/db.php';

/**
 * Pulls items from an RSS/Atom feed URL and inserts any not already
 * present (matched by URL). Returns the number of new posts added.
 * NOTE: LinkedIn does not publish a public feed of a personal profile's
 * posts — this is for whatever RSS/Atom feed you point it at (e.g. a
 * personal blog, or a third-party bridging service you've set up).
 */
function refresh_posts_from_rss(string $feedUrl): int {
    $context = stream_context_create(['http' => ['timeout' => 10], 'https' => ['timeout' => 10]]);
    $xmlStr = @file_get_contents($feedUrl, false, $context);
    if ($xmlStr === false) {
        throw new RuntimeException('Could not reach that URL.');
    }
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($xmlStr);
    if ($xml === false) {
        throw new RuntimeException('That URL did not return valid RSS/Atom XML.');
    }

    $items = [];
    if (isset($xml->channel->item)) { // RSS 2.0
        foreach ($xml->channel->item as $item) {
            $items[] = [
                'title' => (string)$item->title,
                'url' => (string)$item->link,
                'snippet' => strip_tags((string)$item->description),
                'published_at' => !empty($item->pubDate) ? date('Y-m-d H:i:s', strtotime((string)$item->pubDate)) : null,
            ];
        }
    } elseif (isset($xml->entry)) { // Atom
        foreach ($xml->entry as $entry) {
            $link = '';
            foreach ($entry->link as $l) {
                $attrs = $l->attributes();
                if ((string)($attrs['rel'] ?? 'alternate') === 'alternate') { $link = (string)$attrs['href']; break; }
            }
            $items[] = [
                'title' => (string)$entry->title,
                'url' => $link,
                'snippet' => strip_tags((string)($entry->summary ?? $entry->content ?? '')),
                'published_at' => !empty($entry->updated) ? date('Y-m-d H:i:s', strtotime((string)$entry->updated)) : null,
            ];
        }
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO posts (source, title, snippet, url, published_at, sort_order) VALUES ("rss", ?, ?, ?, ?, 0)'
    );
    $added = 0;
    foreach ($items as $it) {
        if ($it['title'] === '' || $it['url'] === '') continue;
        $snippet = mb_substr(trim($it['snippet']), 0, 280);
        $stmt->execute([$it['title'], $snippet, $it['url'], $it['published_at']]);
        if ($stmt->rowCount() > 0) $added++;
    }
    return $added;
}
