<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$row = ['title' => '', 'snippet' => '', 'url' => '', 'embed_html' => '', 'published_at' => '', 'sort_order' => 0];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('Post not found.', 'error'); redirect('posts.php'); }
    $row = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $snippet = trim($_POST['snippet'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $embedHtml = trim($_POST['embed_html'] ?? '');
    $publishedAt = trim($_POST['published_at'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($title === '') $errors[] = 'Title is required.';
    $publishedAtSql = $publishedAt !== '' ? date('Y-m-d H:i:s', strtotime($publishedAt)) : null;

    if (empty($errors)) {
        if ($id) {
            $stmt = $pdo->prepare(
                'UPDATE posts SET title=?, snippet=?, url=?, embed_html=?, published_at=?, sort_order=?, source="manual" WHERE id=?'
            );
            $stmt->execute([$title, $snippet ?: null, $url ?: null, $embedHtml ?: null, $publishedAtSql, $sortOrder, $id]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO posts (source, title, snippet, url, embed_html, published_at, sort_order) VALUES ("manual", ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$title, $snippet ?: null, $url ?: null, $embedHtml ?: null, $publishedAtSql, $sortOrder]);
        }
        log_activity($id ? 'updated' : 'created', 'post', $title);
        flash_set($id ? 'Post updated.' : 'Post added.');
        redirect('posts.php');
    }
}

$pageTitle = $id ? 'Edit Post' : 'Add Post';
$pageSub = 'Paste a title/link yourself, or use LinkedIn\'s "Embed this post" code for a live embed.';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="field">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= e($_POST['title'] ?? $row['title']) ?>" required>
  </div>
  <div class="field">
    <label for="snippet">Short snippet <span class="opt">shown under the title, optional</span></label>
    <textarea id="snippet" name="snippet" rows="3"><?= e($_POST['snippet'] ?? $row['snippet']) ?></textarea>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="url">Link URL <span class="opt">"Read more" target — your LinkedIn post link, etc.</span></label>
      <input type="text" id="url" name="url" value="<?= e($_POST['url'] ?? $row['url']) ?>" placeholder="https://www.linkedin.com/posts/...">
    </div>
    <div class="field">
      <label for="published_at">Published date <span class="opt">optional — controls sort order</span></label>
      <input type="text" id="published_at" name="published_at"
        value="<?= e($_POST['published_at'] ?? ($row['published_at'] ? date('Y-m-d', strtotime($row['published_at'])) : '')) ?>" placeholder="2026-08-20">
    </div>
  </div>
  <div class="field">
    <label for="embed_html">LinkedIn embed code <span class="opt">optional — paste the &lt;iframe&gt; from LinkedIn's "Embed this post" option to show a live embed instead of a plain card</span></label>
    <textarea id="embed_html" name="embed_html" rows="4" style="font-family:monospace; font-size:12.5px;"><?= e($_POST['embed_html'] ?? $row['embed_html']) ?></textarea>
    <div class="help">When this is filled in, the title/snippet/link above are ignored on the homepage — the embed is shown as-is.</div>
  </div>
  <div class="field" style="max-width:160px;">
    <label for="sort_order">Sort order</label>
    <input type="number" id="sort_order" name="sort_order" value="<?= (int)($_POST['sort_order'] ?? $row['sort_order']) ?>">
  </div>
  <div style="margin-top:24px;">
    <button type="submit" class="btn"><?= $id ? 'Save changes' : 'Add post' ?></button>
    <a href="posts.php" class="btn btn-ghost">Cancel</a>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
