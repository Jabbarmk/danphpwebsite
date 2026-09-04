<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['role']) || $_SESSION['role'] === 'user') {
    header("Location: login"); exit;
}
require_super_admin();

// Toggle active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_staff'])) {
    $uid = (int)$_POST['user_id'];
    if ($uid === (int)$_SESSION['user_id']) {
        header("Location: staff?err=self"); exit;
    }
    $active = (int)$_POST['is_active'];
    $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role != 'user'")->execute([$active, $uid]);
    header("Location: staff?msg=updated"); exit;
}

// Delete staff member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_staff'])) {
    $uid = (int)$_POST['user_id'];
    if ($uid === (int)$_SESSION['user_id']) {
        header("Location: staff?err=self"); exit;
    }
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'user'")->execute([$uid]);
    header("Location: staff?msg=deleted"); exit;
}

include 'includes/header.php';

$staff = $pdo->query("
    SELECT u.*, r.label AS role_label
    FROM users u
    LEFT JOIN roles r ON r.name = u.role
    WHERE u.role IS NOT NULL AND u.role != 'user'
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">badge</span>
        Staff
    </h2>
    <a href="staff_form" class="flex items-center gap-2 px-5 py-3 bg-primary text-background-dark font-black uppercase text-sm rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20">
        <span class="material-symbols-outlined">person_add</span>
        Add Staff Member
    </a>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">check_circle</span>
    <?php echo $_GET['msg'] === 'deleted' ? 'Staff member deleted.' : ($_GET['msg'] === 'created' ? 'Staff member created.' : 'Staff member updated.'); ?>
</div>
<?php endif; ?>
<?php if (isset($_GET['err']) && $_GET['err'] === 'self'): ?>
<div class="bg-red-500/20 text-red-400 p-4 rounded-lg mb-6 border border-red-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">error</span>
    You can't disable or delete your own account.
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
                    <th class="px-6 py-4">Role</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Joined</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php if (empty($staff)): ?>
                <tr><td colspan="7" class="px-6 py-12 text-center text-slate-500">No staff accounts yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($staff as $u): $is_me = (int)$u['id'] === (int)$_SESSION['user_id']; ?>
                <tr class="hover:bg-white/5 transition-colors">
                    <td class="px-6 py-4 font-mono text-white">#<?php echo $u['id']; ?></td>
                    <td class="px-6 py-4 font-bold text-white">
                        <?php echo htmlspecialchars(($u['full_name'] ?? '') ?: $u['username']); ?>
                        <?php if ($is_me): ?><span class="ml-2 text-[10px] font-black uppercase tracking-widest text-primary">You</span><?php endif; ?>
                    </td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-primary/10 text-primary border border-primary/20">
                            <?php echo htmlspecialchars($u['role_label'] ?? ucfirst($u['role'])); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <?php $is_active = $u['is_active'] ?? 1; ?>
                        <?php if ($is_me): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>
                        <?php else: ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <input type="hidden" name="is_active" value="<?php echo $is_active ? '0' : '1'; ?>">
                            <button type="submit" name="toggle_staff"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer hover:opacity-80 transition-opacity <?php echo $is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo $is_active ? 'Active' : 'Disabled'; ?>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                    <td class="px-6 py-4 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="staff_form?id=<?php echo $u['id']; ?>"
                               class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-primary/10 transition-all">
                                <span class="material-symbols-outlined text-sm">edit</span>
                            </a>
                            <?php if (!$is_me): ?>
                            <form method="POST" onsubmit="return confirm('Delete this staff account? This cannot be undone.');">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <button type="submit" name="delete_staff" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all">
                                    <span class="material-symbols-outlined text-sm">delete</span>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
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
