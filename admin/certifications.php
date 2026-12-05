<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();

// ---- delete ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_superadmin();
    verify_csrf();
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare('SELECT * FROM certifications WHERE id = ?');
    $stmt->execute([$id]);
    $cert = $stmt->fetch();
    if ($cert) {
        delete_uploaded_file($cert['cert_image']);
        delete_uploaded_file($cert['cert_pdf']);
        $items = $pdo->prepare('SELECT cert_image, cert_pdf FROM cert_items WHERE certification_id = ?');
        $items->execute([$id]);
        foreach ($items->fetchAll() as $it) {
            delete_uploaded_file($it['cert_image']);
            delete_uploaded_file($it['cert_pdf']);
        }
        $pdo->prepare('DELETE FROM certifications WHERE id = ?')->execute([$id]); // cert_items cascade
        log_activity('deleted', 'certification', $cert['title']);
        flash_set('Certification deleted.');
    }
    redirect('certifications.php');
}

$certs = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM cert_items i WHERE i.certification_id = c.id) AS item_count
     FROM certifications c ORDER BY c.sort_order ASC, c.id ASC'
)->fetchAll();

$pageTitle = 'Certifications';
$pageSub = 'Single certificates and multi-course bundles shown in the Certifications grid.';
require __DIR__ . '/includes/header.php';
?>
<script>document.getElementById('admin-header-actions').innerHTML =
  '<a href="certification_edit.php" class="btn">+ Add Certification</a>';</script>

<?php if (empty($certs)): ?>
  <div class="card empty-state">No certifications yet. <a href="certification_edit.php">Add the first one →</a></div>
<?php else: ?>
<table class="list">
  <tr><th>Title</th><th>Issuer</th><th>Year</th><th>Type</th><th>Order</th><th></th></tr>
  <?php foreach ($certs as $c): ?>
    <tr>
      <td><b><?= e($c['title']) ?></b><?php if ($c['highlight']): ?> <span class="badge badge-bundle">highlight</span><?php endif; ?></td>
      <td><?= e($c['issuer']) ?></td>
      <td><?= e($c['year']) ?></td>
      <td><?php if ($c['is_bundle']): ?><span class="badge badge-bundle"><?= (int)$c['item_count'] ?> courses</span><?php else: ?><span class="muted">Single</span><?php endif; ?></td>
      <td><?= (int)$c['sort_order'] ?></td>
      <td class="actions">
        <a href="certification_edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
        <?php if (is_superadmin()): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this certification and its files? This cannot be undone.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
