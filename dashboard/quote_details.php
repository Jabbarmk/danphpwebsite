<?php
include 'includes/header.php';
require_permission('quotes');

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='quotes.php';</script>";
    exit;
}

$id = (int)$_GET['id'];

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $status = in_array($_POST['status'], ['pending', 'quoted', 'closed'], true) ? $_POST['status'] : 'pending';
    $stmt = $pdo->prepare("UPDATE quotation_requests SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    echo "<script>window.location.href='quote_details.php?id=$id';</script>";
}

// Fetch Quote
$stmt = $pdo->prepare("SELECT * FROM quotation_requests WHERE id = ?");
$stmt->execute([$id]);
$quote = $stmt->fetch();

if (!$quote) {
    echo "Quotation request not found.";
    exit;
}

// Fetch Items - product name/code are snapshotted on the item row, join only for the image
$stmt = $pdo->prepare("SELECT qi.*, p.image FROM quotation_items qi LEFT JOIN products p ON qi.product_id = p.id WHERE qi.quotation_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();
$total_qty = array_sum(array_column($items, 'quantity'));
?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <a href="quotes" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white hover:border-primary transition-all">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
            Quotation <span class="text-primary">#<?php echo $quote['id']; ?></span>
        </h2>
        <span class="ml-auto inline-flex items-center px-4 py-1 rounded-full text-sm font-bold uppercase tracking-wider <?php
            if ($quote['status'] == 'quoted') echo 'bg-green-500/20 text-green-400 border border-green-500/50';
            elseif ($quote['status'] == 'closed') echo 'bg-red-500/20 text-red-400 border border-red-500/50';
            else echo 'bg-blue-500/20 text-blue-400 border border-blue-500/50';
        ?>">
            <?php echo $quote['status']; ?>
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="md:col-span-2 space-y-6">
            <!-- Contact Info -->
            <div class="bg-surface-dark p-6 rounded-xl border border-border-dark">
                <h3 class="text-lg font-bold text-white mb-4 border-b border-border-dark pb-4">Requester Details</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-slate-500 mb-1">Company Name</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($quote['company_name']); ?></p>
                    </div>
                    <div>
                        <p class="text-slate-500 mb-1">Contact Person</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($quote['contact_name'] ?: '—'); ?></p>
                    </div>
                    <div>
                        <p class="text-slate-500 mb-1">Email Address</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($quote['email']); ?></p>
                    </div>
                    <div>
                        <p class="text-slate-500 mb-1">Mobile Number</p>
                        <p class="text-white font-bold"><?php echo htmlspecialchars($quote['phone']); ?></p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-slate-500 mb-1">Submitted</p>
                        <p class="text-white font-bold"><?php echo date('M j, Y g:i A', strtotime($quote['created_at'])); ?></p>
                    </div>
                    <?php if (!empty($quote['message'])): ?>
                    <div class="sm:col-span-2">
                        <p class="text-slate-500 mb-1">Message</p>
                        <p class="text-white font-medium bg-background-dark border border-border-dark rounded-lg p-4"><?php echo nl2br(htmlspecialchars($quote['message'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Requested Items -->
            <div class="bg-surface-dark p-6 rounded-xl border border-border-dark">
                <h3 class="text-lg font-bold text-white mb-4 border-b border-border-dark pb-4">Requested Items</h3>
                <div class="space-y-4">
                    <?php foreach ($items as $item): ?>
                    <div class="flex items-center gap-4">
                        <?php if (!empty($item['image'])): ?>
                        <img src="../<?php echo htmlspecialchars($item['image']); ?>" class="h-16 w-16 object-contain rounded bg-slate-800 p-1">
                        <?php else: ?>
                        <div class="h-16 w-16 rounded bg-slate-800 flex items-center justify-center text-slate-500">
                            <span class="material-symbols-outlined">inventory_2</span>
                        </div>
                        <?php endif; ?>
                        <div class="flex-1">
                            <h4 class="font-bold text-white"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <?php if (!empty($item['item_code'])): ?>
                            <p class="text-xs font-mono text-primary/80 mb-0.5"><?php echo htmlspecialchars($item['item_code']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="font-bold text-primary">&times; <?php echo (int)$item['quantity']; ?></div>
                    </div>
                    <?php endforeach; ?>
                    <div class="pt-4 mt-4 border-t border-border-dark flex justify-between items-center">
                        <span class="text-lg font-bold text-white">Total Quantity</span>
                        <span class="text-2xl font-black text-primary"><?php echo (int)$total_qty; ?> pcs</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div>
            <div class="bg-surface-dark p-6 rounded-xl border border-border-dark sticky top-8">
                <h3 class="text-lg font-bold text-white mb-4">Actions</h3>
                <a href="quote_form?request_id=<?php echo $quote['id']; ?>" class="w-full h-12 mb-6 bg-primary text-background-dark font-black uppercase tracking-wider rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20 flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">post_add</span>
                    Create Quotation
                </a>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-400 mb-2">Update Status</label>
                        <select name="status" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                            <option value="pending" <?php echo $quote['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="quoted" <?php echo $quote['status'] == 'quoted' ? 'selected' : ''; ?>>Quoted</option>
                            <option value="closed" <?php echo $quote['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full h-12 bg-primary text-background-dark font-black uppercase tracking-wider rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20">
                        Update Request
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-border-dark">
                    <p class="text-xs text-slate-500 mb-4">Contact Requester</p>
                    <a href="mailto:<?php echo htmlspecialchars($quote['email']); ?>?subject=<?php echo rawurlencode('Your Quotation Request #' . $quote['id'] . ' — ' . SITE_TITLE); ?>" class="flex items-center gap-3 w-full p-3 rounded-lg hover:bg-white/5 text-slate-300 hover:text-white transition-colors mb-2">
                        <span class="material-symbols-outlined">mail</span>
                        <span class="font-bold text-sm">Send Email</span>
                    </a>
                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $quote['phone'])); ?>" class="flex items-center gap-3 w-full p-3 rounded-lg hover:bg-white/5 text-slate-300 hover:text-white transition-colors">
                        <span class="material-symbols-outlined">call</span>
                        <span class="font-bold text-sm">Call Mobile</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

</main>
</body>
</html>
