<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config.php'; // Correct path to config
require_once __DIR__ . '/permissions.php';

// Any staff role (super_admin, admin, sales, accounts, ...) may reach the
// dashboard - 'user' is reserved for storefront customers and is always
// refused here. Individual pages further restrict by permission below.
if (!isset($_SESSION['user_id']) || empty($_SESSION['role']) || $_SESSION['role'] === 'user') {
    header("Location: login");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Dan Trading</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1" rel="stylesheet" />
    <style>body { font-family: 'Manrope', sans-serif; }</style>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        /* White theme with orange accent. The dashboard pages were written
                           against dark-theme token names (text-white, bg-surface-dark, ...),
                           so the light look is produced by remapping those tokens here in
                           one place instead of editing every page. */
                        "primary": "#ea580c",
                        "background-dark": "#f5f6f8",  /* page background - near white */
                        "surface-dark": "#ffffff",     /* cards / panels */
                        "border-dark": "#e5e7eb",
                        "white": "#1e293b",            /* text-white -> dark slate text */
                        "slate": {
                            300: "#334155",
                            400: "#64748b",
                            500: "#6b7280",
                            600: "#94a3b8",
                            700: "#e2e8f0",
                            800: "#f1f5f9",
                        },
                        "green": { 400: "#15803d" },
                        "red": { 400: "#dc2626" },
                        "yellow": { 400: "#ca8a04" },
                        "blue": { 400: "#2563eb" },
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-background-dark text-white min-h-screen flex">

    <!-- Sidebar -->
    <aside class="w-64 bg-surface-dark border-r border-border-dark flex flex-col fixed h-full z-20">
        <div class="h-20 flex items-center px-6 border-b border-border-dark">
            <span class="material-symbols-outlined text-primary mr-2">build_circle</span>
            <h1 class="text-xl font-black uppercase italic tracking-tighter">Admin Panel</h1>
        </div>
        <nav class="flex-1 p-4 space-y-2 overflow-y-auto">
            <?php if (user_can('dashboard')): ?>
            <a href="./" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="font-bold text-sm">Dashboard</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('products')): ?>
            <a href="products" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="font-bold text-sm">Products</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('categories')): ?>
            <a href="categories" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">category</span>
                <span class="font-bold text-sm">Categories</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('sliders')): ?>
            <a href="sliders" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo in_array(basename($_SERVER['PHP_SELF']), ['sliders.php','slider_form.php']) ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">view_carousel</span>
                <span class="font-bold text-sm">Sliders</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('settings')): ?>
            <a href="settings" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">settings</span>
                <span class="font-bold text-sm">Settings</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('offers')): ?>
            <a href="offers" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'offers.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">local_offer</span>
                <span class="font-bold text-sm">Offers</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('orders')): ?>
            <a href="orders" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">shopping_bag</span>
                <span class="font-bold text-sm">Orders</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('quotes')): ?>
            <a href="quotes" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo in_array(basename($_SERVER['PHP_SELF']), ['quotes.php','quote_details.php','quote_form.php']) ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">request_quote</span>
                <span class="font-bold text-sm">Quotation Requests</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('customers')): ?>
            <a href="users" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">group</span>
                <span class="font-bold text-sm">Customers</span>
            </a>
            <?php endif; ?>
            <?php if (user_can('reviews')): ?>
            <a href="reviews" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'reviews.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">star</span>
                <span class="font-bold text-sm">Reviews</span>
            </a>
            <?php endif; ?>

            <?php if (is_super_admin()): ?>
            <div class="pt-4 mt-4 border-t border-border-dark">
                <p class="px-4 pb-2 text-[10px] font-black uppercase tracking-widest text-slate-600">Administration</p>
                <a href="staff" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo in_array(basename($_SERVER['PHP_SELF']), ['staff.php','staff_form.php']) ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                    <span class="material-symbols-outlined">badge</span>
                    <span class="font-bold text-sm">Staff</span>
                </a>
                <a href="roles" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'roles.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                    <span class="material-symbols-outlined">admin_panel_settings</span>
                    <span class="font-bold text-sm">Roles &amp; Permissions</span>
                </a>
            </div>
            <?php endif; ?>

            <a href="../" target="_blank" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors text-slate-400 mt-8 border-t border-border-dark">
                <span class="material-symbols-outlined">open_in_new</span>
                <span class="font-bold text-sm">View Store</span>
            </a>
        </nav>
        <div class="p-4 border-t border-border-dark">
            <p class="px-4 pb-2 text-xs text-slate-500 truncate">
                Signed in as <span class="text-slate-300 font-bold"><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></span>
                <span class="block text-[10px] uppercase tracking-widest text-primary/80"><?php echo htmlspecialchars($_SESSION['role_label'] ?? ($_SESSION['role'] ?? '')); ?></span>
            </p>
            <a href="logout" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-red-500/10 hover:text-red-500 text-slate-400 transition-colors">
                <span class="material-symbols-outlined">logout</span>
                <span class="font-bold text-sm">Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 ml-64 p-8 overflow-y-auto h-screen">
