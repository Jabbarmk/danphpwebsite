<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';
require_once __DIR__ . '/includes/quotation_tables.php';
ensure_quotation_tables($pdo);

$edit_id    = (int)($_GET['id'] ?? 0);
$request_id = (int)($_GET['request_id'] ?? 0);
$error = '';

// Save (create or update) - handled before any HTML so we can redirect to the preview
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_quotation'])) {
    require_login_and_permission('quotes');

    $company     = trim($_POST['company_name'] ?? '');
    $contact     = trim($_POST['contact_name'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $valid_until = trim($_POST['valid_until'] ?? '');
    $tax_percent = (float)($_POST['tax_percent'] ?? 0);
    $notes       = trim($_POST['notes'] ?? '');
    $terms       = trim($_POST['terms'] ?? '');
    $req_link    = (int)($_POST['request_id'] ?? 0);

    // Collect line items - rows without an item name are ignored
    $lines = [];
    $names = $_POST['item_name'] ?? [];
    foreach ($names as $i => $name) {
        $name = trim($name);
        if ($name === '') continue;
        $lines[] = [
            'product_id' => (int)($_POST['product_id'][$i] ?? 0) ?: null,
            'item_name'  => $name,
            'item_code'  => trim($_POST['item_code'][$i] ?? '') ?: null,
            'quantity'   => max(1, (int)($_POST['quantity'][$i] ?? 1)),
            'unit_price' => round(max(0, (float)($_POST['unit_price'][$i] ?? 0)), 2),
        ];
    }

    if ($company === '') {
        $error = "Please enter the company name.";
    } elseif (empty($lines)) {
        $error = "Add at least one item to the quotation.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($edit_id) {
                $stmt = $pdo->prepare("UPDATE quotations SET company_name=?, contact_name=?, email=?, phone=?, valid_until=?, tax_percent=?, notes=?, terms=? WHERE id=?");
                $stmt->execute([$company, $contact ?: null, $email ?: null, $phone ?: null, $valid_until ?: null, $tax_percent, $notes ?: null, $terms ?: null, $edit_id]);
                $pdo->prepare("DELETE FROM quotation_lines WHERE quotation_id = ?")->execute([$edit_id]);
                $quotation_id = $edit_id;
            } else {
                $stmt = $pdo->prepare("INSERT INTO quotations (request_id, company_name, contact_name, email, phone, valid_until, tax_percent, notes, terms, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$req_link ?: null, $company, $contact ?: null, $email ?: null, $phone ?: null, $valid_until ?: null, $tax_percent, $notes ?: null, $terms ?: null, $_SESSION['username'] ?? null]);
                $quotation_id = (int)$pdo->lastInsertId();
            }

            $stmt = $pdo->prepare("INSERT INTO quotation_lines (quotation_id, product_id, item_name, item_code, quantity, unit_price) VALUES (?,?,?,?,?,?)");
            foreach ($lines as $l) {
                $stmt->execute([$quotation_id, $l['product_id'], $l['item_name'], $l['item_code'], $l['quantity'], $l['unit_price']]);
            }

            // A request that now has a quotation is marked as quoted
            if ($req_link) {
                $pdo->prepare("UPDATE quotation_requests SET status = 'quoted' WHERE id = ? AND status = 'pending'")->execute([$req_link]);
            }

            $pdo->commit();
            header("Location: quote_view?id=" . $quotation_id);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Could not save the quotation: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
require_permission('quotes');

// ---------------------------------------------------------------------------
// Prefill data: an existing quotation (edit), an incoming request, or blank
// ---------------------------------------------------------------------------
$quotation = [
    'request_id' => $request_id ?: null, 'company_name' => '', 'contact_name' => '',
    'email' => '', 'phone' => '', 'valid_until' => date('Y-m-d', strtotime('+14 days')),
    'tax_percent' => '5', 'notes' => '',
    // New quotations start from the T&C template (Settings > Quotations, or the built-in one)
    'terms' => default_quotation_terms($site_settings),
];
$prefill_lines = [];

if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
    $stmt->execute([$edit_id]);
    $row = $stmt->fetch();
    if (!$row) { echo "Quotation not found.</main></body></html>"; exit; }
    $quotation = $row;
    $stmt = $pdo->prepare("SELECT * FROM quotation_lines WHERE quotation_id = ? ORDER BY id");
    $stmt->execute([$edit_id]);
    foreach ($stmt->fetchAll() as $l) {
        $prefill_lines[] = [
            'product_id' => $l['product_id'], 'item_name' => $l['item_name'],
            'item_code' => $l['item_code'], 'quantity' => $l['quantity'], 'unit_price' => $l['unit_price'],
        ];
    }
} elseif ($request_id) {
    $stmt = $pdo->prepare("SELECT * FROM quotation_requests WHERE id = ?");
    $stmt->execute([$request_id]);
    $req = $stmt->fetch();
    if ($req) {
        $quotation['company_name'] = $req['company_name'];
        $quotation['contact_name'] = $req['contact_name'];
        $quotation['email']        = $req['email'];
        $quotation['phone']        = $req['phone'];
        // Requested items, defaulting the price from the product catalogue
        $stmt = $pdo->prepare("SELECT qi.*, p.price, p.sale_price FROM quotation_items qi LEFT JOIN products p ON qi.product_id = p.id WHERE qi.quotation_id = ?");
        $stmt->execute([$request_id]);
        foreach ($stmt->fetchAll() as $l) {
            $prefill_lines[] = [
                'product_id' => $l['product_id'], 'item_name' => $l['product_name'],
                'item_code' => $l['item_code'], 'quantity' => $l['quantity'],
                'unit_price' => $l['sale_price'] ?: ($l['price'] ?: 0),
            ];
        }
    }
}

// Product catalogue - the item-name template list, with default code and price
$products = $pdo->query("SELECT id, name, item_code, price, sale_price FROM products ORDER BY name")->fetchAll();
$product_map = [];
foreach ($products as $p) {
    $product_map[$p['name']] = [
        'id'    => (int)$p['id'],
        'code'  => $p['item_code'] ?: '',
        'price' => (float)($p['sale_price'] ?: $p['price']),
    ];
}
?>

<div class="max-w-5xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <a href="quotes" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white hover:border-primary transition-all">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
            <?php echo $edit_id ? 'Edit Quotation <span class="text-primary">' . quotation_number($edit_id) . '</span>' : 'Create <span class="text-primary">Quotation</span>'; ?>
        </h2>
        <?php if ($request_id): ?>
        <span class="ml-auto text-sm text-slate-500">From request <a href="quote_details?id=<?php echo $request_id; ?>" class="text-primary font-bold hover:underline">#<?php echo $request_id; ?></a></span>
        <?php endif; ?>
    </div>

    <?php if ($error): ?>
    <div class="bg-red-500/20 text-red-400 p-4 rounded-lg mb-6 border border-red-500/50 flex items-center gap-2">
        <span class="material-symbols-outlined">error</span>
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST" class="space-y-8">
        <input type="hidden" name="save_quotation" value="1">
        <input type="hidden" name="request_id" value="<?php echo (int)($quotation['request_id'] ?? 0); ?>">

        <!-- Customer -->
        <div class="bg-surface-dark p-8 rounded-xl border border-border-dark">
            <h3 class="text-xl font-bold text-white mb-6 pb-2 border-b border-border-dark">Customer</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Company Name <span class="text-red-400">*</span></label>
                    <input type="text" name="company_name" required value="<?php echo htmlspecialchars($quotation['company_name']); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Contact Person</label>
                    <input type="text" name="contact_name" value="<?php echo htmlspecialchars($quotation['contact_name'] ?? ''); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($quotation['email'] ?? ''); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Mobile Number</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($quotation['phone'] ?? ''); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="bg-surface-dark p-8 rounded-xl border border-border-dark">
            <div class="flex items-center justify-between mb-6 pb-2 border-b border-border-dark">
                <h3 class="text-xl font-bold text-white">Items</h3>
                <p class="text-xs text-slate-500">Start typing an item name to pick from your products - code and price fill in automatically and stay editable.</p>
            </div>

            <div class="hidden md:grid grid-cols-12 gap-3 px-1 pb-2 text-xs uppercase font-bold text-slate-500">
                <div class="col-span-5">Item Name</div>
                <div class="col-span-2">Item Code</div>
                <div class="col-span-1 text-center">Qty</div>
                <div class="col-span-2 text-right">Unit Price (<?php echo CURRENCY; ?>)</div>
                <div class="col-span-1 text-right">Total</div>
                <div class="col-span-1"></div>
            </div>

            <div id="line-items" class="space-y-3"></div>

            <button type="button" onclick="addRow()" class="mt-4 flex items-center gap-2 px-4 py-2 rounded-lg bg-background-dark border border-border-dark text-slate-400 hover:text-primary hover:border-primary font-bold text-sm transition-all">
                <span class="material-symbols-outlined text-base">add</span> Add Item
            </button>

            <!-- Totals -->
            <div class="mt-8 pt-6 border-t border-border-dark flex flex-col items-end gap-2 text-sm">
                <div class="flex items-center gap-8">
                    <span class="text-slate-400 font-bold">Subtotal</span>
                    <span id="sum-subtotal" class="text-white font-bold w-32 text-right"><?php echo CURRENCY; ?>0.00</span>
                </div>
                <div class="flex items-center gap-8">
                    <span class="text-slate-400 font-bold flex items-center gap-2">
                        VAT
                        <input type="number" name="tax_percent" step="0.01" min="0" max="100" value="<?php echo htmlspecialchars($quotation['tax_percent']); ?>" oninput="recalc()" class="w-20 bg-background-dark border border-border-dark rounded-lg px-2 py-1 text-white text-right focus:outline-none focus:border-primary transition-colors">%
                    </span>
                    <span id="sum-vat" class="text-white font-bold w-32 text-right"><?php echo CURRENCY; ?>0.00</span>
                </div>
                <div class="flex items-center gap-8 text-lg mt-2 pt-2 border-t border-border-dark">
                    <span class="text-white font-black uppercase">Grand Total</span>
                    <span id="sum-total" class="text-primary font-black w-32 text-right"><?php echo CURRENCY; ?>0.00</span>
                </div>
            </div>
        </div>

        <!-- Terms -->
        <div class="bg-surface-dark p-8 rounded-xl border border-border-dark">
            <h3 class="text-xl font-bold text-white mb-6 pb-2 border-b border-border-dark">Terms</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Valid Until</label>
                    <input type="date" name="valid_until" value="<?php echo htmlspecialchars($quotation['valid_until'] ?? ''); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-400 mb-2">Terms &amp; Conditions</label>
                    <textarea name="terms" rows="7" placeholder="One condition per line. Shown on the quotation document above the signatures." class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-sm focus:outline-none focus:border-primary transition-colors"><?php echo htmlspecialchars($quotation['terms'] ?? ''); ?></textarea>
                    <p class="text-xs text-slate-500 mt-1">Prefilled from the template in <a href="settings" class="text-primary hover:underline">Settings &rarr; Quotations</a> - edit freely for this quotation.</p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-400 mb-2">Notes <span class="text-slate-600 font-normal">(optional)</span></label>
                    <textarea name="notes" rows="2" placeholder="Any extra remarks for this customer, e.g. delivery notes." class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors"><?php echo htmlspecialchars($quotation['notes'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-4">
            <a href="quotes" class="px-6 py-3 rounded-lg bg-surface-dark border border-border-dark text-slate-400 font-bold uppercase hover:text-white transition-all">Cancel</a>
            <button type="submit" class="px-8 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20 flex items-center gap-2">
                <span class="material-symbols-outlined">save</span>
                Save &amp; Preview
            </button>
        </div>
    </form>
</div>

<datalist id="product-list">
    <?php foreach ($products as $p): ?>
    <option value="<?php echo htmlspecialchars($p['name']); ?>"></option>
    <?php endforeach; ?>
</datalist>

<script>
const PRODUCTS = <?php echo json_encode($product_map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const CURRENCY_SYMBOL = '<?php echo CURRENCY; ?>';
const PREFILL = <?php echo json_encode($prefill_lines, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function esc(s) {
    return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function addRow(data) {
    data = data || {product_id: '', item_name: '', item_code: '', quantity: 1, unit_price: ''};
    const row = document.createElement('div');
    row.className = 'grid grid-cols-12 gap-3 items-center';
    row.innerHTML = `
        <input type="hidden" name="product_id[]" value="${esc(data.product_id)}">
        <div class="col-span-12 md:col-span-5">
            <input type="text" name="item_name[]" list="product-list" value="${esc(data.item_name)}" placeholder="Item name..." autocomplete="off"
                   onchange="applyTemplate(this)"
                   class="w-full bg-background-dark border border-border-dark rounded-lg px-3 py-2.5 text-white text-sm focus:outline-none focus:border-primary transition-colors">
        </div>
        <div class="col-span-4 md:col-span-2">
            <input type="text" name="item_code[]" value="${esc(data.item_code)}" placeholder="Code"
                   class="w-full bg-background-dark border border-border-dark rounded-lg px-3 py-2.5 text-white text-sm font-mono focus:outline-none focus:border-primary transition-colors">
        </div>
        <div class="col-span-3 md:col-span-1">
            <input type="number" name="quantity[]" min="1" value="${esc(data.quantity)}" oninput="recalc()"
                   class="w-full bg-background-dark border border-border-dark rounded-lg px-2 py-2.5 text-white text-sm text-center focus:outline-none focus:border-primary transition-colors">
        </div>
        <div class="col-span-3 md:col-span-2">
            <input type="number" name="unit_price[]" min="0" step="0.01" value="${esc(data.unit_price)}" placeholder="0.00" oninput="recalc()"
                   class="w-full bg-background-dark border border-border-dark rounded-lg px-2 py-2.5 text-white text-sm text-right focus:outline-none focus:border-primary transition-colors">
        </div>
        <div class="col-span-1 md:col-span-1 text-right text-sm font-bold text-primary line-total whitespace-nowrap">${CURRENCY_SYMBOL}0.00</div>
        <div class="col-span-1 text-right">
            <button type="button" onclick="this.closest('.grid').remove(); recalc();" class="p-2 text-slate-500 hover:text-red-500 transition-colors" title="Remove item">
                <span class="material-symbols-outlined text-base">delete</span>
            </button>
        </div>`;
    document.getElementById('line-items').appendChild(row);
    recalc();
}

// When an item name matches a product, fill in its code, price and product id
function applyTemplate(input) {
    const row = input.closest('.grid');
    const p = PRODUCTS[input.value];
    if (p) {
        row.querySelector('input[name="product_id[]"]').value = p.id;
        row.querySelector('input[name="item_code[]"]').value = p.code;
        row.querySelector('input[name="unit_price[]"]').value = p.price.toFixed(2);
    } else {
        row.querySelector('input[name="product_id[]"]').value = '';
    }
    recalc();
}

function recalc() {
    let subtotal = 0;
    document.querySelectorAll('#line-items > .grid').forEach(row => {
        const qty   = parseFloat(row.querySelector('input[name="quantity[]"]').value) || 0;
        const price = parseFloat(row.querySelector('input[name="unit_price[]"]').value) || 0;
        const total = qty * price;
        subtotal += total;
        row.querySelector('.line-total').textContent = CURRENCY_SYMBOL + total.toFixed(2);
    });
    const taxPct = parseFloat(document.querySelector('input[name="tax_percent"]').value) || 0;
    const vat = subtotal * taxPct / 100;
    document.getElementById('sum-subtotal').textContent = CURRENCY_SYMBOL + subtotal.toFixed(2);
    document.getElementById('sum-vat').textContent      = CURRENCY_SYMBOL + vat.toFixed(2);
    document.getElementById('sum-total').textContent    = CURRENCY_SYMBOL + (subtotal + vat).toFixed(2);
}

// Initial rows: existing lines, request items, or one blank row
if (PREFILL.length) {
    PREFILL.forEach(l => addRow({
        product_id: l.product_id || '',
        item_name:  l.item_name,
        item_code:  l.item_code || '',
        quantity:   l.quantity,
        unit_price: parseFloat(l.unit_price || 0).toFixed(2),
    }));
} else {
    addRow();
}
</script>

</main>
</body>
</html>
