<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/track.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();
$counts = [
    'Certifications' => $pdo->query('SELECT COUNT(*) c FROM certifications')->fetch()['c'],
    'Bundled courses' => $pdo->query('SELECT COUNT(*) c FROM cert_items')->fetch()['c'],
    'Education entries' => $pdo->query('SELECT COUNT(*) c FROM education')->fetch()['c'],
    'Service record entries' => $pdo->query('SELECT COUNT(*) c FROM experience')->fetch()['c'],
    'Special Achievement slides' => $pdo->query('SELECT COUNT(*) c FROM achievement_slides')->fetch()['c'],
    'Key highlight notices' => $pdo->query('SELECT COUNT(*) c FROM notices')->fetch()['c'],
    'Posts' => $pdo->query('SELECT COUNT(*) c FROM posts')->fetch()['c'],
];
if (is_superadmin()) {
    $counts['Admin accounts'] = $pdo->query('SELECT COUNT(*) c FROM admin_users')->fetch()['c'];
}

$visits       = get_time_series_counts('page_visits');
$visitsYearly = get_full_year_monthly_visits();
$cvDl         = get_time_series_counts('downloads', null, 'cv');
$certDl       = get_time_series_counts('downloads', null, 'certificate');
$srDl         = get_time_series_counts('downloads', null, 'service_record');

$cvDelta   = get_month_over_month_delta('downloads', 'cv');
$certDelta = get_month_over_month_delta('downloads', 'certificate');
$srDelta   = get_month_over_month_delta('downloads', 'service_record');

const BREAKDOWN_PER_PAGE = 5;
$certPage = max(1, (int)($_GET['cert_page'] ?? 1));
$srPage   = max(1, (int)($_GET['sr_page'] ?? 1));

$certTotalItems = count_download_breakdown_items('certificate');
$srTotalItems   = count_download_breakdown_items('service_record');
$certBreakdown  = get_download_breakdown('certificate', $certPage, BREAKDOWN_PER_PAGE);
$srBreakdown    = get_download_breakdown('service_record', $srPage, BREAKDOWN_PER_PAGE);

$browserBreakdown = get_browser_breakdown();
$uploadsSize = get_uploads_dir_size();
$brokenFiles = get_broken_file_references();
$recentActivity = get_recent_activity(5);

$rssUrl = get_setting('posts_rss_url');
$rssLastRun = get_setting('posts_rss_last_run');
$rssLastAdded = get_setting('posts_rss_last_added');
$rssLastStatus = get_setting('posts_rss_last_status');

$pageTitle = 'Dashboard Overview';
$pageSub = 'Get a complete overview of Service Records, Certifications, Visitors, and Downloads at a glance.';
require __DIR__ . '/includes/header.php';

function dash_icon(string $name): string {
    $icons = [
        'briefcase'   => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/>',
        'certificate' => '<circle cx="12" cy="8" r="6"/><path d="M9 13.5 7 22l5-3 5 3-2-8.5"/>',
        'eye'         => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/>',
        'download'    => '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 19h16"/>',
        'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
        'graduation'  => '<path d="M2 8l10-5 10 5-10 5-10-5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/>',
        'star'        => '<path d="M12 2l3 6.5 7 .8-5.2 4.7 1.4 6.9L12 17.6 5.8 21l1.4-6.9L2 9.3l7-.8z"/>',
        'document'    => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v5h5"/>',
        'person'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/>',
        'gear'        => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>',
        'list'        => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
        'rss'         => '<path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1.5"/>',
    ];
    return $icons[$name] ?? $icons['document'];
}
function dash_icon_box(string $name): string {
    return '<div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . dash_icon($name) . '</svg></div>';
}
function activity_icon_for(string $entity): string {
    $map = [
        'certification' => 'certificate', 'education' => 'graduation', 'experience' => 'briefcase',
        'achievement_slide' => 'star', 'post' => 'document', 'posts_rss' => 'rss',
        'admin_account' => 'person', 'own_profile' => 'person', 'settings' => 'gear', 'notices' => 'list',
    ];
    return $map[$entity] ?? 'document';
}
function relative_time(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) { $m = (int)floor($diff / 60); return "$m min ago"; }
    if ($diff < 86400) { $h = (int)floor($diff / 3600); return $h . ' hour' . ($h > 1 ? 's' : '') . ' ago'; }
    if ($diff < 172800) return 'yesterday';
    if ($diff < 604800) { $d = (int)floor($diff / 86400); return "$d days ago"; }
    return date('d M Y', strtotime($datetime));
}
function render_trend(?float $delta): string {
    if ($delta === null) return '';
    $up = $delta >= 0;
    $color = $up ? 'var(--ok, #1E7A3E)' : 'var(--err, #A32638)';
    return '<span style="font-size:11.5px; font-weight:700; color:' . $color . '; margin-left:8px;">' . ($up ? '▲ +' : '▼ ') . $delta . '% vs last month</span>';
}

