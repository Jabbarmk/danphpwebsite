<?php
$page_title = 'Wholesale';
include __DIR__ . '/../includes/header.php';

// Build Query (same catalogue as the retail shop - prices are simply not shown)
$where = [];
$params = [];
$sql = "SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%" . $_GET['search'] . "%";
    $params[] = "%" . $_GET['search'] . "%";
}

if (isset($_GET['category']) && !empty($_GET['category'])) {
    try {
        $sub_stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ? OR parent_id = ?");
        $sub_stmt->execute([$_GET['category'], $_GET['category']]);
        $cat_ids = $sub_stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $cat_ids = [(int)$_GET['category']];
    }
    if (!empty($cat_ids)) {
        $placeholders = implode(',', array_fill(0, count($cat_ids), '?'));
        $where[] = "p.category_id IN ($placeholders)";
        $params = array_merge($params, $cat_ids);
    }
}

$whereSql = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";
$sql .= $whereSql;

// Total matching products, so we know how many pages there are
try {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM products p" . $whereSql);
    $count_stmt->execute($params);
    $total_products = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    $total_products = 0;
}

// Pagination
$per_page    = 24;
$total_pages = max(1, (int)ceil($total_products / $per_page));
$page        = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$offset      = ($page - 1) * $per_page;

// Sorting - no price sorting on the wholesale catalogue
$sort = $_GET['sort'] ?? 'newest';
switch ($sort) {
    case 'name_az':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'name_za':
        $sql .= " ORDER BY p.name DESC";
        break;
    case 'rating':
        $sql .= " ORDER BY p.rating DESC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

// Both values are cast to int above, so inlining them is safe - LIMIT/OFFSET
// can't take bound parameters while emulated prepares are off.
$sql .= " LIMIT $per_page OFFSET $offset";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
    $error = "Error fetching products.";
}

// Build a page URL that keeps the current search / category / sort filters.
// Written against the site root because the shared header sets <base href="../">.
function page_url($n) {
    $q = $_GET;
    $q['page'] = $n;
    return 'wholesale/?' . http_build_query($q);
}

// Get Categories with hierarchy for sidebar
try {
    $allCatsRaw = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    $sidebarMainCats = [];
    $sidebarSubsByParent = [];
    $hasParentCol = isset($allCatsRaw[0]['parent_id']);
    foreach ($allCatsRaw as $c) {
        if (!$hasParentCol || $c['parent_id'] === null) $sidebarMainCats[] = $c;
        else $sidebarSubsByParent[$c['parent_id']][] = $c;
    }
} catch (PDOException $e) {
    $sidebarMainCats = [];
    $sidebarSubsByParent = [];
}

$quote_list = $_SESSION['quote_list'] ?? [];
?>

