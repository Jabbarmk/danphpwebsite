<?php
include 'includes/header.php';
require_permission('sliders');

// Auto-create table if not exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sliders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        badge VARCHAR(255) DEFAULT '',
        title VARCHAR(500) NOT NULL DEFAULT '',
        subtitle TEXT DEFAULT '',
        btn_text VARCHAR(100) DEFAULT 'Browse Catalog',
        btn_link VARCHAR(255) DEFAULT 'products.php',
        image VARCHAR(1000) DEFAULT '',
        show_gradient TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    // Add the gradient toggle to installs created before this column existed
    $hasGradient = $pdo->query("SHOW COLUMNS FROM sliders LIKE 'show_gradient'")->fetch();
    if (!$hasGradient) {
        $pdo->exec("ALTER TABLE sliders ADD COLUMN show_gradient TINYINT(1) NOT NULL DEFAULT 0 AFTER image");
    }
} catch (PDOException $e) {}

$slide = [
    'badge'         => 'Dar Al Nahda Trading',
    'title'         => '',
    'subtitle'      => '',
    'btn_text'      => 'Browse Catalog',
    'btn_link'      => 'products.php',
    'image'         => '',
    'show_gradient' => 0,
    'sort_order'    => 0,
    'is_active'     => 1,
];
$is_edit = false;

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM sliders WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $fetch = $stmt->fetch();
    if ($fetch) { $slide = $fetch; $is_edit = true; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $badge      = trim($_POST['badge']      ?? '');
    $title      = trim($_POST['title']      ?? '');
    $subtitle   = trim($_POST['subtitle']   ?? '');
    $btn_text   = trim($_POST['btn_text']   ?? '');
    $btn_link   = trim($_POST['btn_link']   ?? 'products.php');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $is_active  = isset($_POST['is_active']) ? 1 : 0;
    $show_grad  = isset($_POST['show_gradient']) ? 1 : 0;
    $image      = $slide['image'];

    // File upload takes priority over URL
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $fname = time() . '_slider_' . basename($_FILES['image_file']['name']);
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $upload_dir . $fname)) {
                $image = 'uploads/' . $fname;
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image = trim($_POST['image_url']);
    }

    if ($is_edit) {
        $pdo->prepare("UPDATE sliders SET badge=?, title=?, subtitle=?, btn_text=?, btn_link=?, image=?, show_gradient=?, sort_order=?, is_active=? WHERE id=?")
            ->execute([$badge, $title, $subtitle, $btn_text, $btn_link, $image, $show_grad, $sort_order, $is_active, (int)$_GET['id']]);
    } else {
        $pdo->prepare("INSERT INTO sliders (badge, title, subtitle, btn_text, btn_link, image, show_gradient, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$badge, $title, $subtitle, $btn_text, $btn_link, $image, $show_grad, $sort_order, $is_active]);
    }
    echo "<script>window.location.href='sliders.php';</script>";
    exit;
}
?>

