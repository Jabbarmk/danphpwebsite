<?php
$page_title = 'Home';
include 'includes/header.php';

// Fetch active slides for hero carousel
try {
    $slides = $pdo->query("SELECT * FROM sliders WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (PDOException $e) {
    $slides = [];
}
// Fallback static slide when table is empty or has no active slides
if (empty($slides)) {
    $slides = [[
        'badge'    => 'Dar Al Nahda Trading',
        'title'    => 'Quality Products For Your Business',
        'subtitle' => 'Your trusted trading partner in the UAE. Wide range of quality products with fast delivery and competitive pricing.',
        'btn_text' => 'Browse Catalog',
        'btn_link' => 'products.php',
        'image'    => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?w=1400&q=80',
        // This stock photo is light, so the fallback keeps the overlay on for readability
        'show_gradient' => 1,
    ]];
}
$slideCount = count($slides);
?>

<style>
    /* Swiper gives every slide `height:100%`, and an explicit height on a flex item
       cancels the default stretch. So a slide whose text wraps to an extra line makes
       the container taller than the rest, and the shorter slides leave a strip of page
       background along their bottom edge. Resetting to `height:auto` lets them stretch
       again, so the tallest slide sets the height and all of them fill it. */
    .heroSwiper .swiper-slide {
        height: auto;
        display: flex;
    }
    .heroSwiper .swiper-slide > div {
        flex: 1 1 auto;
        min-width: 0;
    }
    /* Hero fills the rest of the screen below the sticky header, so the
       menubar + slider together cover exactly one viewport. The 170px
       constant is the header (~89px) plus the section's own padding; the
       520px floor keeps short landscape screens usable. */
    .hero-full {
        min-height: max(520px, calc(100vh - 170px));
    }
</style>

<!-- Hero Slider -->
<section class="p-4 md:p-6 lg:p-10 relative overflow-hidden">
    <div class="absolute inset-0 bg-pattern pointer-events-none z-0"></div>
    <div class="mx-auto max-w-[1920px] relative z-10">
        <div class="swiper heroSwiper hero-full rounded-3xl overflow-hidden shadow-2xl">
            <div class="swiper-wrapper">
            <?php foreach ($slides as $slide):
                // Gradient overlay is opt-in per slide (see dashboard > Sliders > Edit)
                $gradient = !empty($slide['show_gradient'])
                    ? "linear-gradient(90deg, rgba(194,65,12,0.95) 0%, rgba(194,65,12,0.75) 10%, rgba(194,65,12,0.0) 100%), "
                    : '';
            ?>
            <div class="swiper-slide">
                <div class="relative hero-full flex items-center bg-cover bg-center"
                     style="background-image: <?php echo $gradient; ?>url('<?php echo htmlspecialchars($slide['image']); ?>');">
                    <div class="w-full p-8 md:p-16">
                        <div class="max-w-2xl">
                            <?php if (!empty($slide['badge'])): ?>
                            <div class="inline-flex items-center gap-2 px-4 py-2 mb-6 rounded-full bg-secondary/80 text-white text-xs font-black uppercase tracking-widest border border-white/20 shadow-md backdrop-blur-md">
                                <span class="material-symbols-outlined text-sm">storefront</span>
                                <?php echo htmlspecialchars($slide['badge']); ?>
                            </div>
                            <?php endif; ?>
                            <h1 class="text-white text-5xl md:text-7xl font-black leading-[1.1] tracking-tight uppercase mb-6 drop-shadow-md">
                                <?php echo nl2br(htmlspecialchars($slide['title'])); ?>
                            </h1>
                            <?php if (!empty($slide['subtitle'])): ?>
                            <p class="text-slate-100 text-lg md:text-xl font-medium max-w-lg leading-relaxed mb-10 drop-shadow-sm">
                                <?php echo htmlspecialchars($slide['subtitle']); ?>
                            </p>
                            <?php endif; ?>
                            <div class="flex flex-wrap gap-4">
                                <?php if (!empty($slide['btn_text'])): ?>
                                <a href="<?php echo htmlspecialchars($slide['btn_link'] ?: 'products.php'); ?>"
                                   class="h-14 px-8 rounded-full bg-secondary text-white font-black text-sm uppercase tracking-wider hover:bg-white hover:text-secondary transition-all flex items-center gap-2 shadow-lg hover:shadow-xl hover:-translate-y-1">
                                    <?php echo htmlspecialchars($slide['btn_text']); ?>
                                    <span class="material-symbols-outlined font-bold">arrow_forward</span>
                                </a>
                                <?php endif; ?>
                                <a href="contact"
                                   class="h-14 px-8 rounded-full border-2 border-white/30 text-white font-black text-sm uppercase tracking-wider hover:bg-white hover:text-primary hover:border-white transition-all flex items-center justify-center hover:shadow-lg hover:-translate-y-1">
                                    Request Quote
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php if ($slideCount > 1): ?>
            <div class="swiper-pagination !bottom-5"></div>
            <div class="swiper-button-next !text-white after:!font-bold"></div>
            <div class="swiper-button-prev !text-white after:!font-bold"></div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php if ($slideCount > 1): ?>
<script>
    new Swiper(".heroSwiper", {
        loop: true,
        speed: 800,
        autoplay: { delay: 5000, disableOnInteraction: false },
        pagination: { el: ".heroSwiper .swiper-pagination", clickable: true },
        navigation: {
            nextEl: ".heroSwiper .swiper-button-next",
            prevEl: ".heroSwiper .swiper-button-prev",
        },
    });
</script>
<?php endif; ?>

<!-- Trust Bar -->
<section class="px-6 md:px-10 py-12 border-y border-border-light bg-white/50 backdrop-blur-sm">
    <div class="mx-auto max-w-[1920px] grid grid-cols-2 lg:grid-cols-4 gap-8">
        <div class="flex items-center gap-4 group">
            <div class="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center text-primary group-hover:bg-primary group-hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl">local_shipping</span>
            </div>
            <div>
                <p class="text-sm font-black uppercase text-primary">Fast Delivery</p>
                <p class="text-xs text-text-muted font-bold">UAE Wide Shipping</p>
            </div>
        </div>
        <div class="flex items-center gap-4 group">
            <div class="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center text-primary group-hover:bg-primary group-hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl">verified</span>
            </div>
            <div>
                <p class="text-sm font-black uppercase text-primary">Premium Quality</p>
                <p class="text-xs text-text-muted font-bold">Certified Products</p>
            </div>
        </div>
        <div class="flex items-center gap-4 group">
            <div class="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center text-primary group-hover:bg-primary group-hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl">recycling</span>
            </div>
            <div>
                <p class="text-sm font-black uppercase text-primary">Eco Friendly</p>
                <p class="text-xs text-text-muted font-bold">Sustainable Options</p>
            </div>
        </div>
        <div class="flex items-center gap-4 group">
            <div class="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center text-primary group-hover:bg-primary group-hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl">support_agent</span>
            </div>
            <div>
                <p class="text-sm font-black uppercase text-primary">24/7 Support</p>
                <p class="text-xs text-text-muted font-bold">Expert Assistance</p>
            </div>
        </div>
    </div>
</section>

<style>
    .swiper-button-next, .swiper-button-prev {
        color: #c2410c !important;
        opacity: 1 !important;
    }
    .swiper-button-next:after, .swiper-button-prev:after {
        font-size: 20px !important;
        font-weight: bold;
    }
    .swiper-pagination-bullet {
        background: #f97316 !important;
        opacity: 0.5;
    }
    .swiper-pagination-bullet-active {
        background: #c2410c !important;
        opacity: 1;
        width: 20px;
        border-radius: 4px;
        transition: all 0.3s ease;
    }
    /* Hero slider overrides — white controls on dark image */
    .heroSwiper .swiper-button-next,
    .heroSwiper .swiper-button-prev { color: #ffffff !important; }
    .heroSwiper .swiper-pagination-bullet { background: rgba(255,255,255,0.5) !important; }
    .heroSwiper .swiper-pagination-bullet-active { background: #ffffff !important; width: 24px; }
    @keyframes blob { 0%,100% { transform: scale(1); } 50% { transform: scale(1.05); } }
    .animate-blob { animation: blob 7s infinite; }
</style>

<!-- About Dan Trading -->
<section class="px-6 md:px-10 py-20 bg-surface-light">
    <div class="mx-auto max-w-[1920px]">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div class="relative overflow-hidden rounded-3xl shadow-2xl aspect-[4/3]">
                <img src="<?php echo htmlspecialchars(!empty($site_settings['about_image']) ? $site_settings['about_image'] : 'https://images.unsplash.com/photo-1578575437130-527eed3abbec?w=800&q=80'); ?>" alt="Dan Trading Warehouse" class="w-full h-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-t from-primary/60 to-transparent"></div>
                <div class="absolute bottom-6 left-6">
                    <span class="inline-block px-4 py-2 bg-secondary text-white text-xs font-black uppercase tracking-widest rounded-full shadow-lg">Est. UAE</span>
                </div>
            </div>
            <div class="flex flex-col gap-6">
                <div>
                    <span class="inline-block px-3 py-1 mb-4 rounded-full bg-primary/10 text-primary text-[10px] font-black uppercase tracking-widest">About Dan Trading</span>
                    <h2 class="text-3xl md:text-4xl font-black uppercase tracking-tight text-primary leading-tight">Dar Al Nahda <br/><span class="text-secondary">Trading</span></h2>
                    <div class="h-1.5 w-24 bg-secondary mt-4 rounded-full"></div>
                </div>
                <p class="text-text-muted text-base leading-relaxed">
                    Dan Trading is your reliable partner for quality products across the UAE. We deliver a wide range of goods with a commitment to competitive pricing, fast delivery, and exceptional customer service.
                </p>
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-primary/5 rounded-2xl p-5 border border-primary/10">
                        <span class="material-symbols-outlined text-primary text-3xl mb-2">inventory_2</span>
                        <p class="text-lg font-black text-primary">Wide Range</p>
                        <p class="text-xs text-text-muted font-bold">Diverse product catalog</p>
                    </div>
                    <div class="bg-secondary/10 rounded-2xl p-5 border border-secondary/20">
                        <span class="material-symbols-outlined text-secondary text-3xl mb-2">local_shipping</span>
                        <p class="text-lg font-black text-primary">Fast Delivery</p>
                        <p class="text-xs text-text-muted font-bold">UAE-wide shipping</p>
                    </div>
                </div>
                <a href="contact" class="self-start h-12 px-8 rounded-full bg-primary text-white font-black text-sm uppercase tracking-wider hover:shadow-lg hover:-translate-y-1 transition-all flex items-center gap-2">
                    Get In Touch <span class="material-symbols-outlined text-sm">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Categories Carousel -->
<section class="px-6 md:px-10 py-20 bg-surface-light">
    <div class="mx-auto max-w-[1920px]">
        <div class="flex items-end justify-between mb-12">
            <div>
                <h2 class="text-3xl font-black uppercase tracking-tight text-primary">Browse <span class="text-secondary">Categories</span></h2>
                <div class="h-1.5 w-24 bg-secondary mt-3 rounded-full"></div>
            </div>
            <a class="group flex items-center gap-2 text-sm font-bold uppercase tracking-widest text-text-muted hover:text-primary transition-colors" href="products">
                See all
                <span class="material-symbols-outlined text-lg group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </a>
        </div>
        <div class="swiper categoriesSwiper overflow-hidden rounded-2xl">
            <div class="swiper-wrapper">
            <?php
            try {
                $stmt = $pdo->query("SELECT * FROM categories");
                while ($cat = $stmt->fetch()) {
            ?>
            <div class="swiper-slide">
                <a href="products?category=<?php echo $cat['id']; ?>" class="group block relative overflow-hidden rounded-2xl bg-white shadow-sm hover:shadow-xl transition-all duration-300 border border-border-light hover:border-primary/30 aspect-[4/5]">
                    <div class="absolute inset-0 bg-cover bg-center transition-transform duration-700 group-hover:scale-110" style='background-image: url("<?php echo $cat['image']; ?>");'></div>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-6 pt-20 flex flex-col justify-end">
                        <h3 class="text-xl font-black uppercase text-white group-hover:translate-y-[-4px] transition-transform"><?php echo htmlspecialchars($cat['name']); ?></h3>
                        <div class="h-0.5 w-0 bg-white/60 group-hover:w-full transition-all duration-500 ease-out"></div>
                    </div>
                </a>
            </div>
            <?php
                }
            } catch (PDOException $e) {
                echo "<div class='swiper-slide'><p class='text-red-500'>Error loading categories.</p></div>";
            }
            ?>
            </div>
        </div>
    </div>
</section>

<script>
    new Swiper(".categoriesSwiper", {
        slidesPerView: 2,
        spaceBetween: 24,
        loop: true,
        speed: 4000,
        autoplay: { delay: 0, disableOnInteraction: false },
        freeMode: true,
        freeModeMomentum: false,
        breakpoints: {
            640: { slidesPerView: 3 },
            1024: { slidesPerView: 4 },
            1280: { slidesPerView: 5 },
        },
    });
</script>

<!-- Featured Products -->
<section class="px-6 md:px-10 py-20 relative">
    <div class="absolute inset-0 bg-secondary/5 -skew-y-1 transform origin-top-left pointer-events-none"></div>
    <div class="mx-auto max-w-[1920px] relative z-10">
        <div class="mb-12 text-center">
            <h2 class="text-3xl font-black uppercase tracking-tight text-primary">Our <span class="text-secondary">Products</span></h2>
            <p class="text-text-muted mt-3 font-medium text-lg">Top quality picks for your business</p>
        </div>
        <div class="swiper bestSellersSwiper pb-14 relative group/slider">
            <div class="swiper-wrapper">
            <?php
            try {
                $stmt = $pdo->query("SELECT p.*, c.name as cat_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.is_featured = 1 ORDER BY p.created_at DESC LIMIT 12");
                if ($stmt->rowCount() == 0) {
                    $stmt = $pdo->query("SELECT p.*, c.name as cat_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.rating DESC LIMIT 12");
                }
                while ($product = $stmt->fetch()) {
                    $fp_in_stock = product_in_stock($product);
            ?>
            <div class="swiper-slide h-auto">
                <div class="group flex flex-col rounded-2xl bg-white border border-border-light overflow-hidden transition-all hover:shadow-xl hover:shadow-primary/10 hover:-translate-y-1 h-full">
                    <div class="relative aspect-square overflow-hidden bg-background-light p-4">
                        <img class="h-full w-full object-contain mix-blend-multiply transition-transform duration-500 group-hover:scale-110 cursor-pointer"
                             onclick="openQuickView(<?php echo $product['id']; ?>)"
                             src="<?php echo $product['image']; ?>"
                             alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" decoding="async"/>
                        <?php if (!$fp_in_stock): ?>
                        <span class="absolute top-4 left-4 rounded-full bg-gray-800 px-3 py-1 text-[10px] font-black uppercase text-white tracking-widest shadow-sm">Out of Stock</span>
                        <?php elseif ($product['sale_price']): ?>
                        <span class="absolute top-4 left-4 rounded-full bg-red-500 px-3 py-1 text-[10px] font-black uppercase text-white tracking-widest shadow-sm">Sale</span>
                        <?php endif; ?>
                        <button type="button" onclick="openQuickView(<?php echo $product['id']; ?>)"
                                class="absolute bottom-4 right-4 h-10 w-10 rounded-full bg-white text-primary shadow-md opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all flex items-center justify-center hover:bg-primary hover:text-white">
                            <span class="material-symbols-outlined text-xl">visibility</span>
                        </button>
                    </div>
                    <div class="p-6 flex flex-col flex-1">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-2"><?php echo htmlspecialchars($product['cat_name']); ?></p>
                        <h4 class="text-lg font-bold text-text-main line-clamp-2 mb-2 group-hover:text-primary transition-colors"><?php echo htmlspecialchars($product['name']); ?></h4>
                        <div class="mt-auto pt-4 flex items-center justify-between border-t border-border-light">
                            <div class="flex flex-col">
                                <?php if ($product['sale_price']): ?>
                                    <span class="text-lg font-black text-primary"><?php echo CURRENCY . number_format($product['sale_price'], 2); ?></span>
                                    <span class="text-xs line-through text-text-muted"><?php echo CURRENCY . number_format($product['price'], 2); ?></span>
                                <?php else: ?>
                                    <span class="text-lg font-black text-primary"><?php echo CURRENCY . number_format($product['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($fp_in_stock): ?>
                            <button type="button" onclick="addToCart(<?php echo $product['id']; ?>)"
                                    class="h-10 w-10 rounded-lg bg-surface-dark flex items-center justify-center text-text-main hover:bg-primary hover:text-white transition-colors">
                                <span class="material-symbols-outlined">add_shopping_cart</span>
                            </button>
                            <?php else: ?>
                            <button type="button" onclick="notifyStock(<?php echo $product['id']; ?>, this)" title="Email me when back in stock"
                                    class="h-10 px-3 rounded-lg bg-gray-800 flex items-center justify-center gap-1 text-white hover:bg-primary transition-colors text-xs font-bold uppercase">
                                <span class="material-symbols-outlined text-base">notifications</span>Notify
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php
                }
            } catch (PDOException $e) {
                echo "<div class='swiper-slide'>Error loading products</div>";
            }
            ?>
            </div>
            <div class="swiper-pagination !bottom-0"></div>
            <div class="swiper-button-next !text-primary after:!text-xl !w-12 !h-12 !bg-white !rounded-full !border !border-border-light !shadow-lg opacity-0 group-hover/slider:opacity-100 transition-opacity hover:!bg-primary hover:!text-white hover:!border-primary"></div>
            <div class="swiper-button-prev !text-primary after:!text-xl !w-12 !h-12 !bg-white !rounded-full !border !border-border-light !shadow-lg opacity-0 group-hover/slider:opacity-100 transition-opacity hover:!bg-primary hover:!text-white hover:!border-primary"></div>
        </div>
        <script>
            new Swiper(".bestSellersSwiper", {
                slidesPerView: 1,
                spaceBetween: 24,
                pagination: { el: ".swiper-pagination", clickable: true, dynamicBullets: true },
                navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
                breakpoints: {
                    640:  { slidesPerView: 2 },
                    1024: { slidesPerView: 3 },
                    1280: { slidesPerView: 4 },
                },
            });
        </script>
    </div>
</section>

<!-- Offers Slider -->
<?php
try {
    $offerProducts = $pdo->query("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_on_offer = 1 AND p.sale_price IS NOT NULL AND p.sale_price > 0 ORDER BY p.created_at DESC LIMIT 12")->fetchAll();
} catch (PDOException $e) {
    $offerProducts = [];
}
?>
<?php if (!empty($offerProducts)): ?>
<section class="px-6 md:px-10 py-20 bg-red-50/50">
    <div class="mx-auto max-w-[1920px]">
        <div class="flex items-end justify-between mb-12">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 mb-3 rounded-full bg-red-100 text-red-600 text-[10px] font-black uppercase tracking-widest">
                    <span class="material-symbols-outlined text-sm">local_offer</span>Limited Time
                </div>
                <h2 class="text-3xl font-black uppercase tracking-tight text-primary">Special <span class="text-red-500">Offers</span></h2>
                <div class="h-1.5 w-24 bg-red-400 mt-3 rounded-full"></div>
            </div>
            <a class="group flex items-center gap-2 text-sm font-bold uppercase tracking-widest text-text-muted hover:text-primary transition-colors" href="offers">
                View all <span class="material-symbols-outlined text-lg group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </a>
        </div>
        <div class="swiper offersSwiper overflow-hidden rounded-2xl">
            <div class="swiper-wrapper">
            <?php foreach ($offerProducts as $op):
                $disc = $op['price'] > 0 ? round((1 - $op['sale_price'] / $op['price']) * 100) : 0;
                $op_in_stock = product_in_stock($op);
            ?>
            <div class="swiper-slide h-auto">
                <div class="group flex flex-col rounded-2xl bg-white border border-border-light overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300 h-full relative">
                    <?php if (!$op_in_stock): ?>
                    <div class="absolute top-3 left-3 z-10 bg-gray-800 text-white text-[10px] font-black px-2.5 py-1 rounded-full shadow uppercase">Out of Stock</div>
                    <?php elseif ($disc > 0): ?>
                    <div class="absolute top-3 left-3 z-10 bg-red-500 text-white text-[10px] font-black px-2.5 py-1 rounded-full shadow"><?php echo $disc; ?>% OFF</div>
                    <?php endif; ?>
                    <div class="relative aspect-square overflow-hidden bg-background-light p-4 cursor-pointer" onclick="openQuickView(<?php echo $op['id']; ?>)">
                        <img class="h-full w-full object-contain mix-blend-multiply transition-transform duration-500 group-hover:scale-110"
                             src="<?php echo $op['image']; ?>" alt="<?php echo htmlspecialchars($op['name']); ?>" loading="lazy" decoding="async"/>
                    </div>
                    <div class="p-5 flex flex-col flex-1">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-1"><?php echo htmlspecialchars($op['cat_name'] ?? ''); ?></p>
                        <h4 class="font-bold text-base line-clamp-2 text-text-main group-hover:text-primary transition-colors mb-1"><?php echo htmlspecialchars($op['name']); ?></h4>
                        <?php if (!empty($op['description'])): ?>
                        <p class="text-xs text-text-muted line-clamp-2 mb-2"><?php echo htmlspecialchars($op['description']); ?></p>
                        <?php endif; ?>
                        <div class="mt-auto pt-4 border-t border-border-light flex items-center justify-between gap-2">
                            <div class="flex flex-col">
                                <span class="text-xl font-black text-red-500"><?php echo CURRENCY . number_format($op['sale_price'], 2); ?></span>
                                <span class="text-xs line-through text-text-muted"><?php echo CURRENCY . number_format($op['price'], 2); ?></span>
                            </div>
                            <?php if ($op_in_stock): ?>
                            <button onclick="addToCart(<?php echo $op['id']; ?>)"
                                    class="h-10 w-10 flex items-center justify-center bg-red-50 hover:bg-red-500 text-red-500 hover:text-white rounded-lg transition-colors">
                                <span class="material-symbols-outlined">add_shopping_cart</span>
                            </button>
                            <?php else: ?>
                            <button onclick="notifyStock(<?php echo $op['id']; ?>, this)" title="Email me when back in stock"
                                    class="h-10 px-3 flex items-center justify-center gap-1 bg-gray-800 hover:bg-primary text-white rounded-lg transition-colors text-xs font-bold uppercase">
                                <span class="material-symbols-outlined text-base">notifications</span>Notify
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <div class="swiper-pagination !-bottom-1 mt-6"></div>
        </div>
    </div>
</section>
<script>
    new Swiper(".offersSwiper", {
        slidesPerView: 1,
        spaceBetween: 24,
        loop: true,
        speed: 4000,
        autoplay: { delay: 0, disableOnInteraction: false },
        freeMode: true,
        freeModeMomentum: false,
        breakpoints: {
            640:  { slidesPerView: 2 },
            1024: { slidesPerView: 3 },
            1280: { slidesPerView: 4 },
        },
    });
</script>
<?php endif; ?>

<!-- Promotional Banner -->
<section class="px-6 md:px-10 py-16">
    <div class="mx-auto max-w-[1920px]">
        <div class="relative overflow-hidden rounded-3xl bg-primary flex flex-col md:flex-row items-center p-10 md:p-16 gap-8 shadow-2xl">
            <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-10"></div>
            <div class="absolute -right-20 -bottom-40 w-80 h-80 bg-secondary rounded-full blur-3xl opacity-30"></div>
            <div class="relative z-10 flex-1 text-center md:text-left">
                <span class="inline-block px-3 py-1 mb-4 rounded bg-white/20 text-white text-[10px] font-black uppercase tracking-widest border border-white/20">Limited Time Offer</span>
                <h2 class="text-white text-4xl md:text-5xl font-black uppercase leading-none mb-4">Bulk Order <br/><span class="text-secondary">Discounts</span></h2>
                <p class="text-white/80 text-lg font-medium max-w-lg mx-auto md:mx-0">
                    Get special rates on wholesale orders for restaurants, cafes, and events. Contact us today for a quote.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row gap-4 justify-center md:justify-start">
                    <a href="contact" class="inline-flex h-12 px-8 rounded-full bg-white text-primary font-bold uppercase tracking-widest hover:bg-secondary hover:text-white transition-all items-center justify-center gap-2 shadow-lg">
                        Get Quote <span class="material-symbols-outlined text-sm">edit_document</span>
                    </a>
                </div>
            </div>
            <div class="relative z-10 hidden lg:block">
                <div class="flex items-center justify-center h-48 w-48 rounded-full bg-white/10 backdrop-blur-md border border-white/20">
                    <div class="text-center text-white">
                        <span class="block text-5xl font-black">20%</span>
                        <span class="block text-sm font-bold uppercase tracking-widest opacity-80">OFF</span>
                        <span class="block text-[10px] opacity-60 mt-1">First Wholesale Order</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/quick_view_modal.php'; ?>
<?php if (defined('WHATSAPP') && !empty(WHATSAPP)): ?>
<a href="https://wa.me/<?php echo WHATSAPP; ?>" target="_blank" class="fixed bottom-6 right-6 z-50 h-14 w-14 bg-green-500 rounded-full flex items-center justify-center text-white shadow-lg hover:scale-110 transition-transform hover:shadow-green-500/50">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="currentColor" viewBox="0 0 24 24">
        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
    </svg>
</a>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
