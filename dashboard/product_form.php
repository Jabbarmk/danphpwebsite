<?php
// Must run before any output so header() redirect works
if (isset($_GET['delete_image'])) {
    session_start();
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/includes/permissions.php';
    require_login_and_permission('products');
    $img_id = (int)$_GET['delete_image'];
    $pid    = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM product_images WHERE id = ?");
    $stmt->execute([$img_id]);
    header("Location: product_form?id=" . $pid);
    exit;
}

include 'includes/header.php';
require_permission('products');

$product = [
    'name' => '', 'description' => '', 'price' => '', 'sale_price' => '', 'category_id' => '',
    'image' => '', 'is_featured' => 0, 'is_on_offer' => 0, 'item_code' => ''
];
$is_edit = false;
$product_images = [];

// Auto-suggest next item code (max numeric code + 1, starting at 1001)
try {
    $next_code_row = $pdo->query("SELECT COALESCE(MAX(CAST(item_code AS UNSIGNED)), 1000) + 1 AS next_code FROM products WHERE item_code REGEXP '^[0-9]+$'")->fetch();
    $suggested_code = $next_code_row['next_code'] ?? 1001;
} catch (PDOException $e) {
    $suggested_code = 1001; // column not yet migrated
}

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $fetch = $stmt->fetch();
    if ($fetch) {
        $product = $fetch;
        $is_edit = true;
        
        // Fetch Additional Images
        $stmt_img = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
        $stmt_img->execute([$_GET['id']]);
        $product_images = $stmt_img->fetchAll();
    }
}

// Fetch Categories with hierarchy
$allCats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$mainCatsList = [];
$subsByCat = [];
foreach ($allCats as $c) {
    if ($c['parent_id'] === null) $mainCatsList[] = $c;
    else $subsByCat[$c['parent_id']][] = $c;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $sale_price = !empty($_POST['sale_price']) ? $_POST['sale_price'] : NULL;
    $category_id = $_POST['category_id'];
    $is_on_offer = isset($_POST['is_on_offer']) ? 1 : 0;
    $item_code = trim($_POST['item_code'] ?? '');
    $image = $product['image'];
    
    // Handle Main Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_name = time() . '_main_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Validate file type
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $valid_extensions = array("jpg", "jpeg", "png", "gif", "webp");
        
        if (in_array($imageFileType, $valid_extensions)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = 'uploads/' . $file_name;
            }
        }
    }

    $product_id = $_GET['id'] ?? null;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;

    if ($is_edit) {
        $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, sale_price=?, category_id=?, image=?, is_featured=?, is_on_offer=?, item_code=? WHERE id=?");
        $stmt->execute([$name, $description, $price, $sale_price, $category_id, $image, $is_featured, $is_on_offer, $item_code ?: null, $product_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, sale_price, category_id, image, is_featured, is_on_offer, item_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $sale_price, $category_id, $image, $is_featured, $is_on_offer, $item_code ?: null]);
        $product_id = $pdo->lastInsertId();
    }
    
    // Handle Multiple Additional Images Upload
    if (isset($_FILES['additional_images'])) {
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

        foreach ($_FILES['additional_images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['additional_images']['error'][$key] === 0) {
                $file_name = time() . '_' . $key . '_' . basename($_FILES['additional_images']['name'][$key]);
                $target_file = $upload_dir . $file_name;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                $valid_extensions = array("jpg", "jpeg", "png", "gif", "webp");

                if (in_array($imageFileType, $valid_extensions)) {
                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $image_path = 'uploads/' . $file_name;
                        $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                        $stmt->execute([$product_id, $image_path]);
                    }
                }
            }
        }
    }
    
    echo "<script>window.location.href='products.php';</script>";
}

