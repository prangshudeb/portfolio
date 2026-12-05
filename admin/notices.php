<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $bodies = $_POST['notice'] ?? [];
    $nonBlankCount = count(array_filter(array_map('trim', $bodies), fn($b) => $b !== ''));
    $currentCount = (int)$pdo->query('SELECT COUNT(*) c FROM notices')->fetch()['c'];

    if (!is_superadmin() && $nonBlankCount < $currentCount) {
        flash_set('Removing lines is restricted to super admins. You can still add new lines or edit existing text.', 'error');
        redirect('notices.php');
    }

    $pdo->beginTransaction();
    $pdo->exec('DELETE FROM notices');
    $stmt = $pdo->prepare('INSERT INTO notices (body, sort_order) VALUES (?, ?)');
    $i = 0;
    foreach ($bodies as $b) {
        $b = trim($b);
        if ($b === '') continue;
        $stmt->execute([$b, $i++]);
    }
    $pdo->commit();
    log_activity('updated', 'notices');
    flash_set('Key Highlights list updated.');
    redirect('notices.php');
}

$rows = $pdo->query('SELECT body FROM notices ORDER BY sort_order ASC, id ASC')->fetchAll();
if (empty($rows)) $rows = [['body' => '']];

$pageTitle = 'Key Achievements & Highlights';
$pageSub = 'The numbered "gazette" list. Add, remove or reorder lines, then save — this rewrites the whole list.';
require __DIR__ . '/includes/header.php';
$canRemove = is_superadmin();
?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <?php if (!$canRemove): ?>
    <p class="help" style="margin-bottom:14px;">Removing lines is restricted to super admins — you can add new lines or edit existing text.</p>
  <?php endif; ?>
  <div id="noticesContainer">
    <?php foreach ($rows as $i => $r): ?>
      <div class="field" style="display:flex; gap:10px; align-items:flex-start;">
        <textarea name="notice[]" rows="2" style="flex:1;"><?= e($r['body']) ?></textarea>
        <?php if ($canRemove): ?><button type="button" class="btn btn-danger btn-sm remove-notice" style="margin-top:2px;">Remove</button><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <button type="button" class="btn btn-ghost btn-sm" id="addNoticeBtn">+ Add line</button>
  <div style="margin-top:24px;">
    <button type="submit" class="btn">Save list</button>
  </div>
</form>

<script>
const CAN_REMOVE = <?= $canRemove ? 'true' : 'false' ?>;
document.getElementById('addNoticeBtn').addEventListener('click', () => {
  const wrap = document.createElement('div');
  wrap.className = 'field';
  wrap.style.cssText = 'display:flex; gap:10px; align-items:flex-start;';
  wrap.innerHTML = '<textarea name="notice[]" rows="2" style="flex:1;"></textarea>' +
    (CAN_REMOVE ? '<button type="button" class="btn btn-danger btn-sm remove-notice" style="margin-top:2px;">Remove</button>' : '');
  document.getElementById('noticesContainer').appendChild(wrap);
});
document.getElementById('noticesContainer').addEventListener('click', (e) => {
  if (e.target.classList.contains('remove-notice')) {
    if (confirm('Remove this line? This takes effect when you save.')) e.target.closest('.field').remove();
  }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
