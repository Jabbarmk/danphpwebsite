<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $pid    = (int)($_POST['product_id'] ?? 0);
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = trim($_POST['comment'] ?? '');

    if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'user') {
        header("Location: login?redirect=product%3Fid%3D$pid"); exit;
    }
    $uid = (int)$_SESSION['user_id'];
    $exists = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
    $exists->execute([$pid, $uid]);
    if ($exists->fetch()) {
        header("Location: product?id=$pid&review_error=duplicate#reviews"); exit;
    }
    $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment, is_approved) VALUES (?,?,?,?,0)")
        ->execute([$pid, $uid, $rating, $comment]);
    header("Location: product?id=$pid&review_sent=1#reviews"); exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: products"); exit; }

// Fetch product
$stmt = $pdo->prepare("SELECT p.*, c.name AS cat_name, c.id AS cat_id FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { header("Location: products"); exit; }

// Fetch extra images
$img_stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY id");
$img_stmt->execute([$id]);
$extra_images = $img_stmt->fetchAll(PDO::FETCH_COLUMN);
$all_images = array_filter(array_merge([$product['image']], $extra_images));

// Fetch approved reviews
$rev_stmt = $pdo->prepare("SELECT r.*, (u.full_name IS NOT NULL AND u.full_name != '') AS has_fname, COALESCE(NULLIF(u.full_name,''), u.username) AS display_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.is_approved = 1 ORDER BY r.created_at DESC");
$rev_stmt->execute([$id]);
$reviews = $rev_stmt->fetchAll();

// Check if logged-in user already reviewed
$user_reviewed = false;
if (isset($_SESSION['user_id'])) {
    $cr = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
    $cr->execute([$id, $_SESSION['user_id']]);
    $user_reviewed = (bool)$cr->fetch();
}

// Related products (same category, exclude current)
$related = [];
if ($product['cat_id']) {
    $rel_stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
    $rel_stmt->execute([$product['cat_id'], $id]);
    $related = $rel_stmt->fetchAll();
}

$price      = $product['sale_price'] ?? $product['price'];
$has_sale   = !empty($product['sale_price']) && $product['sale_price'] < $product['price'];
$discount   = $has_sale ? round((1 - $product['sale_price'] / $product['price']) * 100) : 0;
$in_stock   = product_in_stock($product);

// Has this logged-in customer already asked to be notified?
$already_subscribed = false;
if (!$in_stock && isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'user') {
    try {
        $sa = $pdo->prepare("SELECT sa.id FROM stock_alerts sa JOIN users u ON u.email = sa.email WHERE sa.product_id = ? AND u.id = ? AND sa.notified_at IS NULL");
        $sa->execute([$id, $_SESSION['user_id']]);
        $already_subscribed = (bool)$sa->fetch();
    } catch (PDOException $e) {}
}

$page_title = $product['name'];
include 'includes/header.php';
?>

<div class="max-w-[1440px] mx-auto px-6 py-8 min-h-screen">

    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-sm text-text-muted mb-8 flex-wrap">
        <a href="./" class="hover:text-primary flex items-center gap-1 font-bold"><span class="material-symbols-outlined text-base">home</span>Home</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <a href="products" class="hover:text-primary font-bold">Products</a>
        <?php if ($product['cat_name']): ?>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <a href="products?category=<?php echo $product['cat_id']; ?>" class="hover:text-primary font-bold"><?php echo htmlspecialchars($product['cat_name']); ?></a>
        <?php endif; ?>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-text-main font-bold line-clamp-1"><?php echo htmlspecialchars($product['name']); ?></span>
    </div>

    <!-- Product Detail -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 mb-16">

        <!-- Images -->
        <div class="space-y-4">
            <div class="bg-white rounded-2xl border border-border-light p-6 flex items-center justify-center aspect-square overflow-hidden">
                <img id="main-image" src="<?php echo htmlspecialchars($all_images[0] ?? ''); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="max-h-full max-w-full object-contain mix-blend-multiply transition-all duration-300">
            </div>
            <?php if (count($all_images) > 1): ?>
            <div class="flex gap-3 overflow-x-auto pb-1">
                <?php foreach ($all_images as $i => $img): ?>
                <button onclick="document.getElementById('main-image').src='<?php echo htmlspecialchars($img); ?>'; document.querySelectorAll('.thumb-btn').forEach(b=>b.classList.remove('border-primary')); this.classList.add('border-primary');"
                    class="thumb-btn shrink-0 w-20 h-20 rounded-xl border-2 <?php echo $i===0?'border-primary':'border-border-light'; ?> bg-white p-1.5 hover:border-primary transition-colors overflow-hidden">
                    <img src="<?php echo htmlspecialchars($img); ?>" class="w-full h-full object-contain mix-blend-multiply">
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="flex flex-col gap-6">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-secondary mb-2"><?php echo htmlspecialchars($product['cat_name'] ?? ''); ?></p>
                <h1 class="text-3xl font-black uppercase tracking-tight text-text-main leading-tight mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>

                <!-- Rating -->
                <div class="flex items-center gap-3 mb-4">
                    <div class="flex gap-0.5">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="material-symbols-outlined text-base <?php echo $i <= $product['rating'] ? 'text-yellow-400' : 'text-border-light'; ?>">star</span>
                        <?php endfor; ?>
                    </div>
                    <span class="text-sm font-bold text-text-muted"><?php echo $product['reviews_count']; ?> review<?php echo $product['reviews_count'] != 1 ? 's' : ''; ?></span>
                    <a href="#reviews" class="text-xs text-primary font-bold hover:underline">Read reviews</a>
                </div>

                <!-- Price -->
                <div class="flex items-end gap-3 mb-6">
                    <?php if ($has_sale): ?>
                    <span class="text-4xl font-black text-primary"><?php echo CURRENCY . number_format($product['sale_price'], 2); ?></span>
                    <span class="text-xl text-text-muted line-through font-medium"><?php echo CURRENCY . number_format($product['price'], 2); ?></span>
                    <span class="bg-red-500 text-white text-xs font-black px-2.5 py-1 rounded-full"><?php echo $discount; ?>% OFF</span>
                    <?php else: ?>
                    <span class="text-4xl font-black text-primary"><?php echo CURRENCY . number_format($product['price'], 2); ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($product['description']): ?>
                <p class="text-text-muted leading-relaxed"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                <?php endif; ?>
            </div>

            <?php if ($in_stock): ?>
            <!-- Add to Cart -->
            <div class="flex items-center gap-4 pt-4 border-t border-border-light">
                <div class="flex items-center border border-border-light rounded-full overflow-hidden bg-white shadow-sm">
                    <button onclick="changeQty(-1)" class="w-10 h-11 flex items-center justify-center text-text-muted hover:text-primary hover:bg-primary/5 transition-colors font-black text-lg">−</button>
                    <span id="qty-display" class="w-10 text-center font-black text-text-main select-none">1</span>
                    <button onclick="changeQty(1)" class="w-10 h-11 flex items-center justify-center text-text-muted hover:text-primary hover:bg-primary/5 transition-colors font-black text-lg">+</button>
                </div>
                <button onclick="addToCartQty(<?php echo $product['id']; ?>)"
                    class="flex-1 h-11 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2 text-sm">
                    <span class="material-symbols-outlined text-base">add_shopping_cart</span>Add to Cart
                </button>
                <a href="cart" class="h-11 w-11 flex items-center justify-center border border-border-light rounded-full hover:border-primary hover:text-primary transition-colors text-text-muted" title="View Cart">
                    <span class="material-symbols-outlined">shopping_cart</span>
                </a>
            </div>
            <?php else: ?>
            <!-- Out of Stock -->
            <div class="pt-4 border-t border-border-light space-y-4">
                <div class="flex items-center gap-3 bg-gray-100 border border-border-light rounded-xl px-5 py-4">
                    <span class="material-symbols-outlined text-2xl text-gray-500">production_quantity_limits</span>
                    <div>
                        <p class="font-black uppercase text-gray-700">Out of Stock</p>
                        <p class="text-xs text-text-muted">This item is temporarily unavailable for ordering.</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    <?php if ($already_subscribed): ?>
                    <button disabled class="flex-1 h-11 bg-gray-800 text-white font-black uppercase rounded-full flex items-center justify-center gap-2 text-sm opacity-70 cursor-default">
                        <span class="material-symbols-outlined text-base">mark_email_read</span>We'll notify you
                    </button>
                    <?php else: ?>
                    <button onclick="notifyStock(<?php echo $product['id']; ?>, this)"
                        class="flex-1 h-11 bg-gray-800 text-white font-black uppercase rounded-full hover:bg-primary hover:shadow-lg transition-all flex items-center justify-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-base">notifications</span>Notify Me When Available
                    </button>
                    <?php endif; ?>
                    <a href="wholesale/" class="flex-1 h-11 border-2 border-primary text-primary font-black uppercase rounded-full hover:bg-primary hover:text-white transition-all flex items-center justify-center gap-2 text-sm">
                        <span class="material-symbols-outlined text-base">request_quote</span>Request via Wholesale
                    </a>
                </div>
                <?php if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user'): ?>
                <p class="text-xs text-text-muted"><a href="login?redirect=product%3Fid%3D<?php echo $product['id']; ?>" class="text-primary font-bold hover:underline">Sign in</a> to get an email the moment it's back in stock.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Meta -->
            <div class="bg-surface-dark rounded-xl p-4 space-y-2 text-sm">
                <div class="flex items-center gap-3 text-text-muted">
                    <span class="material-symbols-outlined text-base text-secondary">local_shipping</span>
                    <span class="font-medium">Free shipping on all orders</span>
                </div>
                <div class="flex items-center gap-3 text-text-muted">
                    <span class="material-symbols-outlined text-base text-secondary">verified</span>
                    <span class="font-medium">Quality guaranteed</span>
                </div>
                <div class="flex items-center gap-3 text-text-muted">
                    <span class="material-symbols-outlined text-base text-secondary">support_agent</span>
                    <span class="font-medium">24/7 customer support</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews Section -->
    <div id="reviews" class="scroll-mt-24">
        <h2 class="text-2xl font-black uppercase tracking-tight text-primary mb-8 flex items-center gap-3">
            <span class="material-symbols-outlined text-3xl">reviews</span>
            Customer Reviews
            <span class="text-base font-bold text-text-muted">(<?php echo count($reviews); ?>)</span>
        </h2>

        <?php if (!empty($_GET['review_sent'])): ?>
        <div class="bg-green-50 text-green-700 p-4 rounded-xl mb-6 border border-green-200 flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-base">check_circle</span>
            Your review has been submitted and is pending approval. Thank you!
        </div>
        <?php endif; ?>
        <?php if (!empty($_GET['review_error'])): ?>
        <div class="bg-yellow-50 text-yellow-700 p-4 rounded-xl mb-6 border border-yellow-200 flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-base">warning</span>
            You've already submitted a review for this product.
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">

            <!-- Reviews List -->
            <div>
                <?php if (empty($reviews)): ?>
                <div class="text-center py-16 bg-surface-dark rounded-2xl border border-dashed border-border-light">
                    <span class="material-symbols-outlined text-5xl text-text-muted mb-3 block">rate_review</span>
                    <p class="font-bold text-text-muted">No reviews yet.</p>
                    <p class="text-sm text-text-muted mt-1">Be the first to share your experience!</p>
                </div>
                <?php else: ?>
                <!-- Average rating summary -->
                <?php
                $avg = count($reviews) ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 0;
                $star_counts = array_fill(1, 5, 0);
                foreach ($reviews as $r) $star_counts[$r['rating']]++;
                ?>
                <div class="bg-white rounded-2xl border border-border-light p-6 mb-6 flex items-center gap-8">
                    <div class="text-center shrink-0">
                        <p class="text-5xl font-black text-primary"><?php echo number_format($avg, 1); ?></p>
                        <div class="flex gap-0.5 justify-center my-1">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="material-symbols-outlined text-sm <?php echo $i <= round($avg) ? 'text-yellow-400' : 'text-border-light'; ?>">star</span>
                            <?php endfor; ?>
                        </div>
                        <p class="text-xs text-text-muted font-bold"><?php echo count($reviews); ?> review<?php echo count($reviews)!=1?'s':''; ?></p>
                    </div>
                    <div class="flex-1 space-y-1.5">
                        <?php foreach (array_reverse([1,2,3,4,5]) as $s): ?>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-text-muted w-4"><?php echo $s; ?></span>
                            <span class="material-symbols-outlined text-sm text-yellow-400">star</span>
                            <div class="flex-1 bg-surface-dark rounded-full h-2 overflow-hidden">
                                <div class="bg-yellow-400 h-2 rounded-full transition-all" style="width:<?php echo count($reviews) ? round($star_counts[$s]/count($reviews)*100) : 0; ?>%"></div>
                            </div>
                            <span class="text-xs text-text-muted w-6 text-right"><?php echo $star_counts[$s]; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="space-y-4">
                    <?php foreach ($reviews as $rev): ?>
                    <div class="bg-white rounded-xl border border-border-light p-5 shadow-sm">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                                    <span class="text-primary font-black text-sm"><?php echo strtoupper(substr($rev['display_name'], 0, 1)); ?></span>
                                </div>
                                <div>
                                    <p class="font-bold text-text-main text-sm"><?php echo htmlspecialchars($rev['display_name']); ?></p>
                                    <p class="text-xs text-text-muted"><?php echo date('d M Y', strtotime($rev['created_at'])); ?></p>
                                </div>
                            </div>
                            <div class="flex gap-0.5 shrink-0">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="material-symbols-outlined text-sm <?php echo $i <= $rev['rating'] ? 'text-yellow-400' : 'text-border-light'; ?>">star</span>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php if ($rev['comment']): ?>
                        <p class="text-sm text-text-muted leading-relaxed mt-3"><?php echo nl2br(htmlspecialchars($rev['comment'])); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Write a Review -->
            <div>
                <div class="bg-white rounded-2xl border border-border-light shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-border-light bg-primary/5">
                        <h3 class="font-black text-text-main uppercase flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary">edit</span>
                            Write a Review
                        </h3>
                    </div>
                    <div class="p-6">
                    <?php if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'user'): ?>
                        <div class="text-center py-6">
                            <span class="material-symbols-outlined text-4xl text-text-muted mb-3 block">lock</span>
                            <p class="font-bold text-text-main mb-1">Sign in to leave a review</p>
                            <p class="text-sm text-text-muted mb-5">Share your experience with other customers.</p>
                            <a href="login?redirect=product%3Fid%3D<?php echo $product['id']; ?>"
                                class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-white font-bold rounded-full hover:shadow-md transition-all text-sm">
                                <span class="material-symbols-outlined text-base">login</span>Sign In to Review
                            </a>
                        </div>
                    <?php elseif ($user_reviewed): ?>
                        <div class="text-center py-6">
                            <span class="material-symbols-outlined text-4xl text-secondary mb-3 block">check_circle</span>
                            <p class="font-bold text-text-main">You've already reviewed this product.</p>
                            <p class="text-sm text-text-muted mt-1">Thank you for your feedback!</p>
                        </div>
                    <?php else: ?>
                        <form method="POST" class="space-y-5">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <div>
                                <label class="block text-sm font-bold text-text-muted mb-3">Your Rating</label>
                                <div class="flex gap-1" id="star-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="rating" value="<?php echo $i; ?>" class="sr-only" <?php echo $i===5?'checked':''; ?> required>
                                        <span class="material-symbols-outlined text-4xl star-icon text-border-light hover:text-yellow-400 transition-colors" data-star="<?php echo $i; ?>">star</span>
                                    </label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-text-muted mb-2">Comment <span class="font-normal">(optional)</span></label>
                                <textarea name="comment" rows="4" placeholder="Share your experience with this product..."
                                    class="w-full bg-surface-dark border border-border-light rounded-xl px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all resize-none text-sm"></textarea>
                            </div>
                            <button type="submit" name="submit_review"
                                class="w-full py-3.5 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                                Submit Review <span class="material-symbols-outlined text-base">send</span>
                            </button>
                        </form>
                    <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related)): ?>
    <div class="mt-16">
        <h2 class="text-2xl font-black uppercase tracking-tight text-primary mb-8">Related Products</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-6">
            <?php foreach ($related as $rp): ?>
            <a href="product?id=<?php echo $rp['id']; ?>" class="group bg-white rounded-2xl border border-border-light overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="aspect-square bg-background-light p-4 overflow-hidden">
                    <img src="<?php echo htmlspecialchars($rp['image']); ?>" class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300">
                </div>
                <div class="p-4">
                    <h4 class="font-bold text-sm text-text-main line-clamp-2 group-hover:text-primary transition-colors"><?php echo htmlspecialchars($rp['name']); ?></h4>
                    <p class="font-black text-primary mt-2 text-sm"><?php echo CURRENCY . number_format($rp['sale_price'] ?? $rp['price'], 2); ?></p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
