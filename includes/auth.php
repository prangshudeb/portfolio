<?php
/**
 * Admin authentication helpers.
 * Include this after db.php. Call require_admin() at the top of any
 * admin page that must be protected.
 */

require_once __DIR__ . '/db.php';

function start_admin_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('portfolio_admin_' . substr(md5(APP_SECRET), 0, 8));
        session_set_cookie_params([
            'lifetime' => ADMIN_SESSION_LIFETIME,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function current_admin(): ?array {
    start_admin_session();
    if (!empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username'])) {
        return [
            'id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_username'],
            'role' => $_SESSION['admin_role'] ?? 'admin',
        ];
    }
    return null;
}

function require_admin(): void {
    if (!current_admin()) {
        header('Location: login.php');
        exit;
    }
}

/** True if the logged-in admin is a superadmin (full access, incl. deleting and managing other admins). */
function is_superadmin(): bool {
    $a = current_admin();
    return $a !== null && $a['role'] === 'superadmin';
}

/**
 * Call at the top of any action that deletes something, or any page
 * that should be superadmin-only (e.g. Manage Admins). Regular admins
 * can create/view/update everywhere, but never delete.
 */
function require_superadmin(): void {
    require_admin();
    if (!is_superadmin()) {
        http_response_code(403);
        die('Access denied — this action is restricted to super admins. Ask a super admin if you need this done.');
    }
}

function attempt_login(string $username, string $password): bool {
    $stmt = db()->prepare('SELECT id, username, password_hash, role FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if ($row && password_verify($password, $row['password_hash'])) {
        start_admin_session();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $row['id'];
        $_SESSION['admin_username'] = $row['username'];
        $_SESSION['admin_role'] = $row['role'];
        db()->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
        return true;
    }
    return false;
}

/**
 * Full profile row for the logged-in admin (display name, avatar, etc.) —
 * used by the top bar. Cached per-request since it's queried on every
 * admin page load.
 */
function get_current_admin_full(): ?array {
    static $cached = null;
    static $fetched = false;
    if ($fetched) return $cached;
    $fetched = true;

    $me = current_admin();
    if (!$me) return null;

    $stmt = db()->prepare('SELECT id, username, role, display_name, email, phone, sex, avatar FROM admin_users WHERE id = ?');
    $stmt->execute([$me['id']]);
    $cached = $stmt->fetch() ?: null;
    return $cached;
}

/** Display name if set, otherwise falls back to the username. */
function admin_display_name(?array $profile): string {
    if (!$profile) return '';
    return $profile['display_name'] ?: $profile['username'];
}

/** Avatar URL (relative to /admin), falling back to a role-specific default. */
function admin_avatar_url(?array $profile): string {
    if ($profile && !empty($profile['avatar'])) return '../' . $profile['avatar'];
    $role = $profile['role'] ?? 'admin';
    return $role === 'superadmin' ? 'assets/default-avatar-superadmin.png' : 'assets/default-avatar-admin.png';
}

/**
 * Password complexity check: at least 8 characters, one uppercase, one
 * lowercase, one digit, one special character. Returns null if it passes,
 * or an error message string if it doesn't.
 */
function check_password_complexity(string $password): ?string {
    if (strlen($password) < 8) return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $password)) return 'Password must include at least one uppercase letter.';
    if (!preg_match('/[a-z]/', $password)) return 'Password must include at least one lowercase letter.';
    if (!preg_match('/[0-9]/', $password)) return 'Password must include at least one number.';
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return 'Password must include at least one special character.';
    return null;
}

function logout_admin(): void {
    start_admin_session();
    $_SESSION = [];
    session_destroy();
}

// ----- CSRF -----
function csrf_token(): string {
    start_admin_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf(): void {
    start_admin_session();
    $sent = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        die('Security check failed (invalid or expired form token). Go back and try again.');
    }
}
