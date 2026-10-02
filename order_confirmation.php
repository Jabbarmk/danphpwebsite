<?php
$page_title = 'Order Confirmation';
include 'includes/header.php';

if (!isset($_GET['id'])) {
    header("Location: ./");
    exit;
}

$order_id = intval($_GET['id']);

try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception("Order not found.");
    }

    $stmt = $pdo->prepare("SELECT oi.*, p.name, p.item_code FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Prepare WhatsApp Message
$wa_message = "Hello, I placed an order with ID #$order_id on AutoAccessory.\n\n";
$wa_message .= "Name: " . $order['customer_name'] . "\n";
$wa_message .= "Address: " . $order['address'] . "\n\n";
$wa_message .= "Items:\n";
foreach ($items as $item) {
    $wa_message .= "- " . $item['name'] . " x" . $item['quantity'] . " (" . CURRENCY . number_format($item['price'], 2) . ")\n";
}
$wa_message .= "\nTotal: " . CURRENCY . number_format($order['total_amount'], 2);
$wa_url = "https://wa.me/?text=" . urlencode($wa_message);

?>

<main class="max-w-[1440px] mx-auto px-6 py-20 text-center">
    <div class="inline-flex items-center justify-center p-6 bg-green-500/20 rounded-full mb-8 animate-bounce">
        <span class="material-symbols-outlined text-6xl text-green-500">check_circle</span>
    </div>
    <h1 class="text-4xl font-black uppercase italic tracking-tight text-slate-900 mb-4">Order <span class="text-primary">Confirmed!</span></h1>
    <p class="text-slate-600 text-lg max-w-lg mx-auto mb-10">
        Thank you for your purchase, <?php echo htmlspecialchars($order['customer_name']); ?>. Your order #<?php echo $order_id; ?> has been received.
    </p>

    <div class="max-w-xl mx-auto bg-surface-dark border border-border-dark rounded-xl p-8 mb-10">
        <h3 class="text-xl font-bold text-slate-900 mb-6 text-left">Order Details</h3>
        <div class="space-y-4 text-left">
            <?php foreach ($items as $item): ?>
            <div class="flex justify-between items-center pb-4 border-b border-border-dark last:border-0">
                <div>
                    <span class="text-slate-900 font-bold block"><?php echo htmlspecialchars($item['name']); ?></span>
                    <?php if (!empty($item['item_code'])): ?>
                    <span class="text-xs font-mono text-primary"><?php echo htmlspecialchars($item['item_code']); ?></span>
                    <?php endif; ?>
                    <span class="text-slate-500 text-sm block">Qty: <?php echo $item['quantity']; ?></span>
                </div>
                <span class="text-slate-900 font-bold"><?php echo CURRENCY . number_format($item['price'] * $item['quantity'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            <div class="flex justify-between items-center pt-4 border-t border-border-dark">
                <span class="text-lg font-bold text-slate-900">Total</span>
                <span class="text-2xl font-black text-primary"><?php echo CURRENCY . number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
        <a href="<?php echo $wa_url; ?>" target="_blank" class="flex items-center gap-2 bg-[#25D366] text-white font-bold py-3 px-8 rounded-lg hover:brightness-110 transition-all shadow-lg shadow-green-500/20">
            <span class="material-symbols-outlined">chat</span>
            Send via WhatsApp
        </a>
        <a href="products" class="flex items-center gap-2 bg-primary text-white font-bold py-3 px-8 rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20">
            Continue Shopping
        </a>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