<main class="max-w-[1440px] mx-auto px-6 py-6 min-h-screen">
    <!-- Breadcrumbs -->
    <div class="flex items-center gap-2 text-sm text-text-muted mb-6">
        <a class="hover:text-primary flex items-center gap-1 font-bold" href="./"><span class="material-symbols-outlined text-base">home</span>Home</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-text-main font-bold">Wholesale</span>
    </div>

    <!-- Wholesale Banner -->
    <div class="relative overflow-hidden rounded-2xl mb-10 shadow-xl" style="min-height:200px;">
        <img src="<?php echo htmlspecialchars(!empty($site_settings['wholesale_cover']) ? $site_settings['wholesale_cover'] : 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?w=1400&q=80'); ?>" alt="Wholesale Banner" class="absolute inset-0 w-full h-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-r from-primary/90 to-primary/40"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center gap-6 px-10 py-12">
            <div class="flex-1">
                <h1 class="text-4xl md:text-5xl font-black uppercase text-white tracking-tight mb-2">Wholesale <span class="text-secondary">Catalogue</span></h1>
                <p class="text-white/80 text-lg max-w-xl">Build your list of products and request a quotation. Our sales team will reply with special wholesale pricing.</p>
            </div>
            <a href="wholesale/list" class="shrink-0 self-start md:self-center h-14 px-8 rounded-full bg-white text-primary font-black text-sm uppercase tracking-wider hover:bg-secondary hover:text-white transition-all flex items-center gap-2 shadow-lg">
                <span class="material-symbols-outlined">request_quote</span>
                Request Quote
            </a>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <aside class="w-full lg:w-64 shrink-0">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-black uppercase text-primary">Filters</h2>
                <a href="wholesale/" class="text-xs font-bold text-secondary uppercase tracking-wider hover:text-primary">Reset All</a>
            </div>
            <div class="space-y-8">
                <!-- Search -->
                <div>
                    <span class="font-bold flex items-center gap-2 mb-4 text-text-main"><span class="material-symbols-outlined text-primary">search</span>Search</span>
                    <form action="wholesale/" method="GET">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" class="w-full bg-white border border-border-light rounded-lg text-sm focus:ring-2 focus:ring-primary h-11 text-text-main placeholder:text-text-muted transition-all" placeholder="Search...">
                    </form>
                </div>

                <!-- Categories -->
                <div>
                    <span class="font-bold flex items-center gap-2 mb-4 text-text-main"><span class="material-symbols-outlined text-primary">category</span>Category</span>
                    <div class="space-y-1">
                        <?php foreach($sidebarMainCats as $mainCat): ?>
                        <div>
                            <a href="wholesale/?category=<?php echo $mainCat['id']; ?>" class="block px-3 py-2 rounded-lg hover:bg-secondary/10 text-sm font-bold transition-colors <?php echo (isset($_GET['category']) && $_GET['category'] == $mainCat['id']) ? 'bg-primary/10 text-primary' : 'text-text-main'; ?>">
                                <?php echo htmlspecialchars($mainCat['name']); ?>
                            </a>
                            <?php if (!empty($sidebarSubsByParent[$mainCat['id']])): ?>
                            <div class="ml-3 mt-0.5 border-l-2 border-border-light pl-2 space-y-0.5">
                                <?php foreach ($sidebarSubsByParent[$mainCat['id']] as $sub): ?>
                                <a href="wholesale/?category=<?php echo $sub['id']; ?>" class="block px-2 py-1.5 rounded hover:bg-secondary/10 text-xs font-medium transition-colors <?php echo (isset($_GET['category']) && $_GET['category'] == $sub['id']) ? 'text-primary font-bold' : 'text-text-muted'; ?>">
                                    <?php echo htmlspecialchars($sub['name']); ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Product Grid Area -->
        <div class="flex-1">
            <!-- Sorting & Info -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
                <div>
                    <h2 class="text-2xl font-black uppercase text-primary">Wholesale Products</h2>
                    <p class="text-sm text-text-muted mt-1 font-medium">
                        <?php if ($total_products > 0): ?>
                            Showing <?php echo $offset + 1; ?>–<?php echo $offset + count($products); ?>
                            of <?php echo $total_products; ?> items
                            <?php if ($total_pages > 1): ?>
                                <span class="text-text-muted/70">(page <?php echo $page; ?> of <?php echo $total_pages; ?>)</span>
                            <?php endif; ?>
                        <?php else: ?>
                            No items
                        <?php endif; ?>
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-bold text-text-main whitespace-nowrap">Sort by:</span>
                    <form id="sortForm" action="wholesale/" method="GET">
                        <?php if(isset($_GET['search'])): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($_GET['search']); ?>"><?php endif; ?>
                        <?php if(isset($_GET['category'])): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($_GET['category']); ?>"><?php endif; ?>
                        <select name="sort" onchange="document.getElementById('sortForm').submit()" class="bg-white border border-border-light rounded-lg text-sm focus:ring-2 focus:ring-primary h-10 min-w-[160px] text-text-main font-medium cursor-pointer">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest Arrivals</option>
                            <option value="name_az" <?php echo $sort == 'name_az' ? 'selected' : ''; ?>>Name: A to Z</option>
                            <option value="name_za" <?php echo $sort == 'name_za' ? 'selected' : ''; ?>>Name: Z to A</option>
                            <option value="rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>Top Rated</option>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                <?php if (empty($products)): ?>
                    <div class="col-span-full text-center py-20 bg-surface-light rounded-xl border border-dashed border-border-light">
                        <span class="material-symbols-outlined text-4xl text-text-muted mb-2">inventory_2</span>
                        <p class="text-text-muted font-bold">No products found matching your criteria.</p>
                        <a href="wholesale/" class="inline-block mt-4 text-primary font-bold hover:underline">Clear Filters</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $i => $product): ?>
                    <div class="group bg-white rounded-2xl border border-border-light overflow-hidden flex flex-col hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="relative aspect-square overflow-hidden bg-background-light p-4">
                            <img class="w-full h-full object-contain mix-blend-multiply group-hover:scale-110 transition-transform duration-500"
                                 src="<?php echo $product['image']; ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 loading="<?php echo $i < 3 ? 'eager' : 'lazy'; ?>" decoding="async"/>
                        </div>
                        <div class="p-5 flex-1 flex flex-col">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-1"><?php echo htmlspecialchars($product['cat_name']); ?></p>
                            <h3 class="font-bold text-lg mb-2 line-clamp-2 text-text-main group-hover:text-primary transition-colors"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <?php if (!empty($product['item_code'])): ?>
                            <p class="text-xs font-mono text-text-muted mb-2"><?php echo htmlspecialchars($product['item_code']); ?></p>
                            <?php endif; ?>
                            <div class="mt-auto pt-4 border-t border-border-light">
                                <?php $in_list = isset($quote_list[$product['id']]); ?>
                                <button onclick="addToQuote(<?php echo $product['id']; ?>, this)"
                                        class="w-full h-11 flex items-center justify-center gap-2 rounded-full font-black uppercase text-xs tracking-wider transition-all <?php echo $in_list ? 'bg-secondary/10 text-secondary border border-secondary/30' : 'bg-primary text-white hover:bg-secondary shadow-md'; ?>">
                                    <span class="material-symbols-outlined text-base"><?php echo $in_list ? 'check' : 'playlist_add'; ?></span>
                                    <?php echo $in_list ? 'In Quote List' : 'Add to List'; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <!-- Pagination -->
            <nav class="mt-12 flex flex-wrap items-center justify-center gap-2" aria-label="Product pages">

                <?php if ($page > 1): ?>
                <a href="<?php echo htmlspecialchars(page_url($page - 1)); ?>" rel="prev"
                   class="h-11 px-4 flex items-center gap-1 rounded-lg bg-white border border-border-light text-text-main font-bold text-sm hover:border-primary hover:text-primary transition-colors">
                    <span class="material-symbols-outlined text-lg">chevron_left</span>
                    <span class="hidden sm:inline">Prev</span>
                </a>
                <?php else: ?>
                <span class="h-11 px-4 flex items-center gap-1 rounded-lg bg-surface-dark border border-border-light text-text-muted/50 font-bold text-sm cursor-not-allowed">
                    <span class="material-symbols-outlined text-lg">chevron_left</span>
                    <span class="hidden sm:inline">Prev</span>
                </span>
                <?php endif; ?>

                <?php
                // Always show first / last, plus a window of pages around the current one
                $window = [];
                for ($n = 1; $n <= $total_pages; $n++) {
                    if ($n <= 2 || $n > $total_pages - 2 || abs($n - $page) <= 1) $window[] = $n;
                }
                $prev_n = 0;
                foreach ($window as $n):
                    if ($prev_n && $n - $prev_n > 1): ?>
                        <span class="h-11 w-8 flex items-end justify-center pb-3 text-text-muted font-bold select-none">…</span>
                    <?php endif;
                    $prev_n = $n; ?>
                    <?php if ($n == $page): ?>
                    <span aria-current="page"
                          class="h-11 min-w-[2.75rem] px-3 flex items-center justify-center rounded-lg bg-primary text-white font-black text-sm shadow-md shadow-primary/20">
                        <?php echo $n; ?>
                    </span>
                    <?php else: ?>
                    <a href="<?php echo htmlspecialchars(page_url($n)); ?>"
                       class="h-11 min-w-[2.75rem] px-3 flex items-center justify-center rounded-lg bg-white border border-border-light text-text-main font-bold text-sm hover:border-primary hover:text-primary transition-colors">
                        <?php echo $n; ?>
                    </a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($page < $total_pages): ?>
                <a href="<?php echo htmlspecialchars(page_url($page + 1)); ?>" rel="next"
                   class="h-11 px-4 flex items-center gap-1 rounded-lg bg-white border border-border-light text-text-main font-bold text-sm hover:border-primary hover:text-primary transition-colors">
                    <span class="hidden sm:inline">Next</span>
                    <span class="material-symbols-outlined text-lg">chevron_right</span>
                </a>
                <?php else: ?>
                <span class="h-11 px-4 flex items-center gap-1 rounded-lg bg-surface-dark border border-border-light text-text-muted/50 font-bold text-sm cursor-not-allowed">
                    <span class="hidden sm:inline">Next</span>
                    <span class="material-symbols-outlined text-lg">chevron_right</span>
                </span>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Floating "Request Quote" call-to-action (appears once the list has items) -->
