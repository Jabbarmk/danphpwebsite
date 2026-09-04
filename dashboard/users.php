<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

// Toggle active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    require_login_and_permission('customers');
    $uid    = (int)$_POST['user_id'];
    $active = (int)$_POST['is_active'];
    $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role = 'user'")->execute([$active, $uid]);
    header("Location: users?msg=updated"); exit;
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    require_login_and_permission('customers');
    $uid = (int)$_POST['user_id'];
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'")->execute([$uid]);
    header("Location: users?msg=deleted"); exit;
}

include 'includes/header.php';
require_permission('customers');
$success = $error = '';

$users = $pdo->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC")->fetchAll();
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">group</span>
        Customers
    </h2>
    <span class="text-slate-400 text-sm font-bold"><?php echo count($users); ?> registered users</span>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">check_circle</span>
    <?php echo $_GET['msg'] === 'deleted' ? 'User deleted.' : 'User updated.'; ?>
</div>
<?php endif; ?>

<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">ID</th>
                    <th class="px-6 py-4">Name</th>
                    <th class="px-6 py-4">Email</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Joined</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php if (empty($users)): ?>
                <tr><td colspan="6" class="px-6 py-12 text-center text-slate-500">No registered users yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                <tr class="hover:bg-white/5 transition-colors">
                    <td class="px-6 py-4 font-mono text-white">#<?php echo $u['id']; ?></td>
                    <td class="px-6 py-4 font-bold text-white"><?php echo htmlspecialchars(($u['full_name'] ?? '') ?: $u['username']); ?></td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($u['email']); ?></td>
                    <td class="px-6 py-4">
                        <form method="POST" class="inline">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <?php $is_active = $u['is_active'] ?? 1; ?>
                            <input type="hidden" name="is_active" value="<?php echo $is_active ? '0' : '1'; ?>">
                            <button type="submit" name="toggle_user"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer hover:opacity-80 transition-opacity <?php echo $is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo $is_active ? 'Active' : 'Disabled'; ?>
                            </button>
                        </form>
                    </td>
                    <td class="px-6 py-4"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                    <td class="px-6 py-4 text-right">
                        <form method="POST" onsubmit="return confirm('Delete this user account? All their reviews will also be deleted.');">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <button type="submit" name="delete_user" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all">
                                <span class="material-symbols-outlined text-sm">delete</span>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</body>
</html>
