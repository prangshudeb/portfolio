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
    $stmt = $pdo->prepare('SELECT * FROM experience WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        delete_uploaded_file($row['letter_image']);
        delete_uploaded_file($row['letter_pdf']);
        $pdo->prepare('DELETE FROM experience WHERE id = ?')->execute([$id]);
        log_activity('deleted', 'experience', $row['title']);
        flash_set('Service record entry deleted.');
    }
    redirect('experience.php');
}

$rows = $pdo->query('SELECT * FROM experience ORDER BY sort_order ASC, id ASC')->fetchAll();

$pageTitle = 'Service Record — Experience';
$pageSub = 'Entries shown in the File Movement Register / experience-letter section.';
require __DIR__ . '/includes/header.php';
?>
<script>document.getElementById('admin-header-actions').innerHTML =
  '<a href="experience_edit.php" class="btn">+ Add Entry</a>';</script>

<?php if (empty($rows)): ?>
  <div class="card empty-state">No service record entries yet. <a href="experience_edit.php">Add the first one →</a></div>
<?php else: ?>
<table class="list">
  <tr><th>Title</th><th>Organisation</th><th>Period</th><th>Status</th><th>Order</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= e($r['title']) ?></b></td>
      <td><?= e($r['org']) ?></td>
      <td><?= e($r['period']) ?></td>
      <td><span class="badge <?= $r['status'] === 'Active' ? 'badge-active' : 'badge-closed' ?>"><?= e($r['status']) ?></span></td>
      <td><?= (int)$r['sort_order'] ?></td>
      <td class="actions">
        <a href="experience_edit.php?id=<?= (int)$r['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
        <?php if (is_superadmin()): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this entry and its files?');">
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
