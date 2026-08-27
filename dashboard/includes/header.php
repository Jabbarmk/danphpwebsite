<?php
session_start();
require_once __DIR__ . '/../../config.php'; // Correct path to config

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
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
                        "primary": "#f2f20d",
                        "background-dark": "#0a0a05",
                        "surface-dark": "#181811",
                        "border-dark": "#393928",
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
            <a href="./" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="font-bold text-sm">Dashboard</span>
            </a>
            <a href="products" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="font-bold text-sm">Products</span>
            </a>
            <a href="categories" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">category</span>
                <span class="font-bold text-sm">Categories</span>
            </a>
            <a href="sliders" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo in_array(basename($_SERVER['PHP_SELF']), ['sliders.php','slider_form.php']) ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">view_carousel</span>
                <span class="font-bold text-sm">Sliders</span>
            </a>
            <a href="settings" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">settings</span>
                <span class="font-bold text-sm">Settings</span>
            </a>
            <a href="offers" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'offers.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">local_offer</span>
                <span class="font-bold text-sm">Offers</span>
            </a>
            <a href="orders" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">shopping_bag</span>
                <span class="font-bold text-sm">Orders</span>
            </a>
            <a href="users" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">group</span>
                <span class="font-bold text-sm">Users</span>
            </a>
            <a href="reviews" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors <?php echo basename($_SERVER['PHP_SELF']) == 'reviews.php' ? 'bg-primary/10 text-primary' : 'text-slate-400'; ?>">
                <span class="material-symbols-outlined">star</span>
                <span class="font-bold text-sm">Reviews</span>
            </a>
            <a href="../" target="_blank" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white/5 transition-colors text-slate-400 mt-8 border-t border-border-dark">
                <span class="material-symbols-outlined">open_in_new</span>
                <span class="font-bold text-sm">View Store</span>
            </a>
        </nav>
        <div class="p-4 border-t border-border-dark">
            <a href="logout" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-red-500/10 hover:text-red-500 text-slate-400 transition-colors">
                <span class="material-symbols-outlined">logout</span>
                <span class="font-bold text-sm">Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 ml-64 p-8 overflow-y-auto h-screen">
