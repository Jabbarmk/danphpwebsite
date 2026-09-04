<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

// All POST/redirect actions before any output. The hidden 'qs' field carries
// the active search/filter query string so the redirect can restore it.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login_and_permission('offers');
    $action = $_POST['action'] ?? '';
    $back_qs = '';
    if (!empty($_POST['qs'])) {
        parse_str($_POST['qs'], $back_arr);
        $back_arr = array_intersect_key($back_arr, array_flip(['search', 'category', 'sort']));
        if ($back_arr) $back_qs = '&' . http_build_query($back_arr);
    }

    // Add or update offer on a product
    if ($action === 'save_offer') {
        $pid        = (int)$_POST['product_id'];
        $sale_price = round((float)str_replace(',', '', $_POST['sale_price']), 2);
        if ($pid && $sale_price > 0) {
            $pdo->prepare("UPDATE products SET is_on_offer=1, sale_price=? WHERE id=?")
                ->execute([$sale_price, $pid]);
        }
        header("Location: offers?msg=saved" . $back_qs); exit;
    }

    // Remove offer from a product
    if ($action === 'remove_offer') {
        $pid = (int)$_POST['product_id'];
        $pdo->prepare("UPDATE products SET is_on_offer=0, sale_price=NULL WHERE id=?")
            ->execute([$pid]);
        header("Location: offers?msg=removed" . $back_qs); exit;
    }
}

include 'includes/header.php';
require_permission('offers');

// ---------------------------------------------------------------------------
// Search / filter / sort over the active offers
// ---------------------------------------------------------------------------
$search   = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$sort     = $_GET['sort'] ?? 'newest';

$where  = ["p.is_on_offer = 1"];
$params = [];

if ($search !== '') {
    $where[] = "(p.name LIKE ? OR p.item_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category > 0) {
    // A main category also matches products in its subcategories
    try {
        $sub_stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ? OR parent_id = ?");
        $sub_stmt->execute([$category, $category]);
        $cat_ids = $sub_stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $cat_ids = [$category];
    }
    $where[] = "p.category_id IN (" . implode(',', array_fill(0, count($cat_ids), '?')) . ")";
    $params = array_merge($params, $cat_ids);
}

switch ($sort) {
    case 'discount_high': $orderSql = " ORDER BY (1 - p.sale_price / NULLIF(p.price, 0)) DESC"; break;
    case 'discount_low':  $orderSql = " ORDER BY (1 - p.sale_price / NULLIF(p.price, 0)) ASC"; break;
    case 'price_low':     $orderSql = " ORDER BY p.sale_price ASC"; break;
    case 'price_high':    $orderSql = " ORDER BY p.sale_price DESC"; break;
    case 'name_az':       $orderSql = " ORDER BY p.name ASC"; break;
    default:              $orderSql = " ORDER BY p.id DESC"; $sort = 'newest'; break;
}

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS cat_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE " . implode(" AND ", $where) . $orderSql);
$stmt->execute($params);
$offers = $stmt->fetchAll();

$total_offers = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_on_offer = 1")->fetchColumn();
$is_filtered = $search !== '' || $category > 0;

// Category dropdown - main categories with their subcategories indented
try {
    $allCats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    $mainCats = [];
    $subsByParent = [];
    $hasParentCol = isset($allCats[0]['parent_id']);
    foreach ($allCats as $c) {
        if (!$hasParentCol || $c['parent_id'] === null) $mainCats[] = $c;
        else $subsByParent[$c['parent_id']][] = $c;
    }
} catch (PDOException $e) {
    $mainCats = [];
    $subsByParent = [];
}

// Active filters, embedded in the action forms so redirects keep them
$filter_qs = http_build_query(array_filter([
    'search' => $search, 'category' => $category ?: null,
    'sort' => $sort !== 'newest' ? $sort : null,
]));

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
        <span class="text-sm font-bold text-slate-500 normal-case italic"><?php echo $total_offers; ?> active</span>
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

