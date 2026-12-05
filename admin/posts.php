<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/activity.php';
require_once __DIR__ . '/../includes/rss.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_superadmin();
    verify_csrf();
    $postId = (int)$_POST['id'];
    $titleStmt = $pdo->prepare('SELECT title FROM posts WHERE id = ?');
    $titleStmt->execute([$postId]);
    $postTitle = $titleStmt->fetchColumn();
    $pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$postId]);
    log_activity('deleted', 'post', $postTitle ?: null);
    flash_set('Post removed.');
    redirect('posts.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refresh_rss') {
    verify_csrf();
    $feedUrl = get_setting('posts_rss_url');
    if (!$feedUrl) {
        flash_set('No RSS/Atom feed URL is set. Add one under Site Settings → Latest Posts first.', 'error');
        redirect('posts.php');
    }
    try {
        $count = refresh_posts_from_rss($feedUrl);
        set_setting('posts_rss_last_run', date('Y-m-d H:i:s'));
        set_setting('posts_rss_last_added', (string)$count);
        set_setting('posts_rss_last_status', 'ok');
        log_activity('updated', 'posts_rss', "Fetched $count new post(s)");
        flash_set("Fetched from feed — $count new post(s) added.");
    } catch (Throwable $e) {
        set_setting('posts_rss_last_run', date('Y-m-d H:i:s'));
        set_setting('posts_rss_last_status', 'error: ' . $e->getMessage());
        flash_set('Could not fetch the feed: ' . $e->getMessage(), 'error');
    }
    redirect('posts.php');
}

$rows = $pdo->query('SELECT * FROM posts ORDER BY published_at DESC, sort_order ASC, id DESC')->fetchAll();

$pageTitle = 'Latest Posts';
$pageSub = 'The "Latest Updates" section on the homepage — most recent 6 are shown there.';
require __DIR__ . '/includes/header.php';
?>
<script>document.getElementById('admin-header-actions').innerHTML =
  '<a href="post_edit.php" class="btn btn-ghost">+ Add Post Manually</a> ' +
  '<button type="submit" form="refreshRssForm" class="btn">↻ Fetch from RSS feed</button>';</script>

<form id="refreshRssForm" method="post" style="display:none;">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="refresh_rss">
</form>

<?php if (!get_setting('posts_rss_url')): ?>
  <div class="card" style="background:#FCFBF8;">
    <b>Optional:</b> LinkedIn doesn't provide a public feed of a personal profile's posts, so true automatic fetching
    needs a feed URL of your own (a personal blog's RSS feed, or a third-party bridging service that mirrors your
    LinkedIn activity as RSS/Atom). Add that URL under <a href="settings.php">Site Settings → Latest Posts</a> and
    use "Fetch from RSS feed" above. Otherwise, just add posts manually below — you can also paste LinkedIn's own
    "Embed this post" code for a real, live embed.
  </div>
<?php endif; ?>

<?php if (empty($rows)): ?>
  <div class="card empty-state">No posts yet. <a href="post_edit.php">Add the first one →</a></div>
<?php else: ?>
<table class="list">
  <tr><th>Title</th><th>Source</th><th>Published</th><th>Order</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= e($r['title']) ?></b><?php if ($r['embed_html']): ?> <span class="badge badge-bundle">embed</span><?php endif; ?></td>
      <td><span class="badge <?= $r['source'] === 'rss' ? 'badge-bundle' : 'badge-closed' ?>"><?= e($r['source']) ?></span></td>
      <td><?= $r['published_at'] ? e(date('d M Y', strtotime($r['published_at']))) : '<span class="muted">—</span>' ?></td>
      <td><?= (int)$r['sort_order'] ?></td>
      <td class="actions">
        <a href="post_edit.php?id=<?= (int)$r['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
        <?php if (is_superadmin()): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Remove this post?');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
