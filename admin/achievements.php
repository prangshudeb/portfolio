<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_superadmin();
    verify_csrf();
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare('SELECT * FROM achievement_slides WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        delete_uploaded_file($row['cert_image']);
        delete_uploaded_file($row['cert_pdf']);
        $pdo->prepare('DELETE FROM achievement_slides WHERE id = ?')->execute([$id]);
        log_activity('deleted', 'achievement_slide', $row['title']);
        flash_set('Achievement slide deleted.');
    }
    redirect('achievements.php');
}

$rows = $pdo->query('SELECT * FROM achievement_slides ORDER BY sort_order ASC, id ASC')->fetchAll();

$pageTitle = 'Special Achievements';
$pageSub = 'Slides in the homepage banner. They display side by side with prev/next navigation and dots.';
require __DIR__ . '/includes/header.php';
?>
<script>document.getElementById('admin-header-actions').innerHTML =
  '<a href="achievement_edit.php" class="btn">+ Add Slide</a>';</script>

<?php if (empty($rows)): ?>
  <div class="card empty-state">No achievement slides yet. <a href="achievement_edit.php">Add the first one →</a></div>
<?php else: ?>
<table class="list">
  <tr><th>Title</th><th>Sub-heading</th><th>Button</th><th>Order</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= e($r['title']) ?></b></td>
      <td><?= e($r['sub_heading']) ?></td>
      <td><span class="badge <?= $r['button_type'] === 'modal' ? 'badge-bundle' : 'badge-closed' ?>"><?= e($r['button_type']) ?></span> <?= e($r['button_text']) ?></td>
      <td><?= (int)$r['sort_order'] ?></td>
      <td class="actions">
        <a href="achievement_edit.php?id=<?= (int)$r['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
        <?php if (is_superadmin()): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this slide?');">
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
