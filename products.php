<?php
// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    require_once 'config.php';
    $pid     = (int)($_POST['product_id'] ?? 0);
    $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = trim($_POST['comment'] ?? '');
    if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'user') {
        header("Location: login?redirect=products?open_review=$pid"); exit;
    }
    $uid = (int)$_SESSION['user_id'];
    // One review per user per product
    $exists = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
    $exists->execute([$pid, $uid]);
    if ($exists->fetch()) {
        header("Location: products?review_error=duplicate&pid=$pid#reviews-$pid"); exit;
    }
    $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment, is_approved) VALUES (?,?,?,?,0)")
        ->execute([$pid, $uid, $rating, $comment]);
    header("Location: products?review_sent=1#reviews-$pid"); exit;
}

// Function to get product details for AJAX
if (isset($_GET['ajax_product_id'])) {
    require_once 'config.php';
    $pid = $_GET['ajax_product_id'];
    
    $stmt = $pdo->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$pid]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        $stmt_img = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
        $stmt_img->execute([$pid]);
        $images = $stmt_img->fetchAll(PDO::FETCH_COLUMN);
        
        // Prepend main image
        if ($product['image']) {
            array_unshift($images, $product['image']);
        }
        
        $product['images'] = $images;
        
        header('Content-Type: application/json');
        echo json_encode($product);
        exit;
    }
}

$page_title = 'Shop';
include 'includes/header.php';

// Build Query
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
$per_page    = 24;                                          // divides evenly into the 1 / 2 / 3 column grid
$total_pages = max(1, (int)ceil($total_products / $per_page));
$page        = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$offset      = ($page - 1) * $per_page;

// Sorting
$sort = $_GET['sort'] ?? 'newest';
switch ($sort) {
    case 'price_low':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'rating':
        $sql .= " ORDER BY p.rating DESC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

// Fetch only the current page. Both values are cast to int above, so inlining them is
// safe - LIMIT/OFFSET can't take bound parameters while emulated prepares are off.
$sql .= " LIMIT $per_page OFFSET $offset";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
    $error = "Error fetching products.";
}

