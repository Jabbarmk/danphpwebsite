<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    header("Location: products");
    exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $payment = $_POST['payment'];

    if (empty($name) || empty($email) || empty($phone) || empty($address)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            $pdo->beginTransaction();

            // Calculate total - refuse the order if anything has gone out of
            // stock since it was added to the cart
            $total_amount = 0;
            $cart_items = [];
            $oos_names = [];
            foreach ($_SESSION['cart'] as $pid => $qty) {
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$pid]);
                $product = $stmt->fetch();
                if ($product) {
                    if (!product_in_stock($product)) {
                        $oos_names[] = $product['name'];
                        continue;
                    }
                    $price = $product['sale_price'] ?? $product['price'];
                    $total_amount += $price * $qty;
                    $cart_items[] = ['product' => $product, 'qty' => $qty, 'price' => $price];
                }
            }
            if (!empty($oos_names)) {
                throw new Exception("These items are out of stock, please remove them from your cart: " . implode(', ', $oos_names));
            }
            if (empty($cart_items)) {
                throw new Exception("Your cart has no available items.");
            }

            // Insert Order
            $order_user_id = (isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'user') ? (int)$_SESSION['user_id'] : null;
            try {
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, address, total_amount, payment_method) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$order_user_id, $name, $email, $phone, $address, $total_amount, $payment]);
            } catch (PDOException $e) {
                $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_email, customer_phone, address, total_amount, payment_method) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$name, $email, $phone, $address, $total_amount, $payment]);
            }
            $order_id = $pdo->lastInsertId();

            // Insert Items + deduct tracked stock (untracked NULL stock is left alone)
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $dec = null;
            try {
                $dec = $pdo->prepare("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ? AND stock IS NOT NULL");
            } catch (PDOException $e) {}
            foreach ($cart_items as $item) {
                $stmt->execute([$order_id, $item['product']['id'], $item['qty'], $item['price']]);
                if ($dec) { try { $dec->execute([$item['qty'], $item['product']['id']]); } catch (PDOException $e) {} }
            }

            $pdo->commit();

            // Send emails
            $order_data = [
                'customer_name'  => $name,
                'customer_email' => $email,
                'customer_phone' => $phone,
                'address'        => $address,
                'payment'        => $payment,
                'total_amount'   => $total_amount,
            ];
            email_order_admin($order_id, $order_data, $cart_items);
            email_order_customer($order_id, $order_data, $cart_items);

            // Clear cart
            unset($_SESSION['cart']);

            // Redirect
            header("Location: order_confirmation?id=" . $order_id);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Order failed: " . $e->getMessage();
        }
    }
}

// Load saved default address for logged-in user
$saved_addr = null;
$logged_user = null;
if (isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'user') {
    $u_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $u_stmt->execute([$_SESSION['user_id']]);
    $logged_user = $u_stmt->fetch();
    try {
        $a_stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? AND is_default = 1 LIMIT 1");
        $a_stmt->execute([$_SESSION['user_id']]);
        $saved_addr = $a_stmt->fetch();
        if (!$saved_addr) {
            // No default — use most recent
            $a_stmt2 = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
            $a_stmt2->execute([$_SESSION['user_id']]);
            $saved_addr = $a_stmt2->fetch();
        }
    } catch (PDOException $e) {}
}

$page_title = 'Checkout';
include 'includes/header.php';
?>

<main class="max-w-[1440px] mx-auto px-6 py-12 min-h-screen">
    <h1 class="text-3xl font-black uppercase tracking-tight text-primary mb-8">Secure <span class="text-secondary">Checkout</span></h1>

    <?php if ($error): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-200 shadow-sm flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="grid grid-cols-1 lg:grid-cols-2 gap-12">
        <div class="space-y-8">
            <div class="bg-white p-8 rounded-2xl border border-border-light shadow-sm">
                <h3 class="text-xl font-black uppercase text-text-main mb-6 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">person</span>
                    Customer Details
                </h3>
