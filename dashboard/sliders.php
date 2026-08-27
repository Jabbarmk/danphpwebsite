<?php
// Handle actions before any output
if (isset($_GET['delete'])) {
    session_start();
    require_once __DIR__ . '/../config.php';
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header("Location: login"); exit; }
    $id = (int)$_GET['delete'];
    $row = $pdo->prepare("SELECT image FROM sliders WHERE id = ?");
    $row->execute([$id]);
    $r = $row->fetch();
    if ($r && $r['image'] && !preg_match('/^http/', $r['image']) && file_exists('../' . $r['image'])) {
        @unlink('../' . $r['image']);
    }
    $pdo->prepare("DELETE FROM sliders WHERE id = ?")->execute([$id]);
    header("Location: sliders"); exit;
}

if (isset($_GET['toggle'])) {
    session_start();
    require_once __DIR__ . '/../config.php';
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header("Location: login"); exit; }
    $id = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE sliders SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
    header("Location: sliders"); exit;
}

if (isset($_GET['gradient'])) {
    session_start();
    require_once __DIR__ . '/../config.php';
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header("Location: login"); exit; }
    $id = (int)$_GET['gradient'];
    $pdo->prepare("UPDATE sliders SET show_gradient = 1 - show_gradient WHERE id = ?")->execute([$id]);
    header("Location: sliders"); exit;
}

include 'includes/header.php';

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