/** Total / last-3-months / last-3-years card — horizontal bar style. */
function render_analytics_card(string $title, array $series, ?float $delta, string $exportType): void {
    $maxMonthly = max(array_map(fn($r) => (int)$r['c'], $series['monthly']) ?: [1]) ?: 1;
    $maxYearly  = max(array_map(fn($r) => (int)$r['c'], $series['yearly']) ?: [1]) ?: 1;
    ?>
    <div class="card">
      <h3 style="margin-top:0; display:flex; justify-content:space-between; align-items:baseline; flex-wrap:wrap; gap:6px;">
        <span><?= e($title) ?><?= render_trend($delta) ?></span>
        <span style="font-size:20px; font-weight:800; color:var(--seal);"><?= (int)$series['total'] ?></span>
      </h3>
      <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:10px;">
        <div style="font-size:10px; text-transform:uppercase; letter-spacing:0.06em; color:#B0AB9A; font-weight:700;">Total (all-time) shown above</div>
        <a href="export.php?type=<?= e($exportType) ?>" class="btn btn-ghost btn-sm" style="padding:3px 9px; font-size:11px;">⬇ CSV</a>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;">
        <div>
          <div style="text-transform:uppercase; font-size:11px; font-weight:700; margin-bottom:8px; color:#9A9583;">Last 3 months</div>
          <?php if (empty($series['monthly'])): ?><p class="muted">No data yet.</p><?php else: foreach ($series['monthly'] as $row): ?>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:5px;">
              <div style="width:56px; font-family:monospace; font-size:11.5px; color:#6B6656;"><?= e($row['ym']) ?></div>
              <div style="flex:1; background:#F0EDE4; border-radius:3px; overflow:hidden;"><div style="height:14px; background:var(--gold); width:<?= max(4, round(((int)$row['c'] / $maxMonthly) * 100)) ?>%;"></div></div>
              <div style="width:28px; text-align:right; font-size:12px; font-weight:700;"><?= (int)$row['c'] ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
        <div>
          <div style="text-transform:uppercase; font-size:11px; font-weight:700; margin-bottom:8px; color:#9A9583;">Last 3 years</div>
          <?php if (empty($series['yearly'])): ?><p class="muted">No data yet.</p><?php else: foreach ($series['yearly'] as $row): ?>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:5px;">
              <div style="width:40px; font-family:monospace; font-size:11.5px; color:#6B6656;"><?= e($row['yr']) ?></div>
              <div style="flex:1; background:#F0EDE4; border-radius:3px; overflow:hidden;"><div style="height:14px; background:var(--seal); width:<?= max(4, round(((int)$row['c'] / $maxYearly) * 100)) ?>%;"></div></div>
              <div style="width:28px; text-align:right; font-size:12px; font-weight:700;"><?= (int)$row['c'] ?></div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
    <?php
}