let qty = 1;
function changeQty(d) {
    qty = Math.max(1, qty + d);
    document.getElementById('qty-display').textContent = qty;
}
function addToCartQty(pid) {
    fetch('cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + pid + '&quantity=' + qty + '&action=add'
    }).then(r => r.json()).then(data => {
        if (data.cart_count !== undefined) {
            document.querySelectorAll('.cart-count-badge').forEach(el => {
                el.textContent = data.cart_count;
                el.classList.remove('hidden');
            });
        }
        const btn = document.querySelector('button[onclick*="addToCartQty"]');
        if (btn) {
            const orig = btn.innerHTML;
            btn.innerHTML = '<span class="material-symbols-outlined text-base">check</span>Added!';
            btn.classList.add('bg-secondary');
            setTimeout(() => { btn.innerHTML = orig; btn.classList.remove('bg-secondary'); }, 1500);
        }
    }).catch(() => { window.location.href = 'cart.php'; });
}

// Star rating interaction
(function(){
    const icons = document.querySelectorAll('#star-rating .star-icon');
    if (!icons.length) return;
    icons.forEach(function(icon) {
        icon.addEventListener('mouseover', function() {
            const v = parseInt(this.dataset.star);
            icons.forEach(ic => ic.style.color = parseInt(ic.dataset.star) <= v ? '#facc15' : '');
        });
        icon.addEventListener('click', function() {
            const v = parseInt(this.dataset.star);
            icons.forEach(ic => {
                ic.style.color = parseInt(ic.dataset.star) <= v ? '#facc15' : '';
                ic.previousElementSibling.checked = (parseInt(ic.dataset.star) === v);
            });
        });
    });
    document.getElementById('star-rating').addEventListener('mouseleave', function() {
        const checked = document.querySelector('#star-rating input:checked');
        const v = checked ? parseInt(checked.value) : 5;
        icons.forEach(ic => ic.style.color = parseInt(ic.dataset.star) <= v ? '#facc15' : '');
    });
    icons.forEach(ic => ic.style.color = '#facc15'); // default 5 stars
})();
</script>

<?php include 'includes/footer.php'; ?>