$slides = $pdo->query("SELECT * FROM sliders ORDER BY sort_order ASC, id ASC")->fetchAll();
?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
        <div class="flex items-center gap-4">
            <a href="./" class="p-2 rounded-lg bg-surface-dark border border-border-dark text-slate-400 hover:text-white transition-all">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <div>
                <h2 class="text-3xl font-black uppercase italic tracking-tight text-white">
                    Home Page <span class="text-primary">Sliders</span>
                </h2>
                <p class="text-slate-500 text-sm mt-1">Manage hero banner slides shown on the home page</p>
            </div>
        </div>
        <a href="slider_form" class="flex items-center gap-2 px-5 py-3 bg-primary text-background-dark font-black uppercase text-sm rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20">
            <span class="material-symbols-outlined">add</span>
            Add New Slide
        </a>
    </div>

    <?php if (empty($slides)): ?>
    <!-- Empty State -->
    <div class="bg-surface-dark border border-border-dark rounded-xl p-16 text-center">
        <span class="material-symbols-outlined text-6xl text-slate-600 mb-4 block">photo_library</span>
        <h3 class="text-xl font-bold text-white mb-2">No slides yet</h3>
        <p class="text-slate-400 mb-6">Add your first hero slide to display on the home page.</p>
        <a href="slider_form" class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-background-dark font-black uppercase text-sm rounded-lg">
            <span class="material-symbols-outlined">add</span> Add First Slide
        </a>
    </div>
    <?php else: ?>

    <!-- Slides List -->
    <div class="flex flex-col gap-4">
        <?php foreach ($slides as $slide): ?>
        <div class="bg-surface-dark border border-border-dark rounded-xl overflow-hidden flex flex-col md:flex-row items-stretch hover:border-primary/30 transition-all group">

            <!-- Thumbnail -->
            <div class="w-full md:w-56 shrink-0 relative bg-black overflow-hidden" style="min-height:140px;">
                <?php if (!empty($slide['image'])): ?>
                <img src="<?php echo preg_match('/^http/', $slide['image']) ? $slide['image'] : '../' . $slide['image']; ?>"
                     alt="Slide" class="absolute inset-0 w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity">
                <?php if (!empty($slide['show_gradient'])): ?>
                <div class="absolute inset-0" style="background-image: linear-gradient(90deg, rgba(194,65,12,0.95) 0%, rgba(194,65,12,0.75) 10%, rgba(194,65,12,0.0) 100%);"></div>
                <?php else: ?>
                <div class="absolute inset-0 bg-gradient-to-r from-black/60 to-transparent"></div>
                <?php endif; ?>
                <?php else: ?>
                <div class="absolute inset-0 flex items-center justify-center text-slate-600">
                    <span class="material-symbols-outlined text-5xl">image</span>
                </div>
                <?php endif; ?>
                <div class="absolute top-3 left-3 h-7 w-7 rounded-full bg-primary text-background-dark text-xs font-black flex items-center justify-center shadow">
                    <?php echo (int)$slide['sort_order']; ?>
                </div>
            </div>

            <!-- Info -->
            <div class="flex-1 p-6 flex flex-col justify-center">
                <?php if (!empty($slide['badge'])): ?>
                <span class="text-[10px] font-black uppercase tracking-widest text-secondary mb-1"><?php echo htmlspecialchars($slide['badge']); ?></span>
                <?php endif; ?>
                <h3 class="text-lg font-black text-white mb-1 line-clamp-1"><?php echo htmlspecialchars($slide['title']); ?></h3>
                <?php if (!empty($slide['subtitle'])): ?>
                <p class="text-slate-400 text-sm line-clamp-2 mb-3"><?php echo htmlspecialchars($slide['subtitle']); ?></p>
                <?php endif; ?>
                <?php if (!empty($slide['btn_text'])): ?>
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-xs bg-border-dark text-slate-300 px-2 py-0.5 rounded font-bold"><?php echo htmlspecialchars($slide['btn_text']); ?></span>
                    <span class="material-symbols-outlined text-xs text-slate-600">arrow_forward</span>
                    <span class="text-xs text-slate-600 font-mono"><?php echo htmlspecialchars($slide['btn_link']); ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <div class="flex md:flex-col items-center justify-end gap-2 p-5 shrink-0 border-t md:border-t-0 md:border-l border-border-dark">
                <button onclick="window.location='sliders.php?toggle=<?php echo $slide['id']; ?>'"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-black uppercase cursor-pointer <?php echo $slide['is_active'] ? 'bg-green-500/10 text-green-400 border border-green-500/20 hover:bg-green-500 hover:text-white' : 'bg-slate-700/50 text-slate-400 border border-border-dark hover:bg-white/10'; ?> transition-all">
                    <span class="material-symbols-outlined text-sm"><?php echo $slide['is_active'] ? 'visibility' : 'visibility_off'; ?></span>
                    <?php echo $slide['is_active'] ? 'Active' : 'Hidden'; ?>
                </button>
                <button onclick="window.location='sliders.php?gradient=<?php echo $slide['id']; ?>'"
                        title="<?php echo !empty($slide['show_gradient']) ? 'Gradient overlay is on - click to hide' : 'Gradient overlay is off - click to show'; ?>"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-black uppercase cursor-pointer <?php echo !empty($slide['show_gradient']) ? 'bg-secondary/10 text-secondary border border-secondary/20 hover:bg-secondary hover:text-white' : 'bg-slate-700/50 text-slate-400 border border-border-dark hover:bg-white/10'; ?> transition-all">
                    <span class="material-symbols-outlined text-sm">gradient</span>
                    <?php echo !empty($slide['show_gradient']) ? 'Gradient' : 'No Gradient'; ?>
                </button>
                <a href="slider_form?id=<?php echo $slide['id']; ?>"
                   class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary/10 text-primary border border-primary/20 text-xs font-bold hover:bg-primary hover:text-background-dark transition-all">
                    <span class="material-symbols-outlined text-sm">edit</span> Edit
                </a>
                <a href="sliders?delete=<?php echo $slide['id']; ?>"
                   onclick="return confirm('Delete this slide?')"
                   class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-500/10 text-red-400 border border-red-500/20 text-xs font-bold hover:bg-red-500 hover:text-white transition-all">
                    <span class="material-symbols-outlined text-sm">delete</span> Delete
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Info Box -->
    <div class="mt-8 bg-surface-dark border border-border-dark rounded-xl p-5 flex items-start gap-4">
        <span class="material-symbols-outlined text-primary text-2xl mt-0.5 shrink-0">info</span>
        <div>
            <p class="text-white font-bold text-sm mb-1">How slides work</p>
            <p class="text-slate-400 text-sm">Active slides appear as a hero carousel on the home page, ordered by <strong class="text-white">Sort Order</strong> (lowest first). If no slides are active, a default static slide is shown automatically.</p>
        </div>
    </div>
</div>

</main>
</body>
</html>