// Build a page URL that keeps the current search / category / sort filters
function page_url($n) {
    $q = $_GET;
    $q['page'] = $n;
    return 'products?' . http_build_query($q);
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
?>

<main class="max-w-[1440px] mx-auto px-6 py-6 min-h-screen">
    <!-- Breadcrumbs -->
    <div class="flex items-center gap-2 text-sm text-text-muted mb-6">
        <a class="hover:text-primary flex items-center gap-1 font-bold" href="./"><span class="material-symbols-outlined text-base">home</span>Home</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-text-main font-bold">Products</span>
    </div>

    <!-- Shop Banner -->
    <div class="relative overflow-hidden rounded-2xl mb-10 shadow-xl" style="min-height:200px;">
        <img src="<?php echo htmlspecialchars(!empty($site_settings['products_cover']) ? $site_settings['products_cover'] : 'https://images.unsplash.com/photo-1553413077-190dd305871c?w=1400&q=80'); ?>" alt="Products Banner" class="absolute inset-0 w-full h-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-r from-primary/90 to-primary/40"></div>
        <div class="relative z-10 flex flex-col justify-center px-10 py-12">
            <h1 class="text-4xl md:text-5xl font-black uppercase text-white tracking-tight mb-2">Our <span class="text-secondary">Products</span></h1>
            <p class="text-white/80 text-lg max-w-xl">Browse our full range of quality trading products. Filter by category or search for what you need.</p>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <aside class="w-full lg:w-64 shrink-0">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-black uppercase text-primary">Filters</h2>
                <a href="products" class="text-xs font-bold text-secondary uppercase tracking-wider hover:text-primary">Reset All</a>
            </div>
            <div class="space-y-8">
                <!-- Search -->
                <div>
                    <span class="font-bold flex items-center gap-2 mb-4 text-text-main"><span class="material-symbols-outlined text-primary">search</span>Search</span>
                    <form action="products.php" method="GET">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" class="w-full bg-white border border-border-light rounded-lg text-sm focus:ring-2 focus:ring-primary h-11 text-text-main placeholder:text-text-muted transition-all" placeholder="Search...">
                    </form>
                </div>

                <!-- Categories -->
                <div>
                    <span class="font-bold flex items-center gap-2 mb-4 text-text-main"><span class="material-symbols-outlined text-primary">category</span>Category</span>
                    <div class="space-y-1">
                        <?php foreach($sidebarMainCats as $mainCat): ?>
                        <div>
                            <a href="products?category=<?php echo $mainCat['id']; ?>" class="block px-3 py-2 rounded-lg hover:bg-secondary/10 text-sm font-bold transition-colors <?php echo (isset($_GET['category']) && $_GET['category'] == $mainCat['id']) ? 'bg-primary/10 text-primary' : 'text-text-main'; ?>">
                                <?php echo htmlspecialchars($mainCat['name']); ?>
                            </a>
                            <?php if (!empty($sidebarSubsByParent[$mainCat['id']])): ?>
                            <div class="ml-3 mt-0.5 border-l-2 border-border-light pl-2 space-y-0.5">
                                <?php foreach ($sidebarSubsByParent[$mainCat['id']] as $sub): ?>
                                <a href="products?category=<?php echo $sub['id']; ?>" class="block px-2 py-1.5 rounded hover:bg-secondary/10 text-xs font-medium transition-colors <?php echo (isset($_GET['category']) && $_GET['category'] == $sub['id']) ? 'text-primary font-bold' : 'text-text-muted'; ?>">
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
                    <h2 class="text-2xl font-black uppercase text-primary">All Products</h2>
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
                    <form id="sortForm" action="products.php" method="GET">
                        <?php if(isset($_GET['search'])): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($_GET['search']); ?>"><?php endif; ?>
                        <?php if(isset($_GET['category'])): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($_GET['category']); ?>"><?php endif; ?>
                        <select name="sort" onchange="document.getElementById('sortForm').submit()" class="bg-white border border-border-light rounded-lg text-sm focus:ring-2 focus:ring-primary h-10 min-w-[160px] text-text-main font-medium cursor-pointer">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest Arrivals</option>
                            <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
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
                        <a href="products" class="inline-block mt-4 text-primary font-bold hover:underline">Clear Filters</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $i => $product): $in_stock = product_in_stock($product); ?>
                    <div class="group bg-white rounded-2xl border border-border-light overflow-hidden flex flex-col hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <a href="product?id=<?php echo $product['id']; ?>" class="relative aspect-square overflow-hidden bg-background-light p-4 block">
                            <img class="w-full h-full object-contain mix-blend-multiply group-hover:scale-110 transition-transform duration-500 <?php echo $in_stock ? '' : 'grayscale opacity-75'; ?>"
                                 src="<?php echo $product['image']; ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 <?php // the first row is above the fold, everything below it waits until scrolled to ?>
                                 loading="<?php echo $i < 3 ? 'eager' : 'lazy'; ?>" decoding="async"/>
                            <?php if (!$in_stock): ?>
                            <span class="absolute top-3 left-3 bg-gray-800 text-white text-[10px] font-black uppercase px-2 py-1 rounded shadow-sm tracking-wide">Out of Stock</span>
                            <?php elseif($product['sale_price']): ?>
                            <span class="absolute top-3 left-3 bg-red-500 text-white text-[10px] font-black uppercase px-2 py-1 rounded shadow-sm tracking-wide">Sale</span>
                            <?php endif; ?>
                            <div class="absolute inset-x-0 bottom-4 flex justify-center opacity-0 group-hover:opacity-100 transition-all translate-y-2 group-hover:translate-y-0">
                                <span class="bg-white text-primary shadow-lg font-bold uppercase text-xs px-6 py-3 rounded-full flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm">visibility</span>View Details
                                </span>
                            </div>
                        </a>
                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex items-center gap-1 mb-2">
                                <?php for($i=0; $i<5; $i++): ?>
                                    <span class="material-symbols-outlined text-primary text-xs fill-1"><?php echo $i < $product['rating'] ? 'star' : 'star_border'; ?></span>
                                <?php endfor; ?>
                                <span class="text-[10px] font-bold text-text-muted ml-1">(<?php echo $product['reviews_count']; ?>)</span>
                            </div>
                            <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-1"><?php echo htmlspecialchars($product['cat_name']); ?></p>
                            <a href="product?id=<?php echo $product['id']; ?>">
                                <h3 class="font-bold text-lg mb-2 line-clamp-2 text-text-main group-hover:text-primary transition-colors"><?php echo htmlspecialchars($product['name']); ?></h3>
                            </a>
                            <div class="mt-auto flex items-center justify-between gap-4 pt-4 border-t border-border-light">
                                <div class="flex flex-col">
                                    <?php if($product['sale_price']): ?>
                                        <span class="text-primary font-black text-xl"><?php echo CURRENCY . number_format($product['sale_price'], 2); ?></span>
                                        <span class="text-[10px] text-text-muted line-through"><?php echo CURRENCY . number_format($product['price'], 2); ?></span>
                                    <?php else: ?>
                                        <span class="text-primary font-black text-xl"><?php echo CURRENCY . number_format($product['price'], 2); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex gap-2">
                                    <?php if ($in_stock): ?>
                                    <a href="product?id=<?php echo $product['id']; ?>#reviews" class="h-10 w-10 flex items-center justify-center bg-surface-dark hover:bg-secondary hover:text-white text-text-main rounded-lg transition-colors shadow-sm" title="Write a Review">
                                        <span class="material-symbols-outlined text-xl">star</span>
                                    </a>
                                    <button onclick="addToCart(<?php echo $product['id']; ?>)" class="h-10 w-10 flex items-center justify-center bg-surface-dark hover:bg-primary text-text-main hover:text-white rounded-lg transition-colors shadow-sm">
                                        <span class="material-symbols-outlined text-xl">add_shopping_cart</span>
                                    </button>
                                    <?php else: ?>
                                    <button onclick="notifyStock(<?php echo $product['id']; ?>, this)" class="h-10 px-3 flex items-center justify-center gap-1.5 bg-gray-800 hover:bg-primary text-white rounded-lg transition-colors shadow-sm text-xs font-bold uppercase" title="Email me when back in stock">
                                        <span class="material-symbols-outlined text-base">notifications</span>Notify Me
                                    </button>
                                    <?php endif; ?>
                                </div>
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

