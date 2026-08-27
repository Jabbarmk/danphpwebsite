<?php
require_once __DIR__ . '/../config.php';

// All POST/redirect actions before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add or update offer on a product
    if ($action === 'save_offer') {
        $pid        = (int)$_POST['product_id'];
        $sale_price = round((float)str_replace(',', '', $_POST['sale_price']), 2);
        if ($pid && $sale_price > 0) {
            $pdo->prepare("UPDATE products SET is_on_offer=1, sale_price=? WHERE id=?")
                ->execute([$sale_price, $pid]);
        }
        header("Location: offers?msg=saved"); exit;
    }

    // Remove offer from a product
    if ($action === 'remove_offer') {
        $pid = (int)$_POST['product_id'];
        $pdo->prepare("UPDATE products SET is_on_offer=0, sale_price=NULL WHERE id=?")
            ->execute([$pid]);
        header("Location: offers?msg=removed"); exit;
    }
}

include 'includes/header.php';

// Fetch current offer products
$offers = $pdo->query("
    SELECT p.*, c.name AS cat_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_on_offer = 1
    ORDER BY p.id DESC
")->fetchAll();

// Fetch all non-offer products for the "add" dropdown
$all_products = $pdo->query("
    SELECT p.id, p.name, p.price, p.image, c.name AS cat_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_on_offer = 0 OR p.is_on_offer IS NULL
    ORDER BY p.name
")->fetchAll();
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">local_offer</span>
        Offers
        <span class="text-sm font-bold text-slate-500 normal-case italic"><?php echo count($offers); ?> active</span>
    </h2>
    <button onclick="document.getElementById('add-offer-panel').classList.toggle('hidden')"
        class="bg-primary text-background-dark font-black uppercase text-sm px-6 py-3 rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20 flex items-center gap-2">
        <span class="material-symbols-outlined text-lg">add</span>Add Offer
    </button>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="mb-6 px-4 py-3 rounded-lg text-sm font-bold flex items-center gap-2 <?php echo $_GET['msg']==='removed' ? 'bg-red-500/20 text-red-400 border border-red-500/30' : 'bg-primary/20 text-primary border border-primary/30'; ?>">
    <span class="material-symbols-outlined text-base"><?php echo $_GET['msg']==='removed' ? 'remove_circle' : 'check_circle'; ?></span>
    <?php echo $_GET['msg']==='saved' ? 'Offer saved successfully.' : 'Offer removed.'; ?>
</div>
<?php endif; ?>

<!-- Add Offer Panel -->
<div id="add-offer-panel" class="hidden mb-8 bg-surface-dark rounded-xl border border-primary/30 overflow-hidden">
    <div class="px-6 py-4 border-b border-border-dark flex items-center justify-between bg-primary/5">
        <h3 class="font-black uppercase text-white flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-primary text-base">add_circle</span>Add New Offer
        </h3>
        <button onclick="document.getElementById('add-offer-panel').classList.add('hidden')" class="text-slate-500 hover:text-white transition-colors">
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>
    <form method="POST" class="p-6 flex flex-col sm:flex-row gap-4 items-end">
        <input type="hidden" name="action" value="save_offer">
        <div class="flex-1">
            <label class="block text-xs font-bold text-slate-400 mb-2 uppercase tracking-wide">Select Product</label>
            <select name="product_id" required id="add-product-select"
                class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors text-sm">
                <option value="">— Choose a product —</option>
                <?php foreach ($all_products as $ap): ?>
                <option value="<?php echo $ap['id']; ?>" data-price="<?php echo $ap['price']; ?>">
                    <?php echo htmlspecialchars($ap['name']); ?> — <?php echo CURRENCY . number_format($ap['price'], 2); ?>
                    <?php echo $ap['cat_name'] ? ' ('.$ap['cat_name'].')' : ''; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="w-48">
            <label class="block text-xs font-bold text-slate-400 mb-2 uppercase tracking-wide">Offer / Sale Price</label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm"><?php echo CURRENCY; ?></span>
                <input type="number" name="sale_price" id="add-sale-price" required step="0.01" min="0.01" placeholder="0.00"
                    class="w-full bg-background-dark border border-border-dark rounded-lg pl-8 pr-4 py-3 text-white focus:outline-none focus:border-primary transition-colors text-sm">
            </div>
            <p id="discount-preview" class="text-xs text-primary font-bold mt-1 h-4"></p>
        </div>
        <button type="submit"
            class="h-12 px-8 bg-primary text-background-dark font-black uppercase text-sm rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20 whitespace-nowrap flex items-center gap-2">
            <span class="material-symbols-outlined text-base">save</span>Save Offer
        </button>
    </form>
</div>

<!-- Offers Table -->
<?php if (empty($offers)): ?>
<div class="bg-surface-dark rounded-xl border border-border-dark p-16 text-center">
    <span class="material-symbols-outlined text-5xl text-slate-600 mb-3 block">local_offer</span>
    <p class="font-bold text-slate-400">No active offers yet.</p>
    <p class="text-sm text-slate-600 mt-1">Click "Add Offer" to mark a product as on sale.</p>
</div>
<?php else: ?>
<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">Product</th>
                    <th class="px-6 py-4">Category</th>
                    <th class="px-6 py-4">Original Price</th>
                    <th class="px-6 py-4">Sale Price</th>
                    <th class="px-6 py-4">Discount</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php foreach ($offers as $offer):
                    $discount = ($offer['sale_price'] && $offer['price']) ? round((1 - $offer['sale_price'] / $offer['price']) * 100) : 0;
                ?>
                <tr class="hover:bg-white/5 transition-colors group" id="row-<?php echo $offer['id']; ?>">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <img src="<?php echo preg_match('/^http/', $offer['image']) ? $offer['image'] : '../' . $offer['image']; ?>"
                                class="h-12 w-12 object-contain rounded bg-slate-800 p-1 border border-border-dark">
                            <span class="font-bold text-white group-hover:text-primary transition-colors"><?php echo htmlspecialchars($offer['name']); ?></span>
                        </div>
                    </td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($offer['cat_name'] ?? '—'); ?></td>
                    <td class="px-6 py-4 line-through text-slate-500"><?php echo CURRENCY . number_format($offer['price'], 2); ?></td>
                    <td class="px-6 py-4">
                        <!-- Inline edit -->
                        <form method="POST" class="flex items-center gap-2" id="edit-form-<?php echo $offer['id']; ?>">
                            <input type="hidden" name="action" value="save_offer">
                            <input type="hidden" name="product_id" value="<?php echo $offer['id']; ?>">
                            <div class="relative">
                                <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-bold"><?php echo CURRENCY; ?></span>
                                <input type="number" name="sale_price" step="0.01" min="0.01"
                                    value="<?php echo number_format($offer['sale_price'], 2, '.', ''); ?>"
                                    class="w-28 bg-background-dark border border-border-dark rounded-lg pl-7 pr-2 py-2 text-white text-sm focus:outline-none focus:border-primary transition-colors"
                                    onchange="this.closest('form').submit()">
                            </div>
                        </form>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-black bg-red-500/20 text-red-400 border border-red-500/30">
                            <?php echo $discount; ?>% OFF
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="../product?id=<?php echo $offer['id']; ?>" target="_blank"
                                class="p-2 text-slate-400 hover:text-primary bg-background-dark rounded hover:bg-primary/10 transition-colors" title="View on store">
                                <span class="material-symbols-outlined text-sm">open_in_new</span>
                            </a>
                            <a href="product_form?id=<?php echo $offer['id']; ?>"
                                class="p-2 text-slate-400 hover:text-white bg-background-dark rounded hover:bg-slate-700 transition-colors" title="Edit product">
                                <span class="material-symbols-outlined text-sm">edit</span>
                            </a>
                            <form method="POST" onsubmit="return confirm('Remove this offer? The product will remain but the sale price will be cleared.')">
                                <input type="hidden" name="action" value="remove_offer">
                                <input type="hidden" name="product_id" value="<?php echo $offer['id']; ?>">
                                <button type="submit" class="p-2 text-slate-400 hover:text-red-500 bg-background-dark rounded hover:bg-red-500/10 transition-colors" title="Remove offer">
                                    <span class="material-symbols-outlined text-sm">remove_circle</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
// Auto-calculate discount preview when adding a new offer
const selectEl = document.getElementById('add-product-select');
const priceEl  = document.getElementById('add-sale-price');
const preview  = document.getElementById('discount-preview');

function updatePreview() {
    const orig = parseFloat(selectEl.selectedOptions[0]?.dataset.price || 0);
    const sale = parseFloat(priceEl.value || 0);
    if (orig > 0 && sale > 0 && sale < orig) {
        const pct = Math.round((1 - sale / orig) * 100);
        preview.textContent = pct + '% OFF (was ' + '<?php echo CURRENCY; ?>' + orig.toFixed(2) + ')';
    } else if (orig > 0 && sale >= orig) {
        preview.textContent = 'Sale price must be less than original';
        preview.style.color = '#f87171';
        return;
    } else {
        preview.textContent = '';
    }
    preview.style.color = '';
}
if (selectEl) selectEl.addEventListener('change', updatePreview);
if (priceEl)  priceEl.addEventListener('input', updatePreview);
</script>

</main>
</body>
</html>