<div class="max-w-3xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <a href="sliders" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white transition-all">
            <span class="material-symbols-outlined">arrow_back</span>
        </a>
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
            <?php echo $is_edit ? 'Edit' : 'New'; ?> <span class="text-primary">Slide</span>
        </h2>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-surface-dark p-8 rounded-xl border border-border-dark space-y-6">

        <!-- Badge -->
        <div>
            <label class="block text-sm font-bold text-slate-400 mb-2">
                Badge Text <span class="text-slate-600 font-normal">(small pill shown above the title)</span>
            </label>
            <input type="text" name="badge" value="<?php echo htmlspecialchars($slide['badge']); ?>"
                   placeholder="e.g. Dar Al Nahda Trading"
                   class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
        </div>

        <!-- Title -->
        <div>
            <label class="block text-sm font-bold text-slate-400 mb-2">Title <span class="text-red-400">*</span></label>
            <input type="text" name="title" required value="<?php echo htmlspecialchars($slide['title']); ?>"
                   placeholder="e.g. Quality Products For Your Business"
                   class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
        </div>

        <!-- Subtitle -->
        <div>
            <label class="block text-sm font-bold text-slate-400 mb-2">Subtitle / Description</label>
            <textarea name="subtitle" rows="3"
                      placeholder="Short description shown below the title..."
                      class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors"><?php echo htmlspecialchars($slide['subtitle']); ?></textarea>
        </div>

        <!-- CTA Button -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Button Text</label>
                <input type="text" name="btn_text" value="<?php echo htmlspecialchars($slide['btn_text']); ?>"
                       placeholder="Browse Catalog"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Button Link</label>
                <input type="text" name="btn_link" value="<?php echo htmlspecialchars($slide['btn_link']); ?>"
                       placeholder="products.php"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white font-mono text-sm focus:outline-none focus:border-primary transition-colors">
            </div>
        </div>

        <!-- Background Image -->
        <div class="border-t border-border-dark pt-6">
            <label class="block text-sm font-bold text-slate-400 mb-4">Background Image</label>

            <?php if (!empty($slide['image'])): ?>
            <div class="mb-4 relative rounded-xl overflow-hidden" style="height:160px;">
                <img src="<?php echo preg_match('/^http/', $slide['image']) ? $slide['image'] : '../' . $slide['image']; ?>"
                     class="w-full h-full object-cover opacity-70">
                <div class="absolute inset-0 bg-gradient-to-r from-black/60 to-transparent flex items-end px-5 pb-4">
                    <span class="text-white text-xs font-bold opacity-80">Current image</span>
                </div>
            </div>
            <?php endif; ?>

            <div class="space-y-4">
                <div>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Upload image file</p>
                    <input type="file" name="image_file" accept="image/*"
                           class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-background-dark hover:file:bg-white">
                </div>
                <div class="flex items-center gap-4">
                    <div class="flex-1 h-px bg-border-dark"></div>
                    <span class="text-xs text-slate-600 font-bold uppercase">or</span>
                    <div class="flex-1 h-px bg-border-dark"></div>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Paste image URL</p>
                    <input type="url" name="image_url"
                           value="<?php echo preg_match('/^http/', $slide['image'] ?? '') ? htmlspecialchars($slide['image']) : ''; ?>"
                           placeholder="https://example.com/banner.jpg"
                           class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white font-mono text-sm focus:outline-none focus:border-primary transition-colors">
                </div>
            </div>

            <!-- Gradient Overlay -->
            <div class="mt-6 pt-6 border-t border-border-dark">
                <div class="flex items-start gap-3">
                    <input type="checkbox" id="show_gradient" name="show_gradient" value="1"
                           <?php echo !empty($slide['show_gradient']) ? 'checked' : ''; ?>
                           onchange="document.getElementById('gradPreview').style.opacity = this.checked ? 1 : 0;"
                           class="w-5 h-5 mt-0.5 shrink-0 bg-background-dark border border-border-dark rounded text-primary focus:ring-primary cursor-pointer">
                    <div>
                        <label for="show_gradient" class="text-sm font-bold text-white cursor-pointer select-none">
                            Show gradient overlay
                        </label>
                        <p class="text-xs text-slate-500 mt-1">
                            Fades an orange tint from the left so the title and subtitle stay readable over a busy photo.
                            Leave off to show the image exactly as uploaded.
                        </p>
                    </div>
                </div>

                <!-- Live preview of the overlay -->
                <div class="mt-4 relative rounded-xl overflow-hidden bg-black" style="height:120px;">
                    <?php if (!empty($slide['image'])): ?>
                    <img src="<?php echo preg_match('/^http/', $slide['image']) ? $slide['image'] : '../' . $slide['image']; ?>"
                         class="absolute inset-0 w-full h-full object-cover">
                    <?php endif; ?>
                    <div id="gradPreview" class="absolute inset-0 transition-opacity duration-300"
                         style="opacity:<?php echo !empty($slide['show_gradient']) ? '1' : '0'; ?>;
                                background-image: linear-gradient(90deg, rgba(194,65,12,0.95) 0%, rgba(194,65,12,0.75) 10%, rgba(194,65,12,0.0) 100%);"></div>
                    <div class="absolute inset-0 flex items-center px-5">
                        <span class="text-white text-sm font-black uppercase drop-shadow">Overlay preview</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sort Order & Active -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-border-dark pt-6">
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Sort Order</label>
                <input type="number" name="sort_order" min="0"
                       value="<?php echo (int)$slide['sort_order']; ?>"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                <p class="text-xs text-slate-600 mt-1">Lower number = shown first.</p>
            </div>
            <div class="flex items-center gap-3 pt-8">
                <input type="checkbox" id="is_active" name="is_active" value="1"
                       <?php echo $slide['is_active'] ? 'checked' : ''; ?>
                       class="w-5 h-5 bg-background-dark border border-border-dark rounded text-primary focus:ring-primary cursor-pointer">
                <label for="is_active" class="text-sm font-bold text-white cursor-pointer select-none">
                    Active <span class="text-slate-500 font-normal">(visible on home page)</span>
                </label>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-4 pt-4 border-t border-border-dark">
            <a href="sliders" class="px-6 py-3 rounded-lg border border-border-dark text-slate-400 font-bold uppercase hover:bg-white/5 transition-all">Cancel</a>
            <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20">
                <?php echo $is_edit ? 'Update Slide' : 'Create Slide'; ?>
            </button>
        </div>
    </form>
</div>

</main>
</body>
</html>
