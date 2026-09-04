<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['role']) || $_SESSION['role'] === 'user') {
    header("Location: login"); exit;
}
require_super_admin();

$roles = $pdo->query("SELECT name, label FROM roles ORDER BY is_protected DESC, label ASC")->fetchAll();

$staffMember = [
    'id' => null, 'username' => '', 'email' => '', 'full_name' => '', 'role' => '', 'is_active' => 1,
];
$is_edit = false;

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role != 'user'");
    $stmt->execute([$_GET['id']]);
    $fetch = $stmt->fetch();
    if ($fetch) { $staffMember = $fetch; $is_edit = true; }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role      = trim($_POST['role'] ?? '');
    $password  = $_POST['password'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $validRoleNames = array_column($roles, 'name');

    if ($username === '' || $role === '') {
        $error = "Username and role are required.";
    } elseif (!in_array($role, $validRoleNames, true)) {
        $error = "Invalid role selected.";
    } elseif (!$is_edit && strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== '' && strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } else {
        // Username must be unique across the whole users table (staff + customers share it)
        $dupe = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $dupe->execute([$username, (int)($staffMember['id'] ?? 0)]);

        if ($dupe->fetch()) {
            $error = "That username is already taken.";
        } else {
            if ($is_edit) {
                if ($password !== '') {
                    $pdo->prepare("UPDATE users SET username=?, email=?, full_name=?, role=?, is_active=?, password=? WHERE id=? AND role != 'user'")
                        ->execute([$username, $email, $full_name, $role, $is_active, password_hash($password, PASSWORD_DEFAULT), $staffMember['id']]);
                } else {
                    $pdo->prepare("UPDATE users SET username=?, email=?, full_name=?, role=?, is_active=? WHERE id=? AND role != 'user'")
                        ->execute([$username, $email, $full_name, $role, $is_active, $staffMember['id']]);
                }
                header("Location: staff?msg=updated"); exit;
            } else {
                $pdo->prepare("INSERT INTO users (username, email, full_name, role, is_active, password) VALUES (?,?,?,?,?,?)")
                    ->execute([$username, $email, $full_name, $role, $is_active, password_hash($password, PASSWORD_DEFAULT)]);
                header("Location: staff?msg=created"); exit;
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="max-w-2xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <a href="staff" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white transition-all">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
            <?php echo $is_edit ? 'Edit' : 'New'; ?> <span class="text-primary">Staff Member</span>
        </h2>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-500/20 text-red-400 p-4 rounded-lg mb-6 border border-red-500/50 flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-surface-dark p-8 rounded-xl border border-border-dark space-y-6">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Username <span class="text-red-400">*</span></label>
                <input type="text" name="username" required value="<?php echo htmlspecialchars($staffMember['username']); ?>"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($staffMember['full_name'] ?? ''); ?>"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-400 mb-2">Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($staffMember['email'] ?? ''); ?>"
                   class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">
                    <?php echo $is_edit ? 'New Password' : 'Password'; ?> <?php echo $is_edit ? '' : '<span class="text-red-400">*</span>'; ?>
                </label>
                <input type="password" name="password" autocomplete="new-password" <?php echo $is_edit ? '' : 'required minlength="8"'; ?>
                       placeholder="<?php echo $is_edit ? 'Leave blank to keep current password' : 'At least 8 characters'; ?>"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Role <span class="text-red-400">*</span></label>
                <select name="role" required class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                    <option value="">Select a role...</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?php echo htmlspecialchars($r['name']); ?>" <?php echo $staffMember['role'] === $r['name'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($r['label']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-slate-500 mt-1">Manage what each role can access under <a href="roles" class="text-primary hover:underline">Roles &amp; Permissions</a>.</p>
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   <?php echo ($staffMember['is_active'] ?? 1) ? 'checked' : ''; ?>
                   class="w-5 h-5 bg-background-dark border border-border-dark rounded text-primary focus:ring-primary cursor-pointer">
            <label for="is_active" class="text-sm font-bold text-white cursor-pointer select-none">
                Active <span class="text-slate-500 font-normal">(unchecked = can't log in)</span>
            </label>
        </div>

        <div class="flex justify-end gap-4 pt-4 border-t border-border-dark">
            <a href="staff" class="px-6 py-3 rounded-lg border border-border-dark text-slate-400 font-bold uppercase hover:bg-white/5 transition-all">Cancel</a>
            <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20">
                <?php echo $is_edit ? 'Update Staff Member' : 'Create Staff Member'; ?>
            </button>
        </div>
    </form>
</div>

</main>
</body>
</html>
