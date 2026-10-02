<?php
$page_title = 'Special Offers';
include 'includes/header.php';

try {
    $offers = $pdo->query("
        SELECT p.*, c.name AS cat_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.is_on_offer = 1 AND p.sale_price IS NOT NULL AND p.sale_price > 0
        ORDER BY p.created_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $offers = [];
}
?>

<div class="max-w-[1440px] mx-auto px-6 py-8">
    <!-- Header -->
    <div class="flex items-center gap-2 text-sm text-text-muted mb-8">
        <a class="hover:text-primary flex items-center gap-1 font-bold" href="./"><span class="material-symbols-outlined text-base">home</span>Home</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-text-main font-bold">Special Offers</span>
    </div>

    <!-- Banner -->
    <div class="relative overflow-hidden rounded-2xl mb-12 shadow-xl" style="min-height:200px;">
        <img src="<?php echo htmlspecialchars(!empty($site_settings['offers_cover']) ? $site_settings['offers_cover'] : 'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=1400&q=80'); ?>" alt="Special Offers" class="absolute inset-0 w-full h-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-r from-primary/95 to-primary/50"></div>
        <div class="relative z-10 flex flex-col md:flex-row items-center gap-6 px-8 py-12">
            <div class="flex-1">
                <span class="inline-block px-3 py-1 mb-3 rounded bg-white/20 text-white text-[10px] font-black uppercase tracking-widest border border-white/20">Limited Time</span>
                <h1 class="text-white text-4xl md:text-5xl font-black uppercase leading-none mb-2">
                    Special <span class="text-secondary">Offers</span>
                </h1>
                <p class="text-white/80 font-medium">Exclusive deals on our best products — grab them before they're gone!</p>
            </div>
            <div class="shrink-0 h-20 w-20 rounded-full bg-white/10 border-2 border-white/20 flex flex-col items-center justify-center text-white">
                <span class="text-2xl font-black"><?php echo count($offers); ?></span>
                <span class="text-[9px] font-bold uppercase opacity-70">Deals</span>
            </div>
        </div>
    </div>

    <!-- Products Grid -->
    <?php if (empty($offers)): ?>
    <div class="text-center py-24 bg-surface-light rounded-2xl border border-dashed border-border-light">
        <span class="material-symbols-outlined text-5xl text-text-muted mb-3 block">local_offer</span>
        <p class="text-text-muted font-bold text-lg">No special offers right now.</p>
        <p class="text-text-muted text-sm mt-1">Check back soon for great deals!</p>
        <a href="products" class="inline-flex items-center gap-2 mt-6 px-6 py-3 rounded-full bg-primary text-white font-bold hover:shadow-lg transition-all">
            Browse All Products <span class="material-symbols-outlined text-sm">arrow_forward</span>
        </a>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($offers as $p):
            $discount = $p['price'] > 0 ? round((1 - $p['sale_price'] / $p['price']) * 100) : 0;
            $in_stock = product_in_stock($p);
        ?>
        <div class="group bg-white rounded-2xl border border-border-light overflow-hidden flex flex-col hover:shadow-xl hover:-translate-y-1 transition-all duration-300 relative">
            <!-- Discount / Stock Badge -->
            <?php if (!$in_stock): ?>
            <div class="absolute top-4 left-4 z-10 bg-gray-800 text-white text-xs font-black px-2.5 py-1 rounded-full shadow-md uppercase">
                Out of Stock
            </div>
            <?php elseif ($discount > 0): ?>
            <div class="absolute top-4 left-4 z-10 bg-red-500 text-white text-xs font-black px-2.5 py-1 rounded-full shadow-md">
                <?php echo $discount; ?>% OFF
            </div>
            <?php endif; ?>

            <!-- Image -->
            <div class="relative aspect-square overflow-hidden bg-background-light p-4 cursor-pointer" onclick="openQuickView(<?php echo $p['id']; ?>)">
                <img class="w-full h-full object-contain mix-blend-multiply group-hover:scale-110 transition-transform duration-500"
                     src="<?php echo $p['image']; ?>" alt="<?php echo htmlspecialchars($p['name']); ?>"/>
                <div class="absolute inset-x-0 bottom-4 flex justify-center opacity-0 group-hover:opacity-100 transition-all translate-y-2 group-hover:translate-y-0">
                    <button class="bg-white text-primary shadow-lg font-bold uppercase text-xs px-5 py-2.5 rounded-full hover:bg-primary hover:text-white transition-colors flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">visibility</span>Quick View
                    </button>
                </div>
            </div>

            <!-- Details -->
            <div class="p-5 flex-1 flex flex-col">
                <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-1"><?php echo htmlspecialchars($p['cat_name'] ?? ''); ?></p>
                <h3 class="font-bold text-base mb-2 line-clamp-2 text-text-main group-hover:text-primary transition-colors"><?php echo htmlspecialchars($p['name']); ?></h3>
                <?php if (!empty($p['description'])): ?>
                <p class="text-xs text-text-muted line-clamp-2 mb-3"><?php echo htmlspecialchars($p['description']); ?></p>
                <?php endif; ?>

                <div class="mt-auto pt-4 border-t border-border-light flex items-center justify-between gap-3">
                    <!-- Prices -->
                    <div class="flex flex-col">
                        <span class="text-2xl font-black text-red-500"><?php echo CURRENCY . number_format($p['sale_price'], 2); ?></span>
                        <span class="text-xs text-text-muted line-through"><?php echo CURRENCY . number_format($p['price'], 2); ?></span>
                    </div>
                    <!-- Add to cart / Notify -->
                    <?php if ($in_stock): ?>
                    <button onclick="addToCart(<?php echo $p['id']; ?>)"
                            class="h-10 w-10 flex items-center justify-center bg-red-50 hover:bg-red-500 text-red-500 hover:text-white rounded-lg transition-colors shadow-sm">
                        <span class="material-symbols-outlined text-xl">add_shopping_cart</span>
                    </button>
                    <?php else: ?>
                    <button onclick="notifyStock(<?php echo $p['id']; ?>, this)" title="Email me when back in stock"
                            class="h-10 px-3 flex items-center justify-center gap-1.5 bg-gray-800 hover:bg-primary text-white rounded-lg transition-colors shadow-sm text-xs font-bold uppercase">
                        <span class="material-symbols-outlined text-base">notifications</span>Notify
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/quick_view_modal.php'; ?>
<?php include 'includes/footer.php'; ?>
