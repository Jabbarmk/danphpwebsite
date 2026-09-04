<?php
include 'includes/header.php';
require_permission('orders');

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='orders.php';</script>";
    exit;
}

$id = $_GET['id'];

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    echo "<script>window.location.href='order_details.php?id=$id';</script>";
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    echo "Order not found.";
    exit;
}

// Fetch Items
$stmt = $pdo->prepare("SELECT oi.*, p.name, p.image, p.item_code FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();
?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <a href="orders" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white hover:border-primary transition-all">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
            Order <span class="text-primary">#<?php echo $order['id']; ?></span>
        </h2>
        <span class="ml-auto inline-flex items-center px-4 py-1 rounded-full text-sm font-bold uppercase tracking-wider <?php 
            if ($order['status'] == 'completed') echo 'bg-green-500/20 text-green-400 border border-green-500/50';
            elseif ($order['status'] == 'cancelled') echo 'bg-red-500/20 text-red-400 border border-red-500/50';
            else echo 'bg-blue-500/20 text-blue-400 border border-blue-500/50';
        ?>">
            <?php echo $order['status']; ?>
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <!-- Customer Info -->
        <div class="md:col-span-2 space-y-6">
            <div class="bg-surface-dark p-6 rounded-xl border border-border-dark">
                <h3 class="text-lg font-bold text-white mb-4 border-b border-border-dark pb-4">Customer Details</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-slate-500 mb-1">Full Name</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                    </div>
                    <div>
                        <p class="text-slate-500 mb-1">Email Address</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($order['customer_email']); ?></p>
                    </div>
                    <div>
                        <p class="text-slate-500 mb-1">Phone Number</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                    </div>
                    <div>
                        <p class="text-slate-500 mb-1">Payment Method</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($order['payment_method']); ?></p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-slate-500 mb-1">Shipping Address</p>
                        <p class="text-white font-bold"><?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-surface-dark p-6 rounded-xl border border-border-dark">
                <h3 class="text-lg font-bold text-white mb-4 border-b border-border-dark pb-4">Order Items</h3>
                <div class="space-y-4">
                    <?php foreach ($items as $item): ?>
                    <div class="flex items-center gap-4">
                        <img src="<?php echo $item['image']; ?>" class="h-16 w-16 object-cover rounded bg-slate-800">
                        <div class="flex-1">
                            <h4 class="font-bold text-white"><?php echo htmlspecialchars($item['name']); ?></h4>
                            <?php if (!empty($item['item_code'])): ?>
                            <p class="text-xs font-mono text-primary/80 mb-0.5"><?php echo htmlspecialchars($item['item_code']); ?></p>
                            <?php endif; ?>
                            <p class="text-xs text-slate-500"><?php echo CURRENCY . number_format($item['price'], 2); ?> x <?php echo $item['quantity']; ?></p>
                        </div>
                        <div class="font-bold text-primary"><?php echo CURRENCY . number_format($item['price'] * $item['quantity'], 2); ?></div>
                    </div>
                    <?php endforeach; ?>
                    <div class="pt-4 mt-4 border-t border-border-dark flex justify-between items-center">
                        <span class="text-lg font-bold text-white">Total Amount</span>
                        <span class="text-2xl font-black text-primary"><?php echo CURRENCY . number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div>
            <div class="bg-surface-dark p-6 rounded-xl border border-border-dark sticky top-8">
                <h3 class="text-lg font-bold text-white mb-4">Actions</h3>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-400 mb-2">Update Status</label>
                        <select name="status" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                            <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full h-12 bg-primary text-background-dark font-black uppercase tracking-wider rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20">
                        Update Order
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-border-dark">
                    <p class="text-xs text-slate-500 mb-4">Contact Customer</p>
                    <a href="mailto:<?php echo htmlspecialchars($order['customer_email']); ?>" class="flex items-center gap-3 w-full p-3 rounded-lg hover:bg-white/5 text-slate-300 hover:text-white transition-colors mb-2">
                        <span class="material-symbols-outlined">mail</span>
                        <span class="font-bold text-sm">Send Email</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

</main>
</body>
</html>