<!-- Search & Filters -->
<div class="bg-surface-dark rounded-xl border border-border-dark p-4 mb-6">
    <form method="GET" action="offers" class="flex flex-col lg:flex-row gap-3">
        <div class="relative flex-1">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xl pointer-events-none">search</span>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search offers by product name or item code..."
                   class="w-full bg-background-dark border border-border-dark rounded-lg pl-11 pr-4 py-3 text-white text-sm focus:outline-none focus:border-primary transition-colors">
        </div>
        <select name="category" onchange="this.form.submit()" class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-sm focus:outline-none focus:border-primary transition-colors cursor-pointer lg:w-56">
            <option value="">All Categories</option>
            <?php foreach ($mainCats as $mc): ?>
            <option value="<?php echo $mc['id']; ?>" <?php echo $category == $mc['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($mc['name']); ?></option>
                <?php foreach ($subsByParent[$mc['id']] ?? [] as $sc): ?>
                <option value="<?php echo $sc['id']; ?>" <?php echo $category == $sc['id'] ? 'selected' : ''; ?>>&nbsp;&nbsp;&mdash; <?php echo htmlspecialchars($sc['name']); ?></option>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </select>
        <select name="sort" onchange="this.form.submit()" class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-sm focus:outline-none focus:border-primary transition-colors cursor-pointer lg:w-52">
            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
            <option value="discount_high" <?php echo $sort === 'discount_high' ? 'selected' : ''; ?>>Discount: High to Low</option>
            <option value="discount_low" <?php echo $sort === 'discount_low' ? 'selected' : ''; ?>>Discount: Low to High</option>
            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Sale Price: Low to High</option>
            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Sale Price: High to Low</option>
            <option value="name_az" <?php echo $sort === 'name_az' ? 'selected' : ''; ?>>Name: A to Z</option>
        </select>
        <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase text-sm hover:brightness-110 transition-all flex items-center justify-center gap-2">
            <span class="material-symbols-outlined text-base">filter_alt</span> Filter
        </button>
        <?php if ($is_filtered): ?>
        <a href="offers" class="px-4 py-3 rounded-lg bg-background-dark border border-border-dark text-slate-400 font-bold text-sm hover:text-red-400 hover:border-red-500/50 transition-all flex items-center justify-center gap-1" title="Clear filters">
            <span class="material-symbols-outlined text-base">filter_alt_off</span> Reset
        </a>
        <?php endif; ?>
    </form>
    <p class="text-xs text-slate-500 mt-3 px-1">
        Showing <strong class="text-slate-400"><?php echo count($offers); ?></strong> of <strong class="text-slate-400"><?php echo $total_offers; ?></strong> active offers<?php echo $is_filtered ? ' (filtered)' : ''; ?>.
    </p>
</div>

<!-- Offers Table -->
<?php if (empty($offers)): ?>
<div class="bg-surface-dark rounded-xl border border-border-dark p-16 text-center">
    <span class="material-symbols-outlined text-5xl text-slate-600 mb-3 block"><?php echo $is_filtered ? 'search_off' : 'local_offer'; ?></span>
    <?php if ($is_filtered): ?>
    <p class="font-bold text-slate-400">No offers match your search or filters.</p>
    <a href="offers" class="inline-block mt-3 text-primary font-bold hover:underline text-sm">Clear filters</a>
    <?php else: ?>
    <p class="font-bold text-slate-400">No active offers yet.</p>
    <p class="text-sm text-slate-600 mt-1">Click "Add Offer" to mark a product as on sale.</p>
    <?php endif; ?>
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
                            <input type="hidden" name="qs" value="<?php echo htmlspecialchars($filter_qs); ?>">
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
                                <input type="hidden" name="qs" value="<?php echo htmlspecialchars($filter_qs); ?>">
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
        preview.style.color = '#dc2626';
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
