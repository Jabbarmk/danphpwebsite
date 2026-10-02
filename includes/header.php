<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

// Cart count logic
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}

// Wholesale section: pages live in /wholesale/, links in this shared header are
// written relative to the site root, so those pages get a <base href="../">.
$is_wholesale = strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']), '/wholesale/') !== false;
$quote_count = 0;
if (isset($_SESSION['quote_list'])) {
    $quote_count = array_sum($_SESSION['quote_list']);
}

// The home page runs full width (its hero fills the screen); every other page
// keeps the classic contained layout. Header and footer follow suit.
$is_home = !$is_wholesale && basename($_SERVER['PHP_SELF']) == 'index.php';
$container_max = $is_home ? 'max-w-[1920px]' : 'max-w-[1440px]';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <?php if ($is_wholesale): ?><base href="../"><?php endif; ?>
    <title><?php echo isset($page_title) ? $page_title . ' | ' : ''; ?>Dan Trading</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200;300;400;500;600;700;800&amp;display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#c2410c", /* Flame Orange-Red */
                        "secondary": "#f97316", /* Bright Orange */
                        "accent": "#92400e", /* Dark Amber */
                        "background-light": "#fdfbf7", /* Cream White */
                        "background-dark": "#c2410c", /* Fallback */
                        "surface-light": "#ffffff",
                        "surface-dark": "#f3f4f6", /* Light Gray */
                        "border-light": "#e5e7eb",
                        "text-main": "#1f2937",
                        "text-muted": "#6b7280",
                    },
                    fontFamily: {
                        "display": ["Manrope", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
    <style>
        body {
            font-family: 'Manrope', sans-serif;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .bg-pattern {
            background-color: #fdfbf7;
            background-image: radial-gradient(#f97316 0.5px, transparent 0.5px), radial-gradient(#f97316 0.5px, #fdfbf7 0.5px);
            background-size: 20px 20px;
            background-position: 0 0, 10px 10px;
            opacity: 0.3;
        }
    </style>
</head>
<body class="bg-background-light text-text-main pb-20 md:pb-0">
<div class="relative flex min-h-screen w-full flex-col overflow-x-hidden">
<!-- Top Navigation -->
<header class="sticky top-0 z-50 w-full border-b border-solid border-border-light bg-surface-light/95 backdrop-blur-md px-6 md:px-10 py-4 shadow-sm">
    <div class="mx-auto flex <?php echo $container_max; ?> items-center justify-between gap-8">
        <!-- Logo -->
        <a href="./" class="flex items-center gap-2 shrink-0">
            <img src="<?php echo htmlspecialchars(!empty($site_settings['site_logo']) ? $site_settings['site_logo'] : 'logo.png'); ?>" alt="<?php echo htmlspecialchars(SITE_TITLE); ?> Logo" class="h-14 w-auto object-contain" />
        </a>
        <!-- Navigation Links -->
        <nav class="hidden lg:flex items-center gap-8">
            <a class="hover:text-primary transition-colors text-sm font-bold uppercase tracking-widest <?php echo (!$is_wholesale && basename($_SERVER['PHP_SELF']) == 'index.php') ? 'text-primary' : 'text-text-muted'; ?>" href="./">Home</a>
            <a class="hover:text-primary transition-colors text-sm font-bold uppercase tracking-widest <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'text-primary' : 'text-text-muted'; ?>" href="products">Products</a>
            <a class="hover:text-primary transition-colors text-sm font-bold uppercase tracking-widest <?php echo $is_wholesale ? 'text-primary' : 'text-text-muted'; ?>" href="wholesale/">Wholesale</a>
            <a class="hover:text-primary transition-colors text-sm font-bold uppercase tracking-widest <?php echo basename($_SERVER['PHP_SELF']) == 'offers.php' ? 'text-primary' : 'text-text-muted'; ?>" href="offers">Offers</a>
            <a class="hover:text-primary transition-colors text-sm font-bold uppercase tracking-widest <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'text-primary' : 'text-text-muted'; ?>" href="contact">Contact</a>
        </nav>
        <!-- Search & Actions -->
        <div class="flex flex-1 justify-end items-center gap-4">
            <form action="products.php" method="GET" class="hidden md:flex flex-col w-full max-w-sm">
                <div class="flex w-full items-stretch rounded-full bg-surface-dark border border-border-light focus-within:border-primary focus-within:ring-1 focus-within:ring-primary transition-all overflow-hidden">
                    <div class="flex items-center justify-center pl-4 text-text-muted">
                        <span class="material-symbols-outlined text-[20px]">search</span>
                    </div>
                    <input name="search" class="w-full bg-transparent border-none focus:ring-0 text-text-main placeholder:text-text-muted py-2.5 pl-2 text-sm" placeholder="Search products..." type="text"/>
                </div>
            </form>
            <div class="flex items-center gap-2">
                <?php if (isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                    <div class="relative group">
                        <button class="flex items-center gap-2 h-10 px-4 rounded-full bg-primary text-white text-xs font-bold uppercase border border-primary hover:bg-primary/90 transition-all">
                            <span class="material-symbols-outlined text-base">person</span>
                            <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?>
                        </button>
                        <div class="absolute right-0 top-10 w-48 pt-2 hidden group-hover:block z-50">
                        <div class="bg-white border border-border-light rounded-xl shadow-xl py-2">
                            <a href="profile" class="flex items-center gap-2 px-4 py-2 text-sm text-text-main hover:bg-surface-dark font-bold">
                                <span class="material-symbols-outlined text-base">manage_accounts</span>My Profile
                            </a>
                            <a href="profile?tab=orders" class="flex items-center gap-2 px-4 py-2 text-sm text-text-main hover:bg-surface-dark font-bold">
                                <span class="material-symbols-outlined text-base">shopping_bag</span>My Orders
                            </a>
                            <a href="profile?tab=addresses" class="flex items-center gap-2 px-4 py-2 text-sm text-text-main hover:bg-surface-dark font-bold">
                                <span class="material-symbols-outlined text-base">location_on</span>Addresses
                            </a>
                            <div class="border-t border-border-light my-1"></div>
                            <a href="user_logout" class="flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 font-bold">
                                <span class="material-symbols-outlined text-base">logout</span>Sign Out
                            </a>
                        </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login" class="flex h-10 px-4 items-center justify-center rounded-full bg-surface-dark text-text-main hover:bg-primary hover:text-white transition-all border border-border-light text-xs font-bold uppercase gap-1">
                        <span class="material-symbols-outlined text-base">login</span>Sign In
                    </a>
                <?php endif; ?>
                <?php if ($is_wholesale): ?>
                <!-- Wholesale: quotation list + request-quote call to action -->
                <a href="wholesale/list" title="My Quotation List" class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-dark text-text-main hover:bg-primary hover:text-white transition-all relative border border-border-light">
                    <span class="material-symbols-outlined">list_alt</span>
                    <span class="quote-count-badge absolute -top-1 -right-1 h-5 w-5 items-center justify-center rounded-full bg-secondary text-[10px] font-bold text-white shadow-sm ring-2 ring-white <?php echo $quote_count > 0 ? 'flex' : 'hidden'; ?>"><?php echo $quote_count; ?></span>
                </a>
                <a href="wholesale/list" class="hidden sm:flex h-10 px-5 items-center justify-center rounded-full bg-primary text-white hover:bg-secondary transition-all text-xs font-black uppercase tracking-wider gap-1.5 shadow-md">
                    <span class="material-symbols-outlined text-base">request_quote</span>Request Quote
                </a>
                <?php else: ?>
                <a href="cart" class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-dark text-text-main hover:bg-primary hover:text-white transition-all relative border border-border-light">
                    <span class="material-symbols-outlined">shopping_cart</span>
                    <?php if ($cart_count > 0): ?>
                    <span class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-secondary text-[10px] font-bold text-white shadow-sm ring-2 ring-white"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Bottom Navigation -->
<nav class="fixed bottom-0 left-0 z-50 w-full bg-surface-light/95 backdrop-blur-md border-t border-border-light flex justify-around items-center py-3 md:hidden shadow-[0_-5px_20px_rgba(0,0,0,0.05)]">
    <a href="./" class="flex flex-col items-center gap-1 text-xs font-bold <?php echo (!$is_wholesale && basename($_SERVER['PHP_SELF']) == 'index.php') ? 'text-primary' : 'text-text-muted'; ?>">
        <span class="material-symbols-outlined text-2xl">home</span>
        Home
    </a>
    <a href="products" class="flex flex-col items-center gap-1 text-xs font-bold <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'text-primary' : 'text-text-muted'; ?>">
        <span class="material-symbols-outlined text-2xl">inventory_2</span>
        Products
    </a>
    <?php if ($is_wholesale): ?>
    <a href="wholesale/" class="flex flex-col items-center gap-1 text-xs font-bold text-primary">
        <span class="material-symbols-outlined text-2xl">storefront</span>
        Wholesale
    </a>
    <a href="wholesale/list" class="flex flex-col items-center gap-1 text-xs font-bold <?php echo basename($_SERVER['PHP_SELF']) == 'list.php' ? 'text-primary' : 'text-text-muted'; ?>">
        <div class="relative">
            <span class="material-symbols-outlined text-2xl">request_quote</span>
            <span class="quote-count-badge absolute -top-1 -right-2 h-4 w-4 items-center justify-center rounded-full bg-secondary text-[10px] font-bold text-white <?php echo $quote_count > 0 ? 'flex' : 'hidden'; ?>"><?php echo $quote_count; ?></span>
        </div>
        Quote
    </a>
    <?php else: ?>
    <a href="offers" class="flex flex-col items-center gap-1 text-xs font-bold <?php echo basename($_SERVER['PHP_SELF']) == 'offers.php' ? 'text-red-500' : 'text-text-muted'; ?>">
        <span class="material-symbols-outlined text-2xl">local_offer</span>
        Offers
    </a>
    <a href="cart" class="flex flex-col items-center gap-1 text-xs font-bold <?php echo basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'text-primary' : 'text-text-muted'; ?>">
        <div class="relative">
            <span class="material-symbols-outlined text-2xl">shopping_cart</span>
            <?php if ($cart_count > 0): ?>
            <span class="absolute -top-1 -right-2 flex h-4 w-4 items-center justify-center rounded-full bg-secondary text-[10px] font-bold text-white"><?php echo $cart_count; ?></span>
            <?php endif; ?>
        </div>
        Cart
    </a>
    <?php endif; ?>
    <?php if (isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
    <a href="profile" class="flex flex-col items-center gap-1 text-xs font-bold <?php echo in_array(basename($_SERVER['PHP_SELF']), ['profile.php']) ? 'text-primary' : 'text-text-muted'; ?>">
        <span class="material-symbols-outlined text-2xl">manage_accounts</span>
        Profile
    </a>
    <?php else: ?>
    <a href="login" class="flex flex-col items-center gap-1 text-xs font-bold <?php echo in_array(basename($_SERVER['PHP_SELF']), ['login.php','register.php']) ? 'text-primary' : 'text-text-muted'; ?> hover:text-primary transition-colors">
        <span class="material-symbols-outlined text-2xl">person</span>
        Account
    </a>
    <?php endif; ?>
</nav>
<main class="flex-1">
