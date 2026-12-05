<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_admin();
$pageTitle = 'Help';
$pageSub = 'Quick answers for using this admin panel.';
require __DIR__ . '/includes/header.php';
?>
<div class="card"><h3 style="margin-top:0;">The basics</h3>
  <ul style="font-size:13.5px; color:var(--ink-soft); line-height:1.8; margin:0; padding-left:20px;">
    <li>Changes you save here go live on the public site immediately — there's no separate "publish" step.</li>
    <li>Every delete action, and every save that includes a file upload, shows a confirmation popup first.</li>
    <li>Uploaded images/PDFs are stored under <code>/uploads</code>. Deleting a record also deletes its files.</li>
  </ul></div>
<div class="card"><h3 style="margin-top:0;">Roles</h3>
  <p style="font-size:13.5px; color:var(--ink-soft); margin:0 0 10px;"><b>Super Admin</b> — full access: create, view, update, and delete anything, plus manage other admin accounts under Manage Admins.</p>
  <p style="font-size:13.5px; color:var(--ink-soft); margin:0;"><b>Admin</b> — can create, view, and update everything, but cannot delete anything, and cannot access Manage Admins.</p></div>
<div class="card"><h3 style="margin-top:0;">Certifications</h3>
  <p style="font-size:13.5px; color:var(--ink-soft); margin:0;">Tick "This is a multi-course bundle" on a certification to attach a course list — like the Coursera specializations. Each course inside gets its own image/PDF.</p></div>
<div class="card"><h3 style="margin-top:0;">Site Settings &amp; Hero Stats</h3>
  <p style="font-size:13.5px; color:var(--ink-soft); margin:0;">Open Settings from your profile menu (top-right avatar). Hero text, the hero stat tiles, contact details, LinkedIn URL, and your CV / Service Record files all live there.</p></div>
<div class="card"><h3 style="margin-top:0;">Your account</h3>
  <p style="font-size:13.5px; color:var(--ink-soft); margin:0;">Update your display name, email, phone, sex, profile picture, or password from <a href="profile.php">My Profile</a>. New passwords need 8+ characters with an uppercase letter, lowercase letter, number, and special character.</p></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