function render_breakdown_table(string $title, array $rows, int $totalItems, int $currentPage, string $pageParam): void {
    $totalPages = max(1, (int)ceil($totalItems / BREAKDOWN_PER_PAGE));
    ?>
    <div class="card">
      <h3 style="margin-top:0;"><?= e($title) ?> <span class="muted" style="font-weight:400; text-transform:none; font-size:12px;">(<?= (int)$totalItems ?> item<?= $totalItems === 1 ? '' : 's' ?> total)</span></h3>
      <?php if (empty($rows)): ?>
        <p class="muted">No downloads logged yet.</p>
      <?php else: ?>
      <table class="list">
        <tr><th>Item</th><th>Downloads</th><th>Last downloaded</th></tr>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e($r['ref_label']) ?></td><td><b><?= (int)$r['c'] ?></b></td><td class="muted"><?= e(date('d M Y, g:i a', strtotime($r['last_at']))) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <?php if ($totalPages > 1):
        $prevUrl = 'index.php?' . http_build_query(array_merge($_GET, [$pageParam => max(1, $currentPage - 1)]));
        $nextUrl = 'index.php?' . http_build_query(array_merge($_GET, [$pageParam => min($totalPages, $currentPage + 1)]));
      ?>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px;">
          <a href="<?= e($prevUrl) ?>" class="btn btn-ghost btn-sm" <?= $currentPage <= 1 ? 'style="pointer-events:none; opacity:0.4;"' : '' ?>>← Prev</a>
          <span class="muted">Page <?= $currentPage ?> of <?= $totalPages ?></span>
          <a href="<?= e($nextUrl) ?>" class="btn btn-ghost btn-sm" <?= $currentPage >= $totalPages ? 'style="pointer-events:none; opacity:0.4;"' : '' ?>>Next →</a>
        </div>
      <?php endif; endif; ?>
    </div>
    <?php
}

$entityLabels = [
    'certification' => 'certification', 'education' => 'education entry', 'experience' => 'service record entry',
    'achievement_slide' => 'achievement slide', 'post' => 'post', 'admin_account' => 'admin account',
    'settings' => 'site settings', 'notices' => 'key highlights list', 'posts_rss' => 'Latest Posts feed', 'own_profile' => 'own profile',
];
?>

<div class="stat-cards-row">
  <div class="stat-card"><?= dash_icon_box('briefcase') ?><div class="stat-label">Total Service Records</div><div class="stat-value"><?= (int)$counts['Service record entries'] ?></div></div>
  <div class="stat-card"><?= dash_icon_box('certificate') ?><div class="stat-label">Total Certifications</div><div class="stat-value"><?= (int)$counts['Certifications'] ?></div></div>
  <div class="stat-card"><?= dash_icon_box('eye') ?><div class="stat-label">Total Page Visitors</div><div class="stat-value"><?= (int)$visits['total'] ?></div></div>
  <div class="stat-card"><?= dash_icon_box('download') ?><div class="stat-label">CV Downloads</div><div class="stat-value"><?= (int)$cvDl['total'] ?> <span style="font-size:13px; font-weight:600; color:var(--ink-soft);">Downloaded</span></div></div>
</div>

