<?php
include 'includes/header.php';
require_permission('products');

// Stock column: NULL = not tracked, number = remaining qty (see product_form)
try { $pdo->exec("ALTER TABLE products ADD COLUMN stock INT DEFAULT NULL AFTER sale_price"); } catch (PDOException $e) {}

// Handle Delete - keep the active search/filter when redirecting back
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $back = $_GET;
    unset($back['action'], $back['id']);
    $qs = http_build_query($back);
    echo "<script>window.location.href='products.php" . ($qs ? '?' . addslashes($qs) : '') . "';</script>";
}

// ---------------------------------------------------------------------------
// Search / filter / sort
// ---------------------------------------------------------------------------
$search   = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$flag     = $_GET['flag'] ?? '';
$sort     = $_GET['sort'] ?? 'newest';

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = "(p.name LIKE ? OR p.item_code LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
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

if ($flag === 'featured')  $where[] = "p.is_featured = 1";
elseif ($flag === 'offer') $where[] = "p.is_on_offer = 1";
elseif ($flag === 'sale')  $where[] = "p.sale_price IS NOT NULL AND p.sale_price > 0";
elseif ($flag === 'nocode') $where[] = "(p.item_code IS NULL OR p.item_code = '')";
elseif ($flag === 'outofstock') $where[] = "p.stock IS NOT NULL AND p.stock <= 0";
elseif ($flag === 'lowstock') $where[] = "p.stock IS NOT NULL AND p.stock > 0 AND p.stock <= 10";

$whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

switch ($sort) {
    case 'name_az':    $orderSql = " ORDER BY p.name ASC"; break;
    case 'name_za':    $orderSql = " ORDER BY p.name DESC"; break;
    case 'price_low':  $orderSql = " ORDER BY p.price ASC"; break;
    case 'price_high': $orderSql = " ORDER BY p.price DESC"; break;
    default:           $orderSql = " ORDER BY p.id DESC"; $sort = 'newest'; break;
}

// Fetch Products
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id" . $whereSql . $orderSql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$total_products = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$is_filtered = $search !== '' || $category > 0 || $flag !== '';

