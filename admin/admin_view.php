<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/activity.php';
require_superadmin();

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM admin_users WHERE id = ?');
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) { flash_set('Admin not found.', 'error'); redirect('admins.php'); }

const MONITOR_PER_PAGE = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$result = get_activity_page($page, MONITOR_PER_PAGE, $target['username']);
$rows = $result['rows'];
$total = $result['total'];
$totalPages = max(1, (int)ceil($total / MONITOR_PER_PAGE));
$page = min($page, $totalPages);

$entityLabels = [
    'certification' => 'certification', 'education' => 'education entry', 'experience' => 'service record entry',
    'achievement_slide' => 'achievement slide', 'post' => 'post', 'admin_account' => 'admin account',
    'settings' => 'site settings', 'notices' => 'key highlights list', 'hero_stats' => 'hero stats',
    'posts_rss' => 'Latest Posts feed', 'own_profile' => 'own profile',
];

$actionCounts = $pdo->prepare(
    "SELECT action, COUNT(*) c FROM activity_log WHERE admin_username = ? GROUP BY action"
);
$actionCounts->execute([$target['username']]);
$actionSummary = ['created' => 0, 'updated' => 0, 'deleted' => 0];
foreach ($actionCounts->fetchAll() as $r) {
    $actionSummary[$r['action']] = (int)$r['c'];
}

$pageTitle = 'Admin: ' . $target['username'];
$pageSub = 'Profile details and full activity history for this admin account.';
require __DIR__ . '/includes/header.php';
?>
<script>document.getElementById('admin-header-actions').innerHTML =
  '<a href="admin_edit.php?id=<?= (int)$target['id'] ?>" class="btn btn-ghost">Edit Account</a>';</script>

<div class="card">
  <div class="avatar-upload-row" style="margin-bottom:20px;">
    <img src="<?= e(admin_avatar_url($target)) ?>" alt="" style="width:64px; height:64px;">
    <div>
      <div style="font-family:Georgia, serif; font-size:17px; color:var(--navy);"><?= e(admin_display_name($target)) ?></div>
      <span class="badge <?= $target['role'] === 'superadmin' ? 'badge-bundle' : 'badge-closed' ?>"><?= e($target['role']) ?></span>
    </div>
  </div>
  <table class="list">
    <tr><th>Username</th><td><?= e($target['username']) ?></td></tr>
    <tr><th>Display name</th><td><?= $target['display_name'] ? e($target['display_name']) : '<span class="muted">Not set</span>' ?></td></tr>
    <tr><th>Email</th><td><?= $target['email'] ? e($target['email']) : '<span class="muted">Not set</span>' ?></td></tr>
    <tr><th>Phone</th><td><?= !empty($target['phone']) ? e($target['phone']) : '<span class="muted">Not set</span>' ?></td></tr>
    <tr><th>Sex</th><td><?= !empty($target['sex']) ? e($target['sex']) : '<span class="muted">Not set</span>' ?></td></tr>
    <tr><th>Role</th><td><span class="badge <?= $target['role'] === 'superadmin' ? 'badge-bundle' : 'badge-closed' ?>"><?= e($target['role']) ?></span></td></tr>
    <tr><th>Member since</th><td><?= e(date('d M Y', strtotime($target['created_at']))) ?></td></tr>
    <tr><th>Last login</th><td><?= $target['last_login_at'] ? e(date('d M Y, g:i a', strtotime($target['last_login_at']))) : '<span class="muted">Never logged in</span>' ?></td></tr>
  </table>
</div>

<div class="card">
  <h3 style="margin-top:0;">Activity Summary</h3>
  <div style="display:flex; gap:24px; flex-wrap:wrap;">
    <div><div class="muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Created</div><div style="font-size:20px; font-weight:800; color:var(--navy);"><?= $actionSummary['created'] ?></div></div>
    <div><div class="muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Updated</div><div style="font-size:20px; font-weight:800; color:var(--navy);"><?= $actionSummary['updated'] ?></div></div>
    <div><div class="muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Deleted</div><div style="font-size:20px; font-weight:800; color:var(--navy);"><?= $actionSummary['deleted'] ?></div></div>
    <div><div class="muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Total logged</div><div style="font-size:20px; font-weight:800; color:var(--seal);"><?= (int)$total ?></div></div>
  </div>
</div>

<div class="card">
  <h3 style="margin-top:0;">Full Activity History</h3>
  <?php if (empty($rows)): ?>
    <p class="muted">Nothing logged for this account yet.</p>
  <?php else: ?>
    <table class="list">
      <tr><th>When</th><th>What</th></tr>
      <?php foreach ($rows as $a):
        $entityLabel = $entityLabels[$a['entity']] ?? $a['entity'];
      ?>
        <tr>
          <td class="muted" style="white-space:nowrap;"><?= e(date('d M Y, g:i a', strtotime($a['created_at']))) ?></td>
          <td><?= e($a['action']) ?> <?= e($entityLabel) ?><?= $a['entity_label'] ? ' — "' . e($a['entity_label']) . '"' : '' ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <?php if ($totalPages > 1): ?>
      <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px;">
        <?php
          $prevUrl = 'admin_view.php?' . http_build_query(['id' => $id, 'page' => max(1, $page - 1)]);
          $nextUrl = 'admin_view.php?' . http_build_query(['id' => $id, 'page' => min($totalPages, $page + 1)]);
        ?>
        <a href="<?= e($prevUrl) ?>" class="btn btn-ghost btn-sm" <?= $page <= 1 ? 'style="pointer-events:none; opacity:0.4;"' : '' ?>>← Prev</a>
        <span class="muted">Page <?= $page ?> of <?= $totalPages ?></span>
        <a href="<?= e($nextUrl) ?>" class="btn btn-ghost btn-sm" <?= $page >= $totalPages ? 'style="pointer-events:none; opacity:0.4;"' : '' ?>>Next →</a>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<a href="admins.php" class="btn btn-ghost">← Back to Manage Admins</a>

<?php require __DIR__ . '/includes/footer.php'; ?>