<div class="two-col-row">
  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
      <h3 style="margin:0;">Page Visitors Overview</h3>
      <span class="muted" style="font-size:11.5px; font-family:monospace;">Last 12 months</span>
    </div>
    <?php $maxYr = max(array_map(fn($r) => $r['c'], $visitsYearly) ?: [1]) ?: 1; ?>
    <div style="display:flex; align-items:flex-end; gap:8px; height:180px; padding:10px 4px 0;">
      <?php foreach ($visitsYearly as $m): $h = max(4, round(($m['c'] / $maxYr) * 100)); ?>
        <div style="flex:1; display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
          <div style="font-size:11px; font-weight:700; color:var(--navy); margin-bottom:6px;"><?= (int)$m['c'] ?></div>
          <div style="width:100%; max-width:34px; border-radius:5px 5px 0 0; height:<?= $h ?>%; background:linear-gradient(180deg, #EFE6D0 0%, #B08D3F 55%, #12233F 100%);"></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex; gap:8px; border-top:1px solid var(--line); padding-top:8px; margin-top:2px;">
      <?php foreach ($visitsYearly as $m): ?><div style="flex:1; text-align:center; font-size:11px; color:#9A9583; font-weight:600;"><?= e($m['label']) ?></div><?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0; display:flex; align-items:center; gap:8px;">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="var(--navy)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= dash_icon('clock') ?></svg> Recent Activity
    </h3>
    <?php if (empty($recentActivity)): ?><p class="muted">Nothing logged yet.</p><?php else: foreach ($recentActivity as $a):
        $entityLabel = $entityLabels[$a['entity']] ?? $a['entity']; ?>
      <div class="activity-row">
        <div class="activity-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= dash_icon(activity_icon_for($a['entity'])) ?></svg></div>
        <div>
          <div class="activity-title"><?= e(ucfirst($a['action'])) ?> <?= e($entityLabel) ?><?= $a['entity_label'] ? ' — "' . e($a['entity_label']) . '"' : '' ?> <span class="muted" style="font-weight:400;">by <?= e($a['admin_username']) ?></span></div>
          <div class="activity-time"><?= e(relative_time($a['created_at'])) ?></div>
        </div>
      </div>
    <?php endforeach; endif; ?>
    <a href="activity.php" class="view-all-btn">View All Activities →</a>
  </div>
</div>

<div class="two-col-row">
  <?php render_analytics_card('CV Downloads', $cvDl, $cvDelta, 'cv'); ?>
  <?php render_analytics_card('Certificate Downloads', $certDl, $certDelta, 'certificate'); ?>
</div>

<div class="two-col-row">
  <?php render_analytics_card('Service Record Downloads', $srDl, $srDelta, 'service_record'); ?>
  <div class="card">
    <h3 style="margin-top:0;">Browser / Device Breakdown</h3>
    <p class="help" style="margin-top:-4px; margin-bottom:12px;">Estimated from visitor browser strings — a rough guide, not exact analytics.</p>
    <?php if (empty($browserBreakdown)): ?><p class="muted">No visits logged yet.</p><?php else:
      $donutColors = ['#12233F', '#A32638', '#B08D3F', '#4A6390', '#7E1C2A', '#8C97AC'];
      $parts = []; $cursor = 0;
      foreach ($browserBreakdown as $i => $b) { $start = $cursor; $cursor += $b['pct']; $parts[] = $donutColors[$i % 6] . ' ' . $start . '% ' . min(100, $cursor) . '%'; }
    ?>
      <div style="display:flex; align-items:center; gap:24px; flex-wrap:wrap;">
        <div style="position:relative; width:150px; height:150px; border-radius:50%; flex-shrink:0; background:conic-gradient(<?= implode(', ', $parts) ?>);">
          <div style="position:absolute; inset:22px; background:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-direction:column;">
            <div style="font-size:18px; font-weight:800; color:var(--navy);"><?= array_sum(array_column($browserBreakdown, 'count')) ?></div>
            <div class="muted" style="font-size:10px; text-transform:uppercase;">Visits</div>
          </div>
        </div>
        <div style="flex:1; min-width:140px;">
          <?php foreach ($browserBreakdown as $i => $b): ?>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:7px;">
              <span style="width:10px; height:10px; border-radius:3px; background:<?= $donutColors[$i % 6] ?>; flex-shrink:0;"></span>
              <span style="font-size:12.5px; flex:1;"><?= e($b['label']) ?></span>
              <span style="font-size:12px; font-weight:700;"><?= $b['pct'] ?>%</span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="two-col-row">
  <?php render_breakdown_table('Certificate Downloads — by item', $certBreakdown, $certTotalItems, $certPage, 'cert_page'); ?>
  <?php render_breakdown_table('Service Record Downloads — by item', $srBreakdown, $srTotalItems, $srPage, 'sr_page'); ?>
</div>

