<?php
include 'includes/header.php';

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    echo "<script>window.location.href='products.php';</script>";
}

// Fetch Products
$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
$products = $stmt->fetchAll();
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
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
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
                    <td class="px-6 py-4 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="product_form?id=<?php echo $product['id']; ?>" class="p-2 text-slate-400 hover:text-white bg-background-dark rounded hover:bg-slate-700 transition-colors">
                                <span class="material-symbols-outlined text-sm">edit</span>
                            </a>
                            <a href="products?action=delete&id=<?php echo $product['id']; ?>" onclick="return confirm('Are you sure?')" class="p-2 text-slate-400 hover:text-red-500 bg-background-dark rounded hover:bg-red-500/10 transition-colors">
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
