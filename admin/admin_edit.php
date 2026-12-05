<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_superadmin();

$pdo = db();
$me = current_admin();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$row = ['username' => '', 'role' => 'admin', 'display_name' => '', 'email' => '', 'phone' => '', 'sex' => '', 'avatar' => null];

if ($id) {
    $stmt = $pdo->prepare('SELECT id, username, role, display_name, email, phone, sex, avatar FROM admin_users WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('Admin not found.', 'error'); redirect('admins.php'); }
    $row = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
    $role = ($_POST['role'] ?? 'admin') === 'superadmin' ? 'superadmin' : 'admin';
    $displayName = trim($_POST['display_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $sex = $_POST['sex'] ?? '';
    $allowedSex = ['Male', 'Female', 'Transgender', 'Other'];

    if ($username === '' || !preg_match('/^[A-Za-z0-9_.\-]{3,64}$/', $username)) {
        $errors[] = 'Username must be 3–64 characters (letters, numbers, . _ - only).';
    }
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
    if ($sex === '' || !in_array($sex, $allowedSex, true)) {
        $errors[] = 'Sex is required.';
    }
    if (!$id && $password === '') {
        $errors[] = 'Password is required for a new account.';
    }
    if ($password !== '') {
        if ($password !== $confirmPassword) {
            $errors[] = 'Password and confirm password do not match.';
        }
        $complexityError = check_password_complexity($password);
        if ($complexityError) $errors[] = $complexityError;
    }
    if ($id && (int)$id === (int)$me['id'] && $role !== 'superadmin') {
        $errors[] = 'You can\'t remove your own super admin role while logged in as yourself.';
    }
    if (empty($errors)) {
        $checkStmt = $id
            ? $pdo->prepare('SELECT id FROM admin_users WHERE username = ? AND id != ?')
            : $pdo->prepare('SELECT id FROM admin_users WHERE username = ?');
        $id ? $checkStmt->execute([$username, $id]) : $checkStmt->execute([$username]);
        if ($checkStmt->fetch()) $errors[] = 'That username is already taken.';
    }
    if (empty($errors) && $id && $row['role'] === 'superadmin' && $role === 'admin') {
        $remaining = $pdo->query("SELECT COUNT(*) c FROM admin_users WHERE role = 'superadmin'")->fetch()['c'];
        if ((int)$remaining <= 1) {
            $errors[] = 'Can\'t demote the last remaining super admin — promote another account first.';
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
        if ($id) {
            if ($avatarPath) delete_uploaded_file($row['avatar']);
            if ($password !== '') {
                $stmt = $pdo->prepare('UPDATE admin_users SET username=?, role=?, display_name=?, email=?, phone=?, sex=?, avatar=COALESCE(?, avatar), password_hash=? WHERE id=?');
                $stmt->execute([$username, $role, $displayName, $email, $phone, $sex, $avatarPath, password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE admin_users SET username=?, role=?, display_name=?, email=?, phone=?, sex=?, avatar=COALESCE(?, avatar) WHERE id=?');
                $stmt->execute([$username, $role, $displayName, $email, $phone, $sex, $avatarPath, $id]);
            }
            log_activity('updated', 'admin_account', $username);
            flash_set('Admin account updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO admin_users (username, password_hash, role, display_name, email, phone, sex, avatar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $displayName, $email, $phone, $sex, $avatarPath]);
            log_activity('created', 'admin_account', $username);
            flash_set('Admin account created.');
        }
        redirect('admins.php');
    }
}

$pageTitle = $id ? 'Edit Admin' : 'Add Admin';
$pageSub = 'Super admins can delete content and manage other admins. Regular admins can create, view, and update — never delete.';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card" onsubmit="return confirm('Save this admin account? Any file you selected will be uploaded now.');">
  <?= csrf_field() ?>
  <div class="avatar-upload-row">
    <img src="<?= e(admin_avatar_url($row)) ?>" alt="">
    <div class="field" style="margin-bottom:0; flex:1;">
      <label for="avatar">Profile picture <span class="opt">optional — a default is used based on role if skipped</span></label>
      <input type="file" id="avatar" name="avatar" accept="image/*">
    </div>
  </div>
  <div class="field">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= e($_POST['username'] ?? $row['username']) ?>" required>
  </div>
  <div class="field-row">
    <div class="field"><label for="display_name">Display name</label><input type="text" id="display_name" name="display_name" value="<?= e($_POST['display_name'] ?? $row['display_name']) ?>" required></div>
    <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? $row['email']) ?>" required></div>
  </div>
  <div class="field-row">
    <div class="field"><label for="phone">Phone number <span class="opt">10 digits</span></label><input type="text" id="phone" name="phone" maxlength="10" pattern="[0-9]{10}" value="<?= e($_POST['phone'] ?? $row['phone']) ?>" required></div>
    <div class="field">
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
  </div>
  <div class="field-row">
    <div class="field"><label for="password"><?= $id ? 'New password' : 'Password' ?> <span class="opt"><?= $id ? 'leave blank to keep the current password' : '' ?></span></label><input type="password" id="password" name="password" autocomplete="new-password"></div>
    <div class="field"><label for="confirm_password">Confirm password</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password"></div>
  </div>
  <div class="help" style="margin-top:-10px; margin-bottom:16px;">At least 8 characters, one uppercase letter, one lowercase letter, one number, one special character.</div>
  <div class="field">
    <label for="role">Role</label>
    <select id="role" name="role">
      <?php $r = $_POST['role'] ?? $row['role']; ?>
      <option value="admin" <?= $r === 'admin' ? 'selected' : '' ?>>Admin — create, view, update (no delete, no admin management)</option>
      <option value="superadmin" <?= $r === 'superadmin' ? 'selected' : '' ?>>Super Admin — full access, including delete and managing admins</option>
    </select>
  </div>
  <div style="margin-top:24px;">
    <button type="submit" class="btn"><?= $id ? 'Save changes' : 'Create admin' ?></button>
    <a href="admins.php" class="btn btn-ghost">Cancel</a>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
