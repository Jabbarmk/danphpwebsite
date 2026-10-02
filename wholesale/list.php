<?php
// Quotation list ("cart" of the wholesale section) + quotation request checkout.
if (session_status() === PHP_SESSION_NONE) session_start();

// Handle list actions and the quote submission before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../config.php';

    if (isset($_POST['action'])) {
        $p_id = intval($_POST['product_id'] ?? 0);

        if ($_POST['action'] === 'add' && $p_id > 0) {
            if (!isset($_SESSION['quote_list'])) $_SESSION['quote_list'] = [];
            if (isset($_SESSION['quote_list'][$p_id])) {
                $_SESSION['quote_list'][$p_id]++;
            } else {
                $_SESSION['quote_list'][$p_id] = 1;
            }
        } elseif ($_POST['action'] === 'update') {
            $qty = intval($_POST['quantity'] ?? 0);
            if ($qty > 0) {
                $_SESSION['quote_list'][$p_id] = $qty;
            } else {
                unset($_SESSION['quote_list'][$p_id]);
            }
        } elseif ($_POST['action'] === 'remove') {
            unset($_SESSION['quote_list'][$p_id]);
        }

        // AJAX callers (the Add to List buttons) just need the new count
        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['quote_count' => array_sum($_SESSION['quote_list'] ?? [])]);
            exit;
        }

        header("Location: list");
        exit;
    }

    if (isset($_POST['submit_quote'])) {
        require_once __DIR__ . '/../includes/mailer.php';

        $company = trim($_POST['company_name'] ?? '');
        $contact = trim($_POST['contact_name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($_SESSION['quote_list'])) {
            $_SESSION['quote_error'] = "Your quotation list is empty. Add some products first.";
        } elseif ($company === '' || $email === '' || $phone === '') {
            $_SESSION['quote_error'] = "Please fill in your company name, email and mobile number.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['quote_error'] = "Please enter a valid email address.";
        } else {
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS quotation_requests (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_name VARCHAR(150) NOT NULL,
                    contact_name VARCHAR(100) DEFAULT NULL,
                    email VARCHAR(150) NOT NULL,
                    phone VARCHAR(50) NOT NULL,
                    message TEXT,
                    status VARCHAR(20) NOT NULL DEFAULT 'pending',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
                $pdo->exec("CREATE TABLE IF NOT EXISTS quotation_items (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    quotation_id INT NOT NULL,
                    product_id INT DEFAULT NULL,
                    product_name VARCHAR(200) NOT NULL,
                    item_code VARCHAR(100) DEFAULT NULL,
                    quantity INT NOT NULL DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX (quotation_id)
                )");

                $pdo->beginTransaction();

                // Snapshot the requested products
                $quote_items = [];
                foreach ($_SESSION['quote_list'] as $pid => $qty) {
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                    $stmt->execute([$pid]);
                    $product = $stmt->fetch();
                    if ($product) {
                        $quote_items[] = [
                            'product_id'   => $product['id'],
                            'product_name' => $product['name'],
                            'item_code'    => $product['item_code'] ?? null,
                            'quantity'     => (int)$qty,
                        ];
                    }
                }

                if (empty($quote_items)) {
                    throw new Exception("None of the selected products could be found.");
                }

                $stmt = $pdo->prepare("INSERT INTO quotation_requests (company_name, contact_name, email, phone, message) VALUES (?,?,?,?,?)");
                $stmt->execute([$company, $contact ?: null, $email, $phone, $message ?: null]);
                $quote_id = (int)$pdo->lastInsertId();

                $stmt = $pdo->prepare("INSERT INTO quotation_items (quotation_id, product_id, product_name, item_code, quantity) VALUES (?,?,?,?,?)");
                foreach ($quote_items as $item) {
                    $stmt->execute([$quote_id, $item['product_id'], $item['product_name'], $item['item_code'], $item['quantity']]);
                }

                $pdo->commit();

                // Emails - one to the requester, one to the admin
                $quote_data = [
                    'company_name' => $company,
                    'contact_name' => $contact,
                    'email'        => $email,
                    'phone'        => $phone,
                    'message'      => $message,
                ];
                email_quote_customer($quote_id, $quote_data, $quote_items);
                email_quote_admin($quote_id, $quote_data, $quote_items);

                unset($_SESSION['quote_list']);
                $_SESSION['quote_sent_id'] = $quote_id;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $_SESSION['quote_error'] = "Could not submit your request: " . $e->getMessage();
            }
        }

        header("Location: list");
        exit;
    }
}

$page_title = 'Quotation Request';
include __DIR__ . '/../includes/header.php';

// Flash messages
$quote_sent_id = $_SESSION['quote_sent_id'] ?? 0;
$quote_error   = $_SESSION['quote_error'] ?? '';
unset($_SESSION['quote_sent_id'], $_SESSION['quote_error']);