?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <a href="products" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white hover:border-primary transition-all">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
            <?php echo $is_edit ? 'Edit' : 'Add New'; ?> <span class="text-primary">Product</span>
        </h2>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-surface-dark p-8 rounded-xl border border-border-dark space-y-6">
        <!-- Fields -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Item Code</label>
                <input type="text" name="item_code"
                    value="<?php echo htmlspecialchars(($product['item_code'] ?? '') ?: ($is_edit ? '' : $suggested_code)); ?>"
                    placeholder="e.g. <?php echo $suggested_code; ?>"
                    class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white font-mono focus:outline-none focus:border-primary transition-colors">
                <p class="text-xs text-slate-500 mt-1">Auto-suggested — you can edit it freely.</p>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-bold text-slate-400 mb-2">Product Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            
            <div class="md:col-span-2">
                <label class="block text-sm font-bold text-slate-400 mb-2">Description</label>
                <textarea name="description" rows="4" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors"><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Price (<?php echo CURRENCY; ?>)</label>
                <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price']); ?>" required class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Sale Price (<?php echo CURRENCY; ?>)</label>
                <input type="number" step="0.01" name="sale_price" value="<?php echo htmlspecialchars($product['sale_price']); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Category</label>
                <select name="category_id" required class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                    <option value="">Select Category</option>
                    <?php foreach ($mainCatsList as $mc): ?>
                    <option value="<?php echo $mc['id']; ?>" <?php echo $product['category_id'] == $mc['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($mc['name']); ?>
                    </option>
                    <?php foreach ($subsByCat[$mc['id']] ?? [] as $sc): ?>
                    <option value="<?php echo $sc['id']; ?>" <?php echo $product['category_id'] == $sc['id'] ? 'selected' : ''; ?>>
                        &nbsp;&nbsp;└ <?php echo htmlspecialchars($sc['name']); ?>
                    </option>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="space-y-3 py-3">
                <div class="flex items-center gap-4">
                    <input type="checkbox" id="is_featured" name="is_featured" value="1" <?php echo !empty($product['is_featured']) ? 'checked' : ''; ?> class="w-5 h-5 bg-background-dark border border-border-dark rounded text-primary focus:ring-primary cursor-pointer">
                    <label for="is_featured" class="text-sm font-bold text-white cursor-pointer select-none">Mark as Best Seller / Featured</label>
                </div>
                <div class="flex items-center gap-4">
                    <input type="checkbox" id="is_on_offer" name="is_on_offer" value="1" <?php echo !empty($product['is_on_offer']) ? 'checked' : ''; ?> class="w-5 h-5 bg-background-dark border border-border-dark rounded text-primary focus:ring-primary cursor-pointer">
                    <label for="is_on_offer" class="text-sm font-bold text-white cursor-pointer select-none">Mark as Special Offer <span class="text-slate-500 font-normal">(requires sale price)</span></label>
                </div>
            </div>

            <!-- Main Image -->
            <div class="md:col-span-2 border-b border-border-dark pb-6 mb-6">
                <label class="block text-sm font-bold text-slate-400 mb-2">Main Product Image</label>
                <div class="flex items-center gap-4">
                    <?php if ($product['image']): ?>
                        <div class="shrink-0">
                            <img src="<?php echo preg_match('/^http/', $product['image']) ? $product['image'] : '../' . $product['image']; ?>" class="h-20 w-20 object-cover rounded-lg bg-slate-800 border border-border-dark">
                        </div>
                    <?php endif; ?>
                    <div class="flex-1">
                        <input type="file" name="image" accept="image/*" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-background-dark hover:file:bg-white text-sm">
                    </div>
                </div>
            </div>

            <!-- Multiple Images -->
            <div class="md:col-span-2">
                <label class="block text-sm font-bold text-slate-400 mb-2">Additional Images</label>
                
                <!-- Existing Additional Images -->
                 <?php if (!empty($product_images)): ?>
                <div class="flex flex-wrap gap-4 mb-4">
                    <?php foreach ($product_images as $img): ?>
                    <div class="relative group">
                        <img src="../<?php echo $img['image_path']; ?>" class="h-20 w-20 object-cover rounded-lg border border-border-dark">
                        <a href="product_form?id=<?php echo $_GET['id']; ?>&delete_image=<?php echo $img['id']; ?>" onclick="return confirm('Delete this image?')" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <span class="material-symbols-outlined text-xs block">close</span>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="flex-1">
                    <input type="file" name="additional_images[]" multiple accept="image/*" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-background-dark hover:file:bg-white text-sm">
                    <p class="text-xs text-slate-500 mt-2">Hold Ctrl (Cmd) to select multiple images.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-4 pt-4 border-t border-border-dark">
            <a href="products" class="px-6 py-3 rounded-lg border border-border-dark text-slate-400 font-bold uppercase hover:bg-white/5 transition-all">Cancel</a>
            <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20">
                <?php echo $is_edit ? 'Update Product' : 'Create Product'; ?>
            </button>
        </div>
    </form>
</div>

</main>
</body>
</html>