<a href="wholesale/list" id="quote-cta"
   class="fixed bottom-24 md:bottom-8 right-6 z-40 h-14 pl-5 pr-6 rounded-full bg-primary text-white font-black text-sm uppercase tracking-wider shadow-2xl hover:bg-secondary hover:-translate-y-1 transition-all items-center gap-2 <?php echo !empty($quote_list) ? 'flex' : 'hidden'; ?>">
    <span class="material-symbols-outlined">request_quote</span>
    Request Quote
    <span class="quote-count-badge flex h-6 w-6 items-center justify-center rounded-full bg-white text-primary text-xs font-black"><?php echo array_sum($quote_list); ?></span>
</a>

<script>
function addToQuote(id, btn) {
    fetch('wholesale/list', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=add&ajax=1&product_id=' + id
    }).then(r => r.json()).then(data => {
        if (data.quote_count !== undefined) {
            document.querySelectorAll('.quote-count-badge').forEach(el => {
                el.textContent = data.quote_count;
                el.classList.remove('hidden');
                el.classList.add('flex');
            });
            var cta = document.getElementById('quote-cta');
            if (cta) { cta.classList.remove('hidden'); cta.classList.add('flex'); }
        }
        if (btn) {
            btn.className = 'w-full h-11 flex items-center justify-center gap-2 rounded-full font-black uppercase text-xs tracking-wider transition-all bg-secondary/10 text-secondary border border-secondary/30';
            btn.innerHTML = '<span class="material-symbols-outlined text-base">check</span>In Quote List';
        }
    }).catch(err => console.error('Error adding to quote list', err));
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
