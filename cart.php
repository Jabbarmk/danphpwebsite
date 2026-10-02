<?php
// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isset($_POST['action'])) {
        $p_id = intval($_POST['product_id']);

        if ($_POST['action'] === 'add') {
            // Out-of-stock products can't be ordered (the buttons are hidden,
            // this is the server-side backstop)
            require_once 'config.php';
            require_once 'includes/functions.php';
            $chk = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $chk->execute([$p_id]);
            $chk_product = $chk->fetch();
            if (!$chk_product || !product_in_stock($chk_product)) {
                header("Location: cart?oos=1");
                exit;
            }
            if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
            if (isset($_SESSION['cart'][$p_id])) {
                $_SESSION['cart'][$p_id]++;
            } else {
                $_SESSION['cart'][$p_id] = 1;
            }
        } elseif ($_POST['action'] === 'update') {
            $qty = intval($_POST['quantity']);
            if ($qty > 0) {
                $_SESSION['cart'][$p_id] = $qty;
            } else {
                unset($_SESSION['cart'][$p_id]);
            }
        } elseif ($_POST['action'] === 'remove') {
            unset($_SESSION['cart'][$p_id]);
        }
        
        // Redirect to avoid resubmission
        header("Location: cart");
        exit;
    }
}

$page_title = 'Shopping Cart';
include 'includes/header.php';

// Fetch Cart Data
$cart_items = [];
$products_lookup = [];
$total_price = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    try {
        $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($products as $p) {
            $products_lookup[$p['id']] = $p;
        }
        
        // Rebuild cart items based on session to preserve order or just iterate
        foreach ($_SESSION['cart'] as $pid => $qty) {
            if (isset($products_lookup[$pid])) {
                $p = $products_lookup[$pid];
                $p['quantity'] = $qty;
                $p['line_total'] = ($p['sale_price'] ?? $p['price']) * $qty;
                $total_price += $p['line_total'];
                $cart_items[] = $p;
            }
        }
    } catch (PDOException $e) {
        $error = "Error loading cart.";
    }
}
?>

<main class="max-w-[1440px] mx-auto px-6 py-12 min-h-screen">
    <h1 class="text-3xl font-black uppercase tracking-tight text-primary mb-8">Your <span class="text-secondary">Cart</span></h1>

    <?php if (isset($_GET['oos'])): ?>
    <div class="bg-yellow-50 text-yellow-800 p-4 rounded-xl mb-6 border border-yellow-200 flex items-center gap-2 text-sm font-bold">
        <span class="material-symbols-outlined text-base">production_quantity_limits</span>
        That product is currently out of stock and can't be added to the cart. You can still request it via the <a href="wholesale/" class="underline hover:text-primary">Wholesale page</a>.
    </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="text-center py-20 bg-surface-light rounded-xl border border-dashed border-border-light">
            <span class="material-symbols-outlined text-6xl text-text-muted mb-4">shopping_cart_off</span>
            <p class="text-xl text-text-muted font-bold">Your cart is empty.</p>
            <a href="products" class="inline-block mt-6 px-8 py-3 bg-primary text-white font-bold uppercase rounded-full hover:shadow-lg hover:-translate-y-1 transition-all">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- Cart Items -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Header Row (Hidden on mobile) -->
                <div class="hidden sm:grid grid-cols-12 gap-4 text-sm font-bold text-text-muted uppercase tracking-wider pb-4 border-b border-border-light">
                    <div class="col-span-6">Product</div>
                    <div class="col-span-2 text-center">Price</div>
                    <div class="col-span-2 text-center">Qty</div>
                    <div class="col-span-2 text-right">Total</div>
                </div>

                <?php foreach ($cart_items as $item): ?>
                <div class="flex flex-col sm:grid sm:grid-cols-12 gap-4 items-center p-4 bg-white rounded-xl border border-border-light shadow-sm hover:shadow-md transition-shadow">
                    <!-- Product Info -->
                    <div class="col-span-6 flex items-center gap-4 w-full">
                        <img src="<?php echo $item['image']; ?>" class="w-20 h-20 object-contain p-2 bg-background-light rounded-lg border border-border-light" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div>
                            <h3 class="font-bold text-lg text-text-main line-clamp-1"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <button onclick="removeItem(<?php echo $item['id']; ?>)" class="text-xs text-red-500 hover:underline mt-1 font-bold flex items-center gap-1 sm:hidden">
                                <span class="material-symbols-outlined text-sm">delete</span> Remove
                            </button>
                        </div>
                    </div>
                    
                    <!-- Price -->
                    <div class="col-span-2 text-center hidden sm:block">
                        <div class="text-text-main font-bold">
                            <?php if($item['sale_price']): ?>
                                <?php echo CURRENCY . number_format($item['sale_price'], 2); ?>
                            <?php else: ?>
                                <?php echo CURRENCY . number_format($item['price'], 2); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quantity -->
                    <div class="col-span-2 flex justify-center w-full sm:w-auto">
                        <form action="cart.php" method="POST" class="flex items-center">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" class="w-16 bg-background-light border border-border-light rounded text-center text-text-main focus:ring-primary h-10 font-bold" onchange="this.form.submit()">
                        </form>
                    </div>

                    <!-- Total -->
                    <div class="col-span-2 text-right w-full sm:w-auto flex justify-between sm:block">
                        <span class="sm:hidden font-bold text-text-muted">Total:</span>
                        <div class="font-black text-lg text-primary">
                            <?php echo CURRENCY . number_format($item['line_total'], 2); ?>
                        </div>
                    </div>
                    
                    <!-- Desktop Remove -->
                    <form action="cart.php" method="POST" class="hidden sm:block absolute top-2 right-2 sm:static sm:col-span-0">
                         <input type="hidden" name="action" value="remove">
                         <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                         <button type="submit" class="p-2 text-text-muted hover:text-red-500 transition-colors" title="Remove">
                             <span class="material-symbols-outlined">delete</span>
                         </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white p-8 rounded-2xl border border-border-light sticky top-24 shadow-lg">
                    <h3 class="text-xl font-black uppercase tracking-tight text-primary mb-6">Order Summary</h3>
                    <div class="space-y-4 mb-6 pb-6 border-b border-border-light">
                        <div class="flex justify-between text-text-muted font-medium">
                            <span>Subtotal</span>
                            <span class="text-text-main font-bold"><?php echo CURRENCY . number_format($total_price, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-text-muted font-medium">
                            <span>Shipping</span>
                            <span class="text-secondary font-bold">Free</span>
                        </div>
                        <div class="flex justify-between text-text-muted font-medium">
                            <span>Tax</span>
                            <span class="text-text-main font-bold"><?php echo CURRENCY; ?>0.00</span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center mb-8">
                        <span class="text-lg font-bold text-text-main">Total</span>
                        <span class="text-3xl font-black text-primary"><?php echo CURRENCY . number_format($total_price, 2); ?></span>
                    </div>
                    <a href="checkout" class="block w-full text-center py-4 bg-primary text-white font-bold uppercase rounded-full hover:shadow-lg hover:-translate-y-1 transition-all shadow-primary/20">
                        Proceed to Checkout
                    </a>
                    <a href="products" class="block w-full text-center py-4 mt-3 bg-transparent border-2 border-transparent text-text-muted font-bold uppercase rounded-full hover:text-primary hover:bg-surface-light transition-all">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
function removeItem(id) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'cart.php';
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'remove';
    const idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'product_id';
    idInput.value = id;
    form.appendChild(actionInput);
    form.appendChild(idInput);
    document.body.appendChild(form);
    form.submit();
}
</script>

<?php include 'includes/footer.php'; ?>
