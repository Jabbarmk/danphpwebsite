<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

// Handle delete before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order_id'])) {
    require_login_and_permission('orders');
    $del_id = (int)$_POST['delete_order_id'];
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$del_id]);
    header("Location: orders?deleted=1");
    exit;
}

include 'includes/header.php';
require_permission('orders');

// Fetch Orders
$stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
$orders = $stmt->fetchAll();
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">shopping_bag</span>
        Orders
    </h2>
</div>
<?php if (isset($_GET['deleted'])): ?>
<div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">check_circle</span> Order deleted successfully.
</div>
<?php endif; ?>

<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">Order ID</th>
                    <th class="px-6 py-4">Customer</th>
                    <th class="px-6 py-4">Email</th>
                    <th class="px-6 py-4">Total</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Date</th>
                    <th class="px-6 py-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php foreach ($orders as $order): ?>
                <tr class="hover:bg-white/5 transition-colors">
                    <td class="px-6 py-4 font-mono text-white">#<?php echo $order['id']; ?></td>
                    <td class="px-6 py-4 font-bold text-white"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($order['customer_email']); ?></td>
                    <td class="px-6 py-4 font-bold text-primary"><?php echo CURRENCY . number_format($order['total_amount'], 2); ?></td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php 
                            if ($order['status'] == 'completed') echo 'bg-green-100 text-green-800';
                            elseif ($order['status'] == 'cancelled') echo 'bg-red-100 text-red-800';
                            else echo 'bg-blue-100 text-blue-800';
                        ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                    <td class="px-6 py-4 text-right flex items-center justify-end gap-2">
                        <a href="order_details?id=<?php echo $order['id']; ?>" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-slate-800 transition-all" title="View">
                            <span class="material-symbols-outlined text-sm">visibility</span>
                        </a>
                        <form method="POST" onsubmit="return confirm('Delete order #<?php echo $order['id']; ?>? This cannot be undone.');">
                            <input type="hidden" name="delete_order_id" value="<?php echo $order['id']; ?>">
                            <button type="submit" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all" title="Delete">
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