<div class="card">
  <h3 style="margin-top:0;">Storage &amp; Feed Status</h3>
  <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;">
    <div>
      <div class="muted" style="text-transform:uppercase; font-size:11px; font-weight:700; margin-bottom:4px;">Uploads folder size</div>
      <div style="font-size:20px; font-weight:800; color:var(--navy);"><?= e(human_filesize($uploadsSize)) ?></div>
    </div>
    <div>
      <div class="muted" style="text-transform:uppercase; font-size:11px; font-weight:700; margin-bottom:4px;">Latest Posts RSS feed</div>
      <?php if (!$rssUrl): ?><p class="muted" style="margin:0;">No feed configured — see <a href="settings.php">Settings</a>.</p>
      <?php elseif (!$rssLastRun): ?><p class="muted" style="margin:0;">Feed configured, never fetched yet — see <a href="posts.php">Latest Posts</a>.</p>
      <?php else: ?>
        <p style="margin:0; font-size:13.5px;">Last run: <?= e(date('d M Y, g:i a', strtotime($rssLastRun))) ?><br>
          <?php if (strpos((string)$rssLastStatus, 'error') === 0): ?><span style="color:var(--err);">Failed — <?= e($rssLastStatus) ?></span>
          <?php else: ?><span style="color:var(--ok);">OK</span> — added <?= (int)$rssLastAdded ?> new post(s)<?php endif; ?></p>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card">
  <h3 style="margin-top:0;">⚠ File Check <span class="muted" style="font-weight:400; text-transform:none; font-size:12px;">(<?= count($brokenFiles) ?> issue<?= count($brokenFiles) === 1 ? '' : 's' ?>)</span></h3>
  <?php if (empty($brokenFiles)): ?>
    <p style="margin:0; color:var(--ok); font-size:13.5px;">✓ Every certificate, education, service record, and achievement file referenced in the database exists on disk.</p>
  <?php else: ?>
    <p class="help" style="margin-top:-4px;">These records point to a file that isn't where the database expects it. Re-upload the file on the relevant edit page to fix.</p>
    <table class="list">
      <tr><th>Section</th><th>Item</th><th>Missing</th><th>Expected path</th></tr>
      <?php foreach ($brokenFiles as $b): ?>
        <tr><td><?= e($b['entity']) ?></td><td><?= e($b['label']) ?></td><td><?= e($b['field']) ?></td><td class="muted" style="font-family:monospace; font-size:11.5px;"><?= e($b['path']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <table class="list">
    <tr><th>Section</th><th>Count</th><th></th></tr>
    <?php $links = ['Certifications' => 'certifications.php', 'Bundled courses' => 'certifications.php', 'Education entries' => 'education.php',
        'Service record entries' => 'experience.php', 'Special Achievement slides' => 'achievements.php', 'Key highlight notices' => 'notices.php',
        'Posts' => 'posts.php', 'Admin accounts' => 'admins.php']; ?>
    <?php foreach ($counts as $label => $c): ?>
      <tr><td><?= e($label) ?></td><td><?= (int)$c ?></td><td class="actions"><a href="<?= e($links[$label]) ?>" class="btn btn-ghost btn-sm">Manage →</a></td></tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="card">
  <p style="margin-top:0;"><b>Quick tips</b></p>
  <ul style="font-size:13.5px; color:var(--ink-soft); line-height:1.7;">
    <li>Changes here go live on the site immediately — there's no separate "publish" step.</li>
    <li>Uploaded images/PDFs are stored under <code>/uploads</code>. Deleting a record also deletes its files.</li>
    <li>Visitor and download counts only include visits to the live homepage and downloads made through its buttons.</li>
    <li>Site-wide text, hero stat tiles, contact info, LinkedIn URL and CV/service-record files live under <a href="settings.php">Settings</a> — in your profile menu, top right.</li>
    <?php if (!is_superadmin()): ?><li>Your account is a regular Admin — you can create, view and update everything, but deleting is restricted to super admins.</li><?php endif; ?>
  </ul>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