<?php include 'includes/quick_view_modal.php'; ?>

<?php
// Reviews section — shown when ?open_review=ID or ?pid=ID is set
$review_pid = (int)($_GET['open_review'] ?? $_GET['pid'] ?? 0);
if (!$review_pid && !empty($_GET['review_sent'])) {
    // Keep the section open after submission (no specific product — just show notification)
}
?>

<?php if ($review_pid > 0): ?>
<?php
// Load the product
$rp_stmt = $pdo->prepare("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$rp_stmt->execute([$review_pid]);
$rp = $rp_stmt->fetch();

// Load approved reviews
$rev_stmt = $pdo->prepare("SELECT r.*, u.full_name, u.username FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.is_approved = 1 ORDER BY r.created_at DESC");
$rev_stmt->execute([$review_pid]);
$rev_list = $rev_stmt->fetchAll();

// Check if current user already reviewed
$user_reviewed = false;
if (isset($_SESSION['user_id'])) {
    $cr = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
    $cr->execute([$review_pid, $_SESSION['user_id']]);
    $user_reviewed = (bool)$cr->fetch();
}
?>
<section id="reviews-<?php echo $review_pid; ?>" class="max-w-[1440px] mx-auto px-6 py-12">
    <?php if (!empty($_GET['review_sent'])): ?>
    <div class="bg-green-50 text-green-700 p-4 rounded-lg mb-6 border border-green-200 flex items-center gap-2 text-sm max-w-xl">
        <span class="material-symbols-outlined text-base">check_circle</span>
        Your review has been submitted and is pending approval. Thank you!
    </div>
    <?php endif; ?>
    <?php if (!empty($_GET['review_error'])): ?>
    <div class="bg-yellow-50 text-yellow-700 p-4 rounded-lg mb-6 border border-yellow-200 flex items-center gap-2 text-sm max-w-xl">
        <span class="material-symbols-outlined text-base">warning</span>
        You've already submitted a review for this product.
    </div>
    <?php endif; ?>

    <?php if ($rp): ?>
    <div class="flex items-center gap-6 mb-8">
        <img src="<?php echo $rp['image']; ?>" class="h-16 w-16 object-contain bg-surface-dark rounded-xl border border-border-light p-2">
        <div>
            <h2 class="text-2xl font-black text-primary uppercase"><?php echo htmlspecialchars($rp['name']); ?></h2>
            <p class="text-text-muted text-sm"><?php echo htmlspecialchars($rp['cat_name']); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
        <!-- Reviews List -->
        <div>
            <h3 class="text-xl font-black text-text-main uppercase mb-6 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">star</span>
                Customer Reviews
                <span class="text-sm font-bold text-text-muted">(<?php echo count($rev_list); ?>)</span>
            </h3>
            <?php if (empty($rev_list)): ?>
            <div class="text-center py-12 bg-surface-dark rounded-xl border border-dashed border-border-light">
                <span class="material-symbols-outlined text-4xl text-text-muted">rate_review</span>
                <p class="text-text-muted font-bold mt-2">No reviews yet. Be the first!</p>
            </div>
            <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($rev_list as $rev): ?>
                <div class="bg-white rounded-xl border border-border-light p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <p class="font-bold text-text-main"><?php echo htmlspecialchars($rev['full_name'] ?: $rev['username']); ?></p>
                        <span class="text-xs text-text-muted"><?php echo date('M j, Y', strtotime($rev['created_at'])); ?></span>
                    </div>
                    <div class="flex gap-0.5 mb-3">
                        <?php for($i=1;$i<=5;$i++): ?>
                        <span class="material-symbols-outlined text-sm <?php echo $i <= $rev['rating'] ? 'text-yellow-400' : 'text-border-light'; ?>">star</span>
                        <?php endfor; ?>
                    </div>
                    <?php if ($rev['comment']): ?>
                    <p class="text-sm text-text-muted"><?php echo nl2br(htmlspecialchars($rev['comment'])); ?></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Write a Review -->
        <div>
            <h3 class="text-xl font-black text-text-main uppercase mb-6 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">edit</span>
                Write a Review
            </h3>
            <?php if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'user'): ?>
            <div class="bg-primary/5 border border-primary/20 rounded-xl p-6 text-center">
                <span class="material-symbols-outlined text-3xl text-primary mb-2 block">lock</span>
                <p class="font-bold text-text-main mb-4">Sign in to leave a review</p>
                <a href="login?redirect=products?open_review=<?php echo $review_pid; ?>" class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-white font-bold rounded-full hover:shadow-md transition-all">
                    <span class="material-symbols-outlined text-base">login</span> Sign In
                </a>
            </div>
            <?php elseif ($user_reviewed): ?>
            <div class="bg-green-50 border border-green-200 rounded-xl p-6 text-center">
                <span class="material-symbols-outlined text-3xl text-secondary mb-2 block">check_circle</span>
                <p class="font-bold text-text-main">You've already reviewed this product. Thank you!</p>
            </div>
            <?php else: ?>
            <form method="POST" class="bg-white rounded-xl border border-border-light p-6 shadow-sm space-y-5">
                <input type="hidden" name="product_id" value="<?php echo $review_pid; ?>">
                <div>
                    <label class="block text-sm font-bold text-text-muted mb-3">Your Rating</label>
                    <div class="flex gap-2" id="star-rating">
                        <?php for($i=1;$i<=5;$i++): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="rating" value="<?php echo $i; ?>" class="sr-only" <?php echo $i===5?'checked':''; ?> required>
                            <span class="material-symbols-outlined text-3xl star-icon text-border-light hover:text-yellow-400 transition-colors" data-star="<?php echo $i; ?>">star</span>
                        </label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-text-muted mb-2">Comment (optional)</label>
                    <textarea name="comment" rows="4" placeholder="Share your experience..."
                        class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all resize-none"></textarea>
                </div>
                <button type="submit" name="submit_review" class="w-full py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                    Submit Review <span class="material-symbols-outlined">send</span>
                </button>
            </form>
            <script>
            (function(){
                var icons = document.querySelectorAll('#star-rating .star-icon');
                icons.forEach(function(icon){
                    icon.addEventListener('mouseover', function(){
                        var v = parseInt(this.dataset.star);
                        icons.forEach(function(ic){ ic.style.color = parseInt(ic.dataset.star) <= v ? '#facc15' : ''; });
                    });
                    icon.addEventListener('click', function(){
                        var v = parseInt(this.dataset.star);
                        icons.forEach(function(ic){
                            ic.style.color = parseInt(ic.dataset.star) <= v ? '#facc15' : '';
                            ic.previousElementSibling.checked = (parseInt(ic.dataset.star) === v);
                        });
                    });
                });
                document.getElementById('star-rating').addEventListener('mouseleave', function(){
                    var checked = document.querySelector('#star-rating input:checked');
                    var v = checked ? parseInt(checked.value) : 5;
                    icons.forEach(function(ic){ ic.style.color = parseInt(ic.dataset.star) <= v ? '#facc15' : ''; });
                });
                // Init default (5 stars)
                icons.forEach(function(ic){ ic.style.color = '#facc15'; });
            })();
            </script>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
