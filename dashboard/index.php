<?php
include 'includes/header.php';
require_permission('dashboard');

// Fetch User Count
$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Fetch Product Count
$productCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Fetch Order Count
$orderCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

// Fetch Recent Orders
$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>

<div class="mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">Dashboard <span class="text-primary">Overview</span></h2>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-surface-dark p-6 rounded-xl border border-border-dark">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-400 text-sm font-bold uppercase">Total Products</span>
            <span class="material-symbols-outlined text-primary bg-primary/10 p-2 rounded-lg">inventory_2</span>
        </div>
        <p class="text-3xl font-black text-white"><?php echo $productCount; ?></p>
    </div>
    <div class="bg-surface-dark p-6 rounded-xl border border-border-dark">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-400 text-sm font-bold uppercase">Total Orders</span>
            <span class="material-symbols-outlined text-primary bg-primary/10 p-2 rounded-lg">shopping_bag</span>
        </div>
        <p class="text-3xl font-black text-white"><?php echo $orderCount; ?></p>
    </div>
    <div class="bg-surface-dark p-6 rounded-xl border border-border-dark">
        <div class="flex items-center justify-between mb-4">
            <span class="text-slate-400 text-sm font-bold uppercase">Total Revenue</span> <!-- Simplified -->
            <span class="material-symbols-outlined text-primary bg-primary/10 p-2 rounded-lg">payments</span>
        </div>
        <p class="text-3xl font-black text-white"><?php echo CURRENCY; ?><?php 
            $revenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status != 'cancelled'")->fetchColumn(); 
            echo number_format($revenue ?? 0, 2); 
        ?></p>
    </div>
</div>

<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="p-6 border-b border-border-dark flex justify-between items-center">
        <h3 class="text-lg font-bold text-white">Recent Orders</h3>
        <a href="orders" class="text-primary text-sm font-bold hover:underline">View All</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">Order ID</th>
                    <th class="px-6 py-4">Customer</th>
                    <th class="px-6 py-4">Total</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Date</th>
                    <th class="px-6 py-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php foreach ($recentOrders as $order): ?>
                <tr class="hover:bg-white/5 transition-colors">
                    <td class="px-6 py-4 font-mono text-white">#<?php echo $order['id']; ?></td>
                    <td class="px-6 py-4 font-bold text-white"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                    <td class="px-6 py-4 font-bold text-primary"><?php echo CURRENCY . number_format($order['total_amount'], 2); ?></td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 <?php 
                            if ($order['status'] == 'completed') echo 'bg-green-100 text-green-800';
                            elseif ($order['status'] == 'cancelled') echo 'bg-red-100 text-red-800';
                        ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                    <td class="px-6 py-4 text-right">
                        <a href="order_details?id=<?php echo $order['id']; ?>" class="text-white hover:text-primary font-bold">View</a>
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
