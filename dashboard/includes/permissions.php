<?php
/**
 * Role-based access control for the dashboard.
 * Requires config.php (for $pdo) and session_start() to have already run.
 */

// Auto-create + one-time-seed the roles table, following the same
// CREATE TABLE IF NOT EXISTS pattern already used elsewhere in this codebase
// (see dashboard/sliders.php) so nothing manual has to run on deploy.
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(30) NOT NULL UNIQUE,
        label VARCHAR(50) NOT NULL,
        permissions TEXT NOT NULL,
        is_protected TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $roleCount = (int)$pdo->query("SELECT COUNT(*) FROM roles")->fetchColumn();
    if ($roleCount === 0) {
        $allPages = array_keys(dashboard_permission_pages());
        $seed = [
            // name          label          permissions                                                                  protected
            ['super_admin', 'Super Admin', $allPages, 1],
            ['admin',       'Admin',       $allPages, 1],
            ['sales',       'Sales',       ['dashboard', 'products', 'categories', 'offers', 'orders', 'customers', 'reviews'], 0],
            ['accounts',    'Accounts',    ['dashboard', 'orders', 'settings'], 0],
        ];
        $ins = $pdo->prepare("INSERT INTO roles (name, label, permissions, is_protected) VALUES (?, ?, ?, ?)");
        foreach ($seed as $r) {
            $ins->execute([$r[0], $r[1], json_encode($r[2]), $r[3]]);
        }
    }

    // Grant newly-introduced permission keys to the protected roles (Admin /
    // Super Admin) automatically. Their seed ran before keys like 'quotes'
    // existed, and a protected role can't be edited in the roles UI, so
    // without this they would never gain access to new sections.
    $protRoles = $pdo->query("SELECT id, permissions FROM roles WHERE is_protected = 1")->fetchAll();
    foreach ($protRoles as $pr) {
        $perms = json_decode($pr['permissions'], true) ?: [];
        $missing = array_diff(array_keys(dashboard_permission_pages()), $perms);
        if ($missing) {
            $pdo->prepare("UPDATE roles SET permissions = ? WHERE id = ?")
                ->execute([json_encode(array_values(array_merge($perms, $missing))), $pr['id']]);
        }
    }

    // One-time promotion: the original single admin account becomes Super Admin
    // so whoever was already running the store isn't locked out of managing
    // staff and roles (which is hardcoded to Super Admin only, see
    // require_super_admin() below - it's never granted through the
    // permissions list, so a plain "admin" could never self-escalate into it).
    $hasSuperAdmin = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'")->fetchColumn();
    if ($hasSuperAdmin === 0) {
        $pdo->exec("UPDATE users SET role = 'super_admin' WHERE role = 'admin'");
    }
} catch (PDOException $e) {}

/**
 * Every dashboard section a role can be granted access to. Staff/Roles
 * management is deliberately not in this list - it's Super Admin-only and
 * enforced separately by require_super_admin(), so it can never be handed
 * out through the permissions editor.
 */
function dashboard_permission_pages() {
    return [
        'dashboard'  => 'Dashboard Overview',
        'products'   => 'Products',
        'categories' => 'Categories',
        'sliders'    => 'Sliders',
        'offers'     => 'Offers',
        'orders'     => 'Orders',
        'quotes'     => 'Quotation Requests',
        'customers'  => 'Customers',
        'reviews'    => 'Reviews',
        'settings'   => 'Settings',
    ];
}

function is_super_admin() {
    return ($_SESSION['role'] ?? '') === 'super_admin';
}

function user_can($key) {
    if (is_super_admin()) return true;
    return in_array($key, $_SESSION['permissions'] ?? [], true);
}

function access_denied_page($message) {
    http_response_code(403);
    die('<!doctype html><html><head><meta charset="UTF-8"><title>Access denied</title></head>'
        . '<body style="font-family:Manrope,sans-serif;background:#f5f6f8;color:#1e293b;display:flex;'
        . 'align-items:center;justify-content:center;height:100vh;margin:0;">'
        . '<div style="text-align:center;"><h1 style="font-size:1.75rem;margin-bottom:.5rem;">Access denied</h1>'
        . '<p style="color:#64748b;margin-bottom:1.5rem;">' . htmlspecialchars($message) . '</p>'
        . '<a href="./" style="color:#ea580c;text-decoration:none;font-weight:bold;">&larr; Back to Dashboard</a>'
        . '</div></body></html>');
}

function require_permission($key) {
    if (!user_can($key)) {
        access_denied_page("Your role doesn't have permission to view this page.");
    }
}

function require_super_admin() {
    if (!is_super_admin()) {
        access_denied_page('Only Super Admin can manage staff and roles.');
    }
}

/**
 * For action endpoints (delete/toggle/etc) that run before includes/header.php
 * is ever reached - combines the login check header.php normally does with a
 * permission check, so these entry points can't be hit unauthenticated.
 * Caller must have already run session_start() and required config.php.
 */
function require_login_and_permission($key) {
    if (!isset($_SESSION['user_id']) || empty($_SESSION['role']) || $_SESSION['role'] === 'user') {
        header('Location: login'); exit;
    }
    require_permission($key);
}