// Fetch list data
$list_items = [];
if (!empty($_SESSION['quote_list'])) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['quote_list'])));
    try {
        $stmt = $pdo->query("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id IN ($ids)");
        $products_lookup = [];
        foreach ($stmt->fetchAll() as $p) {
            $products_lookup[$p['id']] = $p;
        }
        foreach ($_SESSION['quote_list'] as $pid => $qty) {
            if (isset($products_lookup[$pid])) {
                $p = $products_lookup[$pid];
                $p['quantity'] = $qty;
                $list_items[] = $p;
            }
        }
    } catch (PDOException $e) {
        $error = "Error loading your quotation list.";
    }
}
$total_qty = array_sum($_SESSION['quote_list'] ?? []);
?>

<main class="max-w-[1440px] mx-auto px-6 py-12 min-h-screen">
    <!-- Breadcrumbs -->
    <div class="flex items-center gap-2 text-sm text-text-muted mb-6">
        <a class="hover:text-primary flex items-center gap-1 font-bold" href="./"><span class="material-symbols-outlined text-base">home</span>Home</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <a class="hover:text-primary font-bold" href="wholesale/">Wholesale</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-text-main font-bold">Quotation Request</span>
    </div>

    <h1 class="text-3xl font-black uppercase tracking-tight text-primary mb-8">Quotation <span class="text-secondary">Request</span></h1>

    <?php if ($quote_sent_id): ?>
    <div class="max-w-2xl mx-auto text-center py-16 bg-white rounded-2xl border border-border-light shadow-lg">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-green-50 border border-green-200 mb-6">
            <span class="material-symbols-outlined text-5xl text-green-600">mark_email_read</span>
        </div>
        <h2 class="text-2xl font-black uppercase text-text-main mb-2">Request Sent!</h2>
        <p class="text-text-muted font-medium max-w-md mx-auto mb-2">
            Your quotation request <strong class="text-primary">#<?php echo (int)$quote_sent_id; ?></strong> has been submitted.
            A confirmation has been emailed to you, and our sales team will get back to you with pricing shortly.
        </p>
        <a href="wholesale/" class="inline-flex items-center gap-2 mt-6 px-8 py-3 bg-primary text-white font-bold uppercase rounded-full hover:shadow-lg hover:-translate-y-1 transition-all">
            <span class="material-symbols-outlined text-sm">storefront</span> Back to Wholesale
        </a>
    </div>
    <?php else: ?>

    <?php if ($quote_error): ?>
    <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-200 shadow-sm flex items-center gap-2">
        <span class="material-symbols-outlined">error</span>
        <?php echo htmlspecialchars($quote_error); ?>
    </div>
    <?php endif; ?>

    <?php if (empty($list_items)): ?>
        <div class="text-center py-20 bg-surface-light rounded-xl border border-dashed border-border-light">
            <span class="material-symbols-outlined text-6xl text-text-muted mb-4">playlist_remove</span>
            <p class="text-xl text-text-muted font-bold">Your quotation list is empty.</p>
            <a href="wholesale/" class="inline-block mt-6 px-8 py-3 bg-primary text-white font-bold uppercase rounded-full hover:shadow-lg hover:-translate-y-1 transition-all">Browse Wholesale Products</a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- List Items -->
            <div class="lg:col-span-2 space-y-6">
                <div class="hidden sm:grid grid-cols-12 gap-4 text-sm font-bold text-text-muted uppercase tracking-wider pb-4 border-b border-border-light">
                    <div class="col-span-7">Product</div>
                    <div class="col-span-3 text-center">Qty</div>
                    <div class="col-span-2 text-right">Remove</div>
                </div>

                <?php foreach ($list_items as $item): ?>
                <div class="flex flex-col sm:grid sm:grid-cols-12 gap-4 items-center p-4 bg-white rounded-xl border border-border-light shadow-sm hover:shadow-md transition-shadow">
                    <!-- Product Info -->
                    <div class="col-span-7 flex items-center gap-4 w-full">
                        <img src="<?php echo $item['image']; ?>" class="w-20 h-20 object-contain p-2 bg-background-light rounded-lg border border-border-light" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-widest text-secondary"><?php echo htmlspecialchars($item['cat_name'] ?? ''); ?></p>
                            <h3 class="font-bold text-lg text-text-main line-clamp-1"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <?php if (!empty($item['item_code'])): ?>
                            <p class="text-xs font-mono text-text-muted"><?php echo htmlspecialchars($item['item_code']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quantity -->
                    <div class="col-span-3 flex justify-center w-full sm:w-auto">
                        <form action="wholesale/list" method="POST" class="flex items-center">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" class="w-20 bg-background-light border border-border-light rounded text-center text-text-main focus:ring-primary h-10 font-bold" onchange="this.form.submit()">
                        </form>
                    </div>

                    <!-- Remove -->
                    <div class="col-span-2 flex justify-end w-full sm:w-auto">
                        <form action="wholesale/list" method="POST">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="p-2 text-text-muted hover:text-red-500 transition-colors" title="Remove">
                                <span class="material-symbols-outlined">delete</span>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>

                <a href="wholesale/" class="inline-flex items-center gap-2 text-sm font-bold text-text-muted hover:text-primary transition-colors">
                    <span class="material-symbols-outlined text-base">arrow_back</span> Continue Browsing
                </a>
            </div>

            <!-- Request Quote Form -->
            <div class="lg:col-span-1" id="request">
                <div class="bg-white p-8 rounded-2xl border border-border-light sticky top-24 shadow-lg">
                    <h3 class="text-xl font-black uppercase tracking-tight text-primary mb-2 flex items-center gap-2">
                        <span class="material-symbols-outlined">request_quote</span>
                        Request Quote
                    </h3>
                    <p class="text-sm text-text-muted mb-6"><?php echo count($list_items); ?> product<?php echo count($list_items) !== 1 ? 's' : ''; ?>, <?php echo $total_qty; ?> item<?php echo $total_qty !== 1 ? 's' : ''; ?> total. Fill in your details and we'll email you a quotation.</p>

                    <form method="POST" action="wholesale/list" class="space-y-5">
                        <input type="hidden" name="submit_quote" value="1">
                        <div>
                            <label class="block text-sm font-bold text-text-muted mb-2">Company Name <span class="text-red-500">*</span></label>
                            <input type="text" name="company_name" required
                                   class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                   placeholder="Your company">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-text-muted mb-2">Contact Person</label>
                            <input type="text" name="contact_name"
                                   class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                   placeholder="Full name (optional)">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-text-muted mb-2">Email Address <span class="text-red-500">*</span></label>
                            <input type="email" name="email" required
                                   class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                   placeholder="you@company.com">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-text-muted mb-2">Mobile Number <span class="text-red-500">*</span></label>
                            <input type="tel" name="phone" required
                                   class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                   placeholder="+971 50 000 0000">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-text-muted mb-2">Message</label>
                            <textarea name="message" rows="3"
                                      class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                      placeholder="Delivery location, target quantities, deadlines... (optional)"></textarea>
                        </div>
                        <button id="send-quote-btn" type="submit" class="w-full py-4 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-1 transition-all shadow-primary/20 flex items-center justify-center gap-2">
                            Send Quotation Request
                            <span class="material-symbols-outlined">send</span>
                        </button>
                        <p class="text-xs text-text-muted text-center">You'll receive a copy of the request by email.</p>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php endif; ?>
</main>

<!-- Quote Processing Overlay - same pattern as the checkout page -->
<div id="quote-overlay" class="hidden fixed inset-0 z-50 flex flex-col items-center justify-center bg-white/90 backdrop-blur-sm">
    <div class="text-center px-8 max-w-sm w-full">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 mb-6">
            <span class="material-symbols-outlined text-4xl text-primary animate-spin" style="animation-duration:1.2s;">autorenew</span>
        </div>
        <h3 class="text-xl font-black uppercase text-slate-900 mb-2">Sending Your Request</h3>
        <p class="text-slate-500 text-sm mb-6">Please wait, do not refresh or go back…</p>
        <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
            <div id="quote-progress-bar" class="h-2 bg-primary rounded-full" style="width:0%;transition:width 0.4s ease;"></div>
        </div>
        <p id="quote-progress-label" class="text-xs text-slate-400 mt-3">Saving request…</p>
    </div>
</div>

<script>
(function () {
    var btn = document.getElementById('send-quote-btn');
    if (!btn) return;
    var form    = btn.closest('form');
    var overlay = document.getElementById('quote-overlay');
    var bar     = document.getElementById('quote-progress-bar');
    var label   = document.getElementById('quote-progress-label');

    var steps = [
        [15,  'Saving request…'],
        [40,  'Preparing your item list…'],
        [65,  'Sending confirmation email…'],
        [85,  'Notifying our sales team…'],
        [95,  'Almost done…'],
    ];
    var stepIndex = 0;

    function advanceBar() {
        if (stepIndex >= steps.length) return;
        var s = steps[stepIndex++];
        bar.style.width   = s[0] + '%';
        label.textContent = s[1];
        setTimeout(advanceBar, 1800);
    }

    form.addEventListener('submit', function () {
        if (!form.checkValidity()) return; // let the browser show its validation messages
        btn.disabled = true;
        overlay.classList.remove('hidden');
        advanceBar();
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
