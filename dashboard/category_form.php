<?php
include 'includes/header.php';
require_permission('categories');

$category = ['name' => '', 'image' => '', 'parent_id' => null];
$is_edit = false;
$msg = '';

// Fetch main categories for parent dropdown
$mainCats = [];
try {
    $mainCats = $pdo->query("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name")->fetchAll();
} catch (PDOException $e) {}

// Pre-select parent when adding subcategory via "Add Sub" button
$preset_parent = isset($_GET['parent']) ? (int)$_GET['parent'] : null;

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $fetch = $stmt->fetch();
    if ($fetch) {
        $category = $fetch;
        $is_edit = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $image_path = $category['image'];

    // Handle File Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_name = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Validate file type
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $valid_extensions = array("jpg", "jpeg", "png", "gif", "webp");
        
        if (in_array($imageFileType, $valid_extensions)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = 'uploads/' . $file_name; // Store relative path for DB
            } else {
                $msg = "Error uploading file.";
            }
        } else {
            $msg = "Invalid file type. Only JPG, JPEG, PNG, GIF, & WEBP files are allowed.";
        }
    }

    if (empty($msg)) {
        try {
            if ($is_edit) {
                $stmt = $pdo->prepare("UPDATE categories SET name=?, image=?, parent_id=? WHERE id=?");
                $stmt->execute([$name, $image_path, $parent_id, $_GET['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, image, parent_id) VALUES (?, ?, ?)");
                $stmt->execute([$name, $image_path, $parent_id]);
            }
        } catch (PDOException $e) {
            // Fallback without parent_id if column doesn't exist yet
            if ($is_edit) {
                $stmt = $pdo->prepare("UPDATE categories SET name=?, image=? WHERE id=?");
                $stmt->execute([$name, $image_path, $_GET['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, image) VALUES (?, ?)");
                $stmt->execute([$name, $image_path]);
            }
        }
        echo "<script>window.location.href='categories.php';</script>";
        exit;
    }
}
?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <a href="categories" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white hover:border-primary transition-all">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
            <?php echo $is_edit ? 'Edit' : 'Add New'; ?> <span class="text-primary">Category</span>
        </h2>
    </div>

    <?php if ($msg): ?>
        <div class="bg-red-500/20 text-red-500 p-4 rounded-lg mb-6 border border-red-500/50">
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="bg-surface-dark p-8 rounded-xl border border-border-dark space-y-6">
        <div>
            <label class="block text-sm font-bold text-slate-400 mb-2">Parent Category <span class="font-normal text-slate-500">(leave empty for main category)</span></label>
            <select name="parent_id" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                <option value="">— Main Category (no parent) —</option>
                <?php
                $sel_parent = $is_edit ? $category['parent_id'] : ($preset_parent ?? null);
                foreach ($mainCats as $mc):
                    // Don't allow a category to be its own parent
                    if ($is_edit && $mc['id'] == $category['id']) continue;
                ?>
                <option value="<?php echo $mc['id']; ?>" <?php echo $sel_parent == $mc['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($mc['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-400 mb-2">Category Name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-400 mb-2">Category Image</label>
            <div class="flex items-center gap-4">
                <?php if ($category['image']): ?>
                    <img src="<?php echo preg_match('/^http/', $category['image']) ? $category['image'] : '../' . $category['image']; ?>" class="h-20 w-20 object-cover rounded-lg bg-slate-800 border border-border-dark">
                <?php endif; ?>
                <div class="flex-1">
                    <input type="file" name="image" accept="image/*" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-background-dark hover:file:bg-white text-sm">
                    <p class="text-xs text-slate-500 mt-2">Upload a new image to replace the existing one.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-4 pt-4 border-t border-border-dark">
            <a href="categories" class="px-6 py-3 rounded-lg border border-border-dark text-slate-400 font-bold uppercase hover:bg-white/5 transition-all">Cancel</a>
            <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20">
                <?php echo $is_edit ? 'Update Category' : 'Create Category'; ?>
            </button>
        </div>
    </form>
</div>

</main>
</body>
</html>
