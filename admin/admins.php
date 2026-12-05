<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/activity.php';
require_superadmin();

$pdo = db();
$me = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $id = (int)$_POST['id'];

    if ($id === (int)$me['id']) {
        flash_set('You can\'t delete your own account while logged in as it.', 'error');
        redirect('admins.php');
    }

    $stmt = $pdo->prepare('SELECT username, role FROM admin_users WHERE id = ?');
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if ($target && $target['role'] === 'superadmin') {
        $remaining = $pdo->query("SELECT COUNT(*) c FROM admin_users WHERE role = 'superadmin'")->fetch()['c'];
        if ((int)$remaining <= 1) {
            flash_set('Can\'t delete the last remaining super admin — promote another account first.', 'error');
            redirect('admins.php');
        }
    }

    if ($target) {
        $pdo->prepare('DELETE FROM admin_users WHERE id = ?')->execute([$id]);
        log_activity('deleted', 'admin_account', $target['username']);
        flash_set('Admin account deleted.');
    }
    redirect('admins.php');
}

$admins = $pdo->query('SELECT id, username, role, last_login_at, created_at FROM admin_users ORDER BY role DESC, username ASC')->fetchAll();

$pageTitle = 'Manage Admins';
$pageSub = 'Super admins have full access, including deleting content and managing other admins. Regular admins can create, view, and update — never delete.';
require __DIR__ . '/includes/header.php';
?>
<script>document.getElementById('admin-header-actions').innerHTML =
  '<a href="admin_edit.php" class="btn">+ Add Admin</a>';</script>

<table class="list">
  <tr><th>Username</th><th>Role</th><th>Last login</th><th>Added</th><th></th></tr>
  <?php foreach ($admins as $a): ?>
    <tr>
      <td><b><?= e($a['username']) ?></b><?php if ((int)$a['id'] === (int)$me['id']): ?> <span class="muted">(you)</span><?php endif; ?></td>
      <td><span class="badge <?= $a['role'] === 'superadmin' ? 'badge-bundle' : 'badge-closed' ?>"><?= e($a['role']) ?></span></td>
      <td class="muted"><?= $a['last_login_at'] ? e(date('d M Y, g:i a', strtotime($a['last_login_at']))) : 'Never' ?></td>
      <td class="muted"><?= e(date('d M Y', strtotime($a['created_at']))) ?></td>
      <td class="actions">
        <a href="admin_view.php?id=<?= (int)$a['id'] ?>" class="btn btn-ghost btn-sm">View</a>
        <a href="admin_edit.php?id=<?= (int)$a['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
        <?php if ((int)$a['id'] !== (int)$me['id']): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this admin account? This cannot be undone.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php require __DIR__ . '/includes/footer.php'; ?>
