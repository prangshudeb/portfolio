<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();
$me = current_admin();

$stmt = $pdo->prepare('SELECT * FROM admin_users WHERE id = ?');
$stmt->execute([$me['id']]);
$row = $stmt->fetch();
if (!$row) { flash_set('Account not found.', 'error'); redirect('logout.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $displayName = trim($_POST['display_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $sex = $_POST['sex'] ?? '';
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($displayName === '') $errors[] = 'Display name is required.';
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'That doesn\'t look like a valid email address.';
    }
    if ($phone === '') {
        $errors[] = 'Phone number is required.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Phone number must be exactly 10 digits.';
    }
    $allowedSex = ['Male', 'Female', 'Transgender', 'Other'];
    if ($sex === '' || !in_array($sex, $allowedSex, true)) {
        $errors[] = 'Sex is required.';
    }

    $wantsPasswordChange = $newPassword !== '' || $confirmPassword !== '';
    if ($wantsPasswordChange) {
        if (!password_verify($currentPassword, $row['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New password and confirm password do not match.';
        }
        $complexityError = check_password_complexity($newPassword);
        if ($complexityError) {
            $errors[] = $complexityError;
        }
    }

    $avatarPath = null;
    if (empty($errors)) {
        try {
            $avatarPath = handle_upload('avatar', 'avatars', IMAGE_EXTS);
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        if ($avatarPath) delete_uploaded_file($row['avatar']);

        if ($wantsPasswordChange) {
            $stmt = $pdo->prepare('UPDATE admin_users SET display_name=?, email=?, phone=?, sex=?, avatar=COALESCE(?, avatar), password_hash=? WHERE id=?');
            $stmt->execute([$displayName, $email, $phone, $sex, $avatarPath, password_hash($newPassword, PASSWORD_DEFAULT), $me['id']]);
            log_activity('updated', 'own_profile', 'profile + password');
        } else {
            $stmt = $pdo->prepare('UPDATE admin_users SET display_name=?, email=?, phone=?, sex=?, avatar=COALESCE(?, avatar) WHERE id=?');
            $stmt->execute([$displayName, $email, $phone, $sex, $avatarPath, $me['id']]);
            log_activity('updated', 'own_profile', 'profile');
        }
        flash_set('Profile updated.');
        redirect('profile.php');
    }
}

$pageTitle = 'My Profile';
$pageSub = 'Your own account details. Only you (or a super admin) can change this.';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<div class="card">
  <table class="list">
    <tr><th>Username</th><td><?= e($row['username']) ?></td></tr>
    <tr><th>Role</th><td><span class="badge <?= $row['role'] === 'superadmin' ? 'badge-bundle' : 'badge-closed' ?>"><?= e($row['role']) ?></span></td></tr>
    <tr><th>Member since</th><td><?= e(date('d M Y', strtotime($row['created_at']))) ?></td></tr>
    <tr><th>Last login</th><td><?= $row['last_login_at'] ? e(date('d M Y, g:i a', strtotime($row['last_login_at']))) : 'This is your first login' ?></td></tr>
  </table>
</div>

<form method="post" enctype="multipart/form-data" class="card" onsubmit="return confirm('Save profile changes? Any file you selected will be uploaded now.');">
  <?= csrf_field() ?>
  <div class="avatar-upload-row">
    <img src="<?= e(admin_avatar_url($row)) ?>" alt="">
    <div class="field" style="margin-bottom:0; flex:1;">
      <label for="avatar">Profile picture <span class="opt">optional — a default is used based on your role if you skip this</span></label>
      <input type="file" id="avatar" name="avatar" accept="image/*">
    </div>
  </div>
  <div class="field">
    <label for="display_name">Display name</label>
    <input type="text" id="display_name" name="display_name" value="<?= e($_POST['display_name'] ?? $row['display_name']) ?>" required>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? $row['email']) ?>" required>
    </div>
    <div class="field">
      <label for="phone">Phone number <span class="opt">10 digits</span></label>
      <input type="text" id="phone" name="phone" maxlength="10" pattern="[0-9]{10}" value="<?= e($_POST['phone'] ?? $row['phone']) ?>" required>
    </div>
  </div>
  <div class="field" style="max-width:260px;">
    <label for="sex">Sex</label>
    <select id="sex" name="sex" required>
      <?php $s = $_POST['sex'] ?? $row['sex']; ?>
      <option value="" <?= !$s ? 'selected' : '' ?> disabled>Select one</option>
      <option value="Male" <?= $s === 'Male' ? 'selected' : '' ?>>Male</option>
      <option value="Female" <?= $s === 'Female' ? 'selected' : '' ?>>Female</option>
      <option value="Transgender" <?= $s === 'Transgender' ? 'selected' : '' ?>>Transgender</option>
      <option value="Other" <?= $s === 'Other' ? 'selected' : '' ?>>Other</option>
    </select>
  </div>
  <div style="border-top:1px solid var(--line); margin:20px 0; padding-top:18px;">
    <p style="margin:0 0 14px; font-size:12.5px; color:var(--ink-soft);">
      To change your password, fill in all three fields below. New password needs at least 8 characters, one
      uppercase letter, one lowercase letter, one number, and one special character. Leave all three blank to
      keep your current password.
    </p>
    <div class="field-row-3">
      <div class="field"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password"></div>
      <div class="field"><label for="new_password">New password</label><input type="password" id="new_password" name="new_password" autocomplete="new-password"></div>
      <div class="field"><label for="confirm_password">Confirm new password</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password"></div>
    </div>
  </div>
  <div style="margin-top:20px;"><button type="submit" class="btn">Save changes</button></div>
</form>

<?php if (is_superadmin()): ?>
<div class="card">
  <p style="margin-top:0;"><b>Looking for someone else's account?</b></p>
  <p style="font-size:13.5px; color:var(--ink-soft); margin:0;">
    Go to <a href="admins.php">Manage Admins</a> to edit another admin's role or reset their password, or click
    "View" next to their name to see their profile and activity.
  </p>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