// Inventory summary for the cards on top of the page
try {
    $summary = $pdo->query("
        SELECT COUNT(*) AS total,
               COALESCE(SUM(stock IS NULL), 0)                                   AS untracked,
               COALESCE(SUM(stock IS NOT NULL AND stock <= 0), 0)                AS out_of_stock,
               COALESCE(SUM(stock IS NOT NULL AND stock > 0 AND stock <= 10), 0) AS low_stock,
               COALESCE(SUM(CASE WHEN stock > 0 THEN stock ELSE 0 END), 0)       AS total_units,
               COALESCE(SUM(CASE WHEN stock > 0 THEN stock * COALESCE(sale_price, price) ELSE 0 END), 0) AS stock_value,
               COALESCE(SUM(is_on_offer = 1), 0)                                 AS on_offer
        FROM products
    ")->fetch();
} catch (PDOException $e) {
    $summary = ['total' => $total_products, 'untracked' => 0, 'out_of_stock' => 0,
                'low_stock' => 0, 'total_units' => 0, 'stock_value' => 0, 'on_offer' => 0];
}
$in_stock_count = $summary['total'] - $summary['out_of_stock'];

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

// Query string of the active filters, appended to delete links so the redirect
// can restore them
$filter_qs = http_build_query(array_filter([
    'search' => $search, 'category' => $category ?: null,
    'flag' => $flag ?: null, 'sort' => $sort !== 'newest' ? $sort : null,
]));
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">inventory_2</span>
        Products
    </h2>
    <a href="product_form" class="bg-primary text-background-dark font-black uppercase text-sm px-6 py-3 rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20 flex items-center gap-2">
        <span class="material-symbols-outlined text-lg">add</span>
        Add Product
    </a>
</div>

<!-- Inventory Summary -->
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <a href="products" class="bg-surface-dark rounded-xl border border-border-dark p-5 hover:border-primary transition-colors group">
        <div class="flex items-center justify-between mb-2">
            <span class="material-symbols-outlined text-primary">inventory_2</span>
        </div>
        <p class="text-2xl font-black text-white"><?php echo (int)$summary['total']; ?></p>
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500 group-hover:text-primary transition-colors">Total Products</p>
    </a>
    <div class="bg-surface-dark rounded-xl border border-border-dark p-5">
        <div class="flex items-center justify-between mb-2">
            <span class="material-symbols-outlined text-green-400">check_circle</span>
        </div>
        <p class="text-2xl font-black text-white"><?php echo (int)$in_stock_count; ?></p>
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Available <span class="text-slate-600 normal-case">(<?php echo (int)$summary['untracked']; ?> untracked)</span></p>
    </div>
    <a href="products?flag=lowstock" class="bg-surface-dark rounded-xl border <?php echo $summary['low_stock'] > 0 ? 'border-yellow-400/40' : 'border-border-dark'; ?> p-5 hover:border-yellow-400 transition-colors group">
        <div class="flex items-center justify-between mb-2">
            <span class="material-symbols-outlined text-yellow-400">warning</span>
        </div>
        <p class="text-2xl font-black text-white"><?php echo (int)$summary['low_stock']; ?></p>
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500 group-hover:text-yellow-400 transition-colors">Low Stock (&le;10)</p>
    </a>
    <a href="products?flag=outofstock" class="bg-surface-dark rounded-xl border <?php echo $summary['out_of_stock'] > 0 ? 'border-red-500/40' : 'border-border-dark'; ?> p-5 hover:border-red-500 transition-colors group">
        <div class="flex items-center justify-between mb-2">
            <span class="material-symbols-outlined text-red-400">production_quantity_limits</span>
        </div>
        <p class="text-2xl font-black text-white"><?php echo (int)$summary['out_of_stock']; ?></p>
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500 group-hover:text-red-400 transition-colors">Out of Stock</p>
    </a>
    <div class="bg-surface-dark rounded-xl border border-border-dark p-5">
        <div class="flex items-center justify-between mb-2">
            <span class="material-symbols-outlined text-primary">numbers</span>
        </div>
        <p class="text-2xl font-black text-white"><?php echo number_format((int)$summary['total_units']); ?></p>
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Units in Stock</p>
    </div>
    <div class="bg-surface-dark rounded-xl border border-border-dark p-5">
        <div class="flex items-center justify-between mb-2">
            <span class="material-symbols-outlined text-green-400">payments</span>
        </div>
        <p class="text-2xl font-black text-white"><?php echo CURRENCY . number_format((float)$summary['stock_value'], 0); ?></p>
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Stock Value</p>
    </div>
</div>

<!-- Search & Filters -->
<div class="bg-surface-dark rounded-xl border border-border-dark p-4 mb-6">
    <form method="GET" action="products" class="flex flex-col lg:flex-row gap-3">
        <div class="relative flex-1">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xl pointer-events-none">search</span>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, item code or description..."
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
        <select name="flag" onchange="this.form.submit()" class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-sm focus:outline-none focus:border-primary transition-colors cursor-pointer lg:w-44">
            <option value="">All Products</option>
            <option value="featured" <?php echo $flag === 'featured' ? 'selected' : ''; ?>>Featured</option>
            <option value="offer" <?php echo $flag === 'offer' ? 'selected' : ''; ?>>On Offer</option>
            <option value="sale" <?php echo $flag === 'sale' ? 'selected' : ''; ?>>Has Sale Price</option>
            <option value="nocode" <?php echo $flag === 'nocode' ? 'selected' : ''; ?>>Missing Item Code</option>
            <option value="outofstock" <?php echo $flag === 'outofstock' ? 'selected' : ''; ?>>Out of Stock</option>
            <option value="lowstock" <?php echo $flag === 'lowstock' ? 'selected' : ''; ?>>Low Stock (&le;10)</option>
        </select>
        <select name="sort" onchange="this.form.submit()" class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-sm focus:outline-none focus:border-primary transition-colors cursor-pointer lg:w-48">
            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
            <option value="name_az" <?php echo $sort === 'name_az' ? 'selected' : ''; ?>>Name: A to Z</option>
            <option value="name_za" <?php echo $sort === 'name_za' ? 'selected' : ''; ?>>Name: Z to A</option>
            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
        </select>
        <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase text-sm hover:brightness-110 transition-all flex items-center justify-center gap-2">
            <span class="material-symbols-outlined text-base">filter_alt</span> Filter
        </button>
        <?php if ($is_filtered): ?>
        <a href="products" class="px-4 py-3 rounded-lg bg-background-dark border border-border-dark text-slate-400 font-bold text-sm hover:text-red-400 hover:border-red-500/50 transition-all flex items-center justify-center gap-1" title="Clear filters">
            <span class="material-symbols-outlined text-base">filter_alt_off</span> Reset
        </a>
        <?php endif; ?>
    </form>
    <p class="text-xs text-slate-500 mt-3 px-1">
        Showing <strong class="text-slate-400"><?php echo count($products); ?></strong> of <strong class="text-slate-400"><?php echo $total_products; ?></strong> products<?php echo $is_filtered ? ' (filtered)' : ''; ?>.
    </p>
</div>

<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">Image</th>
                    <th class="px-6 py-4">Code</th>
                    <th class="px-6 py-4">Name</th>
                    <th class="px-6 py-4">Category</th>
                    <th class="px-6 py-4">Price</th>
                    <th class="px-6 py-4">Stock</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php if (empty($products)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center">
                        <span class="material-symbols-outlined text-4xl text-slate-500 mb-2 block">search_off</span>
                        <p class="text-slate-400 font-bold">No products match your search or filters.</p>
                        <a href="products" class="inline-block mt-3 text-primary font-bold hover:underline text-sm">Clear filters</a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                <tr class="hover:bg-white/5 transition-colors group">
<td class="px-6 py-4">
                        <img src="<?php echo preg_match('/^http/', $product['image']) ? $product['image'] : '../' . $product['image']; ?>" class="h-12 w-12 object-cover rounded bg-slate-800" alt="Product">
                    </td>
                    <td class="px-6 py-4 font-mono text-slate-300 text-xs">
                        <?php echo !empty($product['item_code']) ? htmlspecialchars($product['item_code']) : '<span class="text-slate-600">—</span>'; ?>
                    </td>
                    <td class="px-6 py-4 font-bold text-white group-hover:text-primary transition-colors">
                        <?php echo htmlspecialchars($product['name']); ?>
                    </td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($product['category_name']); ?></td>
                    <td class="px-6 py-4 font-bold text-white"><?php echo CURRENCY . number_format($product['price'], 2); ?></td>
                    <td class="px-6 py-4">
                        <?php if (!isset($product['stock']) || $product['stock'] === null): ?>
                            <span class="text-slate-500" title="Not tracked">—</span>
                        <?php elseif ((int)$product['stock'] <= 0): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-500/20 text-red-400 border border-red-500/30">Out of Stock</span>
                        <?php elseif ((int)$product['stock'] <= 10): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-yellow-500/10 text-yellow-400 border border-yellow-400/30"><?php echo (int)$product['stock']; ?> left</span>
                        <?php else: ?>
                            <span class="font-bold text-green-400"><?php echo (int)$product['stock']; ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="product_form?id=<?php echo $product['id']; ?>" class="p-2 text-slate-400 hover:text-white bg-background-dark rounded hover:bg-slate-700 transition-colors">
                                <span class="material-symbols-outlined text-sm">edit</span>
                            </a>
                            <a href="products?action=delete&id=<?php echo $product['id']; ?><?php echo $filter_qs ? '&' . htmlspecialchars($filter_qs) : ''; ?>" onclick="return confirm('Are you sure?')" class="p-2 text-slate-400 hover:text-red-500 bg-background-dark rounded hover:bg-red-500/10 transition-colors">
                                <span class="material-symbols-outlined text-sm">delete</span>
                            </a>
                        </div>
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
