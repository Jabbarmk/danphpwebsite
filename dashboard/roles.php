<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['role']) || $_SESSION['role'] === 'user') {
    header("Location: login"); exit;
}
require_super_admin();

$pages = dashboard_permission_pages();
$error = '';
$success = '';

// Create a new role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_role'])) {
    $label = trim($_POST['label'] ?? '');
    $name  = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $label), '_'));

    if ($label === '' || $name === '') {
        $error = "Role name is required.";
    } elseif (in_array($name, ['user'], true)) {
        $error = "That name is reserved.";
    } else {
        $exists = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
        $exists->execute([$name]);
        if ($exists->fetch()) {
            $error = "A role with that name already exists.";
        } else {
            $pdo->prepare("INSERT INTO roles (name, label, permissions, is_protected) VALUES (?, ?, '[]', 0)")
                ->execute([$name, $label]);
            header("Location: roles?msg=created"); exit;
        }
    }
}

// Update a role's permissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_permissions'])) {
    $roleId = (int)$_POST['role_id'];
    $roleRow = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
    $roleRow->execute([$roleId]);
    $roleRow = $roleRow->fetch();

    if ($roleRow && !$roleRow['is_protected']) {
        $selected = array_values(array_intersect($_POST['perms'] ?? [], array_keys($pages)));
        $pdo->prepare("UPDATE roles SET permissions = ? WHERE id = ?")
            ->execute([json_encode($selected), $roleId]);

        // Refresh any currently logged-in users of this role so the change
        // takes effect without forcing them to log out and back in.
        if (($_SESSION['role'] ?? '') === $roleRow['name']) {
            $_SESSION['permissions'] = $selected;
        }
        header("Location: roles?msg=updated"); exit;
    }
}

// Delete a custom role (only if no one currently holds it)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_role'])) {
    $roleId = (int)$_POST['role_id'];
    $roleRow = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
    $roleRow->execute([$roleId]);
    $roleRow = $roleRow->fetch();

    if ($roleRow && !$roleRow['is_protected']) {
        $inUse = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
        $inUse->execute([$roleRow['name']]);
        if ((int)$inUse->fetchColumn() > 0) {
            header("Location: roles?err=in_use"); exit;
        }
        $pdo->prepare("DELETE FROM roles WHERE id = ?")->execute([$roleId]);
        header("Location: roles?msg=deleted"); exit;
    }
}

include 'includes/header.php';

$roles = $pdo->query("SELECT * FROM roles ORDER BY is_protected DESC, label ASC")->fetchAll();
foreach ($roles as &$r) {
    $r['permissions'] = json_decode($r['permissions'], true) ?: [];
}
unset($r);
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">admin_panel_settings</span>
        Roles &amp; Permissions
    </h2>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">check_circle</span>
    <?php
        $m = $_GET['msg'];
        echo $m === 'created' ? 'Role created.' : ($m === 'deleted' ? 'Role deleted.' : 'Permissions updated.');
    ?>
</div>
<?php endif; ?>
<?php if (isset($_GET['err']) && $_GET['err'] === 'in_use'): ?>
<div class="bg-red-500/20 text-red-400 p-4 rounded-lg mb-6 border border-red-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">error</span>
    Can't delete a role that's still assigned to a staff account. Reassign them first, under <a href="staff" class="underline">Staff</a>.
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="bg-red-500/20 text-red-400 p-4 rounded-lg mb-6 border border-red-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">error</span>
    <?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<div class="space-y-6">
    <?php foreach ($roles as $role): ?>
    <div class="bg-surface-dark rounded-xl border border-border-dark p-6">
        <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
            <div class="flex items-center gap-3">
                <h3 class="text-lg font-black text-white"><?php echo htmlspecialchars($role['label']); ?></h3>
                <?php if ($role['is_protected']): ?>
                <span class="text-[10px] font-black uppercase tracking-widest px-2 py-1 rounded bg-primary/10 text-primary border border-primary/20">Full access</span>
                <?php endif; ?>
            </div>
            <?php if (!$role['is_protected']): ?>
            <form method="POST" onsubmit="return confirm('Delete the &quot;<?php echo htmlspecialchars(addslashes($role['label'])); ?>&quot; role? This only works if no staff member currently has it.');">
                <input type="hidden" name="role_id" value="<?php echo $role['id']; ?>">
                <button type="submit" name="delete_role" class="flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-red-500 transition-colors">
                    <span class="material-symbols-outlined text-sm">delete</span> Delete Role
                </button>
            </form>
            <?php endif; ?>
        </div>

        <?php if ($role['is_protected']): ?>
        <p class="text-sm text-slate-500">This role always has access to every dashboard section and can't be restricted.</p>
        <?php else: ?>
        <form method="POST" class="flex flex-col gap-4">
            <input type="hidden" name="role_id" value="<?php echo $role['id']; ?>">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <?php foreach ($pages as $key => $label): ?>
                <label class="flex items-center gap-2 px-3 py-2.5 rounded-lg bg-background-dark border border-border-dark cursor-pointer hover:border-primary/40 transition-colors">
                    <input type="checkbox" name="perms[]" value="<?php echo $key; ?>"
                           <?php echo in_array($key, $role['permissions'], true) ? 'checked' : ''; ?>
                           class="w-4 h-4 bg-background-dark border border-border-dark rounded text-primary focus:ring-primary cursor-pointer">
                    <span class="text-sm text-slate-300 font-medium"><?php echo htmlspecialchars($label); ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="flex justify-end">
                <button type="submit" name="update_permissions" class="px-5 py-2.5 rounded-lg bg-primary text-background-dark font-black uppercase text-xs hover:brightness-110 transition-all shadow-md shadow-primary/20">
                    Save Permissions
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- Add new role -->
    <div class="bg-surface-dark rounded-xl border border-dashed border-border-dark p-6">
        <h3 class="text-sm font-black uppercase tracking-widest text-slate-500 mb-4">Add a New Role</h3>
        <form method="POST" class="flex flex-col sm:flex-row gap-4">
            <input type="text" name="label" required placeholder="e.g. Warehouse, Support..."
                   class="flex-1 bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            <button type="submit" name="add_role" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase text-sm hover:brightness-110 transition-all shadow-lg shadow-primary/20 flex items-center gap-2 justify-center">
                <span class="material-symbols-outlined">add</span> Create Role
            </button>
        </form>
        <p class="text-xs text-slate-500 mt-3">New roles start with no permissions - grant access above once created.</p>
    </div>
</div>

</main>
</body>
</html>