<?php
$pre_name    = htmlspecialchars($saved_addr['full_name'] ?? $logged_user['full_name'] ?? $logged_user['username'] ?? '');
$pre_email   = htmlspecialchars($logged_user['email'] ?? '');
$pre_phone   = htmlspecialchars($saved_addr['phone'] ?? '');
$pre_address = htmlspecialchars($saved_addr['address'] ?? '');
?>
                <?php if ($saved_addr): ?>
                <div class="mb-4 flex items-center gap-2 bg-primary/5 border border-primary/20 rounded-lg px-4 py-3 text-sm">
                    <span class="material-symbols-outlined text-primary text-base">location_on</span>
                    <span class="text-text-main font-medium">Using your saved <strong><?php echo htmlspecialchars($saved_addr['label']); ?></strong> address. <a href="profile?tab=addresses" class="text-primary font-bold hover:underline">Manage addresses</a></span>
                </div>
                <?php endif; ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-text-muted mb-2">Full Name</label>
                        <input type="text" name="name" required value="<?php echo $pre_name; ?>" class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all placeholder:text-text-muted/50">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-text-muted mb-2">Email Address</label>
                        <input type="email" name="email" required value="<?php echo $pre_email; ?>" class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all placeholder:text-text-muted/50">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-text-muted mb-2">Phone Number</label>
                        <input type="tel" name="phone" required value="<?php echo $pre_phone; ?>" class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all placeholder:text-text-muted/50">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-text-muted mb-2">Shipping Address</label>
                        <textarea name="address" required rows="3" class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all placeholder:text-text-muted/50"><?php echo $pre_address; ?></textarea>
                    </div>
                </div>
            </div>

            <div class="bg-white p-8 rounded-2xl border border-border-light shadow-sm">
                <h3 class="text-xl font-black uppercase text-text-main mb-6 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">payments</span>
                    Payment Method
                </h3>
                <div class="space-y-4">
                    <label class="flex items-center gap-4 p-4 border border-border-light rounded-xl cursor-pointer hover:bg-background-light transition-colors group">
                        <input type="radio" name="payment" value="cod" checked class="text-primary focus:ring-primary h-5 w-5 bg-white border-border-light">
                        <span class="text-text-main font-bold group-hover:text-primary transition-colors">Cash on Delivery</span>
                    </label>
                    <label class="flex items-center gap-4 p-4 border border-border-light rounded-xl cursor-not-allowed bg-background-light/50 opacity-60">
                        <input type="radio" name="payment" value="stripe" disabled class="text-primary focus:ring-primary h-5 w-5 bg-white border-border-light">
                        <span class="text-text-muted font-bold">Credit Card (Coming Soon)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="space-y-8">
            <div class="bg-white p-8 rounded-2xl border border-border-light sticky top-24 shadow-lg">
                <h3 class="text-xl font-black uppercase tracking-tight text-primary mb-6">Order Summary</h3>
                <!-- Calculate total again for display -->
                <div class="space-y-4 mb-6">
                <?php
                $display_total = 0;
                if (!empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $pid => $qty) {
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                    $stmt->execute([$pid]);
                    $p = $stmt->fetch();
                    if ($p) {
                        $price = $p['sale_price'] ?? $p['price'];
                        $display_total += $price * $qty;
                ?>
                <div class="flex items-center gap-4 py-3 border-b border-border-light last:border-0">
                    <div class="relative w-16 h-16 bg-background-light rounded-lg border border-border-light flex items-center justify-center p-1">
                        <img src="<?php echo $p['image']; ?>" class="w-full h-full object-contain mix-blend-multiply">
                        <span class="absolute -top-2 -right-2 bg-secondary text-white text-[10px] font-bold h-5 w-5 flex items-center justify-center rounded-full shadow-sm"><?php echo $qty; ?></span>
                    </div>
                    <div class="flex-1">
                        <h4 class="text-sm font-bold text-text-main line-clamp-1"><?php echo htmlspecialchars($p['name']); ?></h4>
                        <p class="text-xs text-text-muted"><?php echo CURRENCY . number_format($price, 2); ?> each</p>
                    </div>
                    <div class="text-primary font-bold"><?php echo CURRENCY . number_format($price * $qty, 2); ?></div>
                </div>
                <?php
                    }
                }
                }
                ?>
                </div>
                
                <div class="mt-6 pt-6 border-t-2 border-dashed border-border-light space-y-2">
                    <div class="flex justify-between text-text-muted font-medium">
                        <span>Subtotal</span>
                        <span class="text-text-main font-bold"><?php echo CURRENCY . number_format($display_total, 2); ?></span>
                    </div>
                    <div class="flex justify-between text-text-muted font-medium">
                        <span>Shipping</span>
                        <span class="text-secondary font-bold">Free</span>
                    </div>
                    <div class="flex justify-between text-xl font-black text-text-main mt-4 pt-4 border-t border-border-light">
                        <span>Total</span>
                        <span class="text-primary"><?php echo CURRENCY . number_format($display_total, 2); ?></span>
                    </div>
                </div>

                <button id="place-order-btn" type="submit" class="w-full mt-8 py-4 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-1 transition-all shadow-primary/20 flex items-center justify-center gap-2">
                    Place Order
                    <span class="material-symbols-outlined">arrow_forward</span>
                </button>
            </div>
        </div>
    </form>
</main>

<!-- Order Processing Overlay -->
<div id="order-overlay" class="hidden fixed inset-0 z-50 flex flex-col items-center justify-center bg-white/90 backdrop-blur-sm">
    <div class="text-center px-8 max-w-sm w-full">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 mb-6">
            <span class="material-symbols-outlined text-4xl text-primary animate-spin" style="animation-duration:1.2s;">autorenew</span>
        </div>
        <h3 class="text-xl font-black uppercase text-slate-900 mb-2">Processing Your Order</h3>
        <p class="text-slate-500 text-sm mb-6">Please wait, do not refresh or go back…</p>
        <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
            <div id="order-progress-bar" class="h-2 bg-primary rounded-full" style="width:0%;transition:width 0.4s ease;"></div>
        </div>
        <p id="order-progress-label" class="text-xs text-slate-400 mt-3">Saving order…</p>
    </div>
</div>

<script>
(function () {
    var form = document.querySelector('form[method="POST"]');
    var btn  = document.getElementById('place-order-btn');
    var overlay = document.getElementById('order-overlay');
    var bar     = document.getElementById('order-progress-bar');
    var label   = document.getElementById('order-progress-label');

    if (!form || !btn) return;

    var steps = [
        [15,  'Saving order…'],
        [40,  'Calculating totals…'],
        [65,  'Sending confirmation email…'],
        [85,  'Finalising…'],
        [95,  'Almost done…'],
    ];
    var stepIndex = 0;
    var timer;

    function advanceBar() {
        if (stepIndex >= steps.length) return;
        var s = steps[stepIndex++];
        bar.style.width   = s[0] + '%';
        label.textContent = s[1];
        timer = setTimeout(advanceBar, 1800);
    }

    form.addEventListener('submit', function () {
        btn.disabled = true;
        overlay.classList.remove('hidden');
        advanceBar();
    });
})();
</script>

<?php include 'includes/footer.php'; ?>
