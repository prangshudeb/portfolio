<?php
/**
 * Shared admin header. Include after require_admin() has already run.
 * Expects $pageTitle and optional $pageSub to be set before including.
 */
require_once __DIR__ . '/../../includes/activity.php';

$pageTitle = $pageTitle ?? 'Admin';
$pageSub = $pageSub ?? '';
$currentFile = basename($_SERVER['SCRIPT_NAME']);
$flash = flash_get();
$myProfile = get_current_admin_full();

$navIcons = [
  'grid'        => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
  'certificate' => '<circle cx="12" cy="8" r="6"/><path d="M9 13.5 7 22l5-3 5 3-2-8.5"/>',
  'graduation'  => '<path d="M2 8l10-5 10 5-10 5-10-5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/>',
  'briefcase'   => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/>',
  'star'        => '<path d="M12 2l3 6.5 7 .8-5.2 4.7 1.4 6.9L12 17.6 5.8 21l1.4-6.9L2 9.3l7-.8z"/>',
  'list'        => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
  'document'    => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v5h5"/>',
  'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
  'users'       => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7"/><circle cx="17" cy="8" r="3"/><path d="M23 21c0-3-2-5.5-5-6.5"/>',
  'external'    => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6"/><path d="M10 14 21 3"/>',
];
function nav_item(string $href, array $activeFiles, string $label, string $iconPath, string $currentFile, string $target = ''): string {
    $active = in_array($currentFile, $activeFiles, true) ? 'active' : '';
    $t = $target ? ' target="' . $target . '"' : '';
    return '<a href="' . $href . '" class="' . $active . '" title="' . htmlspecialchars($label) . '"' . $t . '>'
         . '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $iconPath . '</svg>'
         . '<span class="nav-label">' . htmlspecialchars($label) . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · Admin</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="admin-shell" id="adminShell">
  <nav class="admin-nav" id="adminNav">
    <div class="brand">
      <span class="brand-full"><?= e(get_setting('brand_name', 'Portfolio')) ?><span>Admin panel</span></span>
      <span class="brand-mini"><?= e(get_setting('brand_initials', 'PD')) ?></span>
    </div>
    <?= nav_item('index.php', ['index.php'], 'Dashboard', $navIcons['grid'], $currentFile) ?>
    <?= nav_item('certifications.php', ['certifications.php', 'certification_edit.php'], 'Certifications', $navIcons['certificate'], $currentFile) ?>
    <?= nav_item('education.php', ['education.php', 'education_edit.php'], 'Education', $navIcons['graduation'], $currentFile) ?>
    <?= nav_item('experience.php', ['experience.php', 'experience_edit.php'], 'Service Record', $navIcons['briefcase'], $currentFile) ?>
    <?= nav_item('achievements.php', ['achievements.php', 'achievement_edit.php'], 'Special Achievements', $navIcons['star'], $currentFile) ?>
    <?= nav_item('notices.php', ['notices.php'], 'Key Highlights', $navIcons['list'], $currentFile) ?>
    <?= nav_item('posts.php', ['posts.php', 'post_edit.php'], 'Latest Posts', $navIcons['document'], $currentFile) ?>
    <?= nav_item('activity.php', ['activity.php'], 'Activity Log', $navIcons['clock'], $currentFile) ?>
    <?php if (is_superadmin()): ?>
      <?= nav_item('admins.php', ['admins.php', 'admin_edit.php', 'admin_view.php'], 'Manage Admins', $navIcons['users'], $currentFile) ?>
    <?php endif; ?>
    <div class="logout">
      <?= nav_item('../index.php', [], 'View live site', $navIcons['external'], $currentFile, '_blank') ?>
    </div>
  </nav>

  <div class="admin-content-wrap">
    <header class="admin-topbar">
      <div class="topbar-left">
        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M3 12h18"/><path d="M3 18h18"/></svg>
        </button>
        <span>Welcome back, <b><?= e(admin_display_name($myProfile)) ?></b> <span style="color:var(--ink-soft); font-size:13px;">(<?= is_superadmin() ? 'Super Admin' : 'Admin' ?>)</span></span>
      </div>
      <div class="topbar-right">
        <button type="button" class="profile-trigger" id="profileTrigger" onclick="toggleProfileMenu()">
          <img src="<?= e(admin_avatar_url($myProfile)) ?>" class="avatar-icon" alt="">
        </button>
        <div class="profile-dropdown" id="profileDropdown">
          <div class="profile-dropdown-head">
            <img src="<?= e(admin_avatar_url($myProfile)) ?>" class="avatar-icon avatar-icon-sm" alt="">
            <div>
              <div class="pd-name"><?= e(admin_display_name($myProfile)) ?></div>
              <div class="pd-role"><?= is_superadmin() ? 'Super Admin' : 'Admin' ?></div>
            </div>
          </div>
          <a href="profile.php">👤 My Profile</a>
          <a href="settings.php">⚙ Settings</a>
          <a href="help.php">❓ Help</a>
          <a href="logout.php" class="pd-logout">↪ Log out</a>
        </div>
      </div>
    </header>

    <main class="admin-main">
      <div class="admin-header">
        <div>
          <h1><?= e($pageTitle) ?></h1>
          <?php if ($pageSub): ?><p class="sub"><?= e($pageSub) ?></p><?php endif; ?>
        </div>
        <div id="admin-header-actions"></div>
      </div>
      <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
