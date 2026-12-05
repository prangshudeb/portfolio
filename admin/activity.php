<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

const ACTIVITY_PER_PAGE = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$filterUser = trim($_GET['user'] ?? '');
$filterUser = $filterUser !== '' ? $filterUser : null;

$result = get_activity_page($page, ACTIVITY_PER_PAGE, $filterUser);
$rows = $result['rows'];
$total = $result['total'];
$totalPages = max(1, (int)ceil($total / ACTIVITY_PER_PAGE));
$page = min($page, $totalPages);

$usernames = get_activity_log_usernames();

$entityLabels = [
    'certification' => 'certification', 'education' => 'education entry', 'experience' => 'service record entry',
    'achievement_slide' => 'achievement slide', 'post' => 'post', 'admin_account' => 'admin account',
    'settings' => 'site settings', 'notices' => 'key highlights list', 'hero_stats' => 'hero stats', 'posts_rss' => 'Latest Posts feed',
];

$pageTitle = 'Activity Log';
$pageSub = $filterUser ? "Every logged action by $filterUser." : 'Every create/update/delete action across the whole admin panel.';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
  <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
    <div class="field" style="margin-bottom:0; min-width:200px;">
      <label for="user">Filter by admin</label>
      <select id="user" name="user" onchange="this.form.submit()">
        <option value="">All admins</option>
        <?php foreach ($usernames as $u): ?>
          <option value="<?= e($u) ?>" <?= $filterUser === $u ? 'selected' : '' ?>><?= e($u) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($filterUser): ?>
      <a href="activity.php" class="btn btn-ghost btn-sm">Clear filter</a>
    <?php endif; ?>
  </form>
</div>

<?php if (empty($rows)): ?>
  <div class="card empty-state">No activity logged<?= $filterUser ? ' for ' . e($filterUser) : '' ?> yet.</div>
<?php else: ?>
<div class="card">
  <table class="list">
    <tr><th>When</th><th>Who</th><th>What</th></tr>
    <?php foreach ($rows as $a):
      $entityLabel = $entityLabels[$a['entity']] ?? $a['entity'];
    ?>
      <tr>
        <td class="muted" style="white-space:nowrap;"><?= e(date('d M Y, g:i a', strtotime($a['created_at']))) ?></td>
        <td><b><?= e($a['admin_username']) ?></b></td>
        <td><?= e($a['action']) ?> <?= e($entityLabel) ?><?= $a['entity_label'] ? ' — "' . e($a['entity_label']) . '"' : '' ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <?php if ($totalPages > 1): ?>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px;">
      <?php
        $baseParams = $filterUser ? ['user' => $filterUser] : [];
        $prevUrl = 'activity.php?' . http_build_query(array_merge($baseParams, ['page' => max(1, $page - 1)]));
        $nextUrl = 'activity.php?' . http_build_query(array_merge($baseParams, ['page' => min($totalPages, $page + 1)]));
      ?>
      <a href="<?= e($prevUrl) ?>" class="btn btn-ghost btn-sm" <?= $page <= 1 ? 'style="pointer-events:none; opacity:0.4;"' : '' ?>>← Prev</a>
      <span class="muted">Page <?= $page ?> of <?= $totalPages ?> · <?= (int)$total ?> total</span>
      <a href="<?= e($nextUrl) ?>" class="btn btn-ghost btn-sm" <?= $page >= $totalPages ? 'style="pointer-events:none; opacity:0.4;"' : '' ?>>Next →</a>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
