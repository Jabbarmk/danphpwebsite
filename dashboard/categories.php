<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    require_login_and_permission('categories');
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_GET['id']]);
    header("Location: categories"); exit;
}

include 'includes/header.php';
require_permission('categories');

$allCats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$mainCats = [];
$subsByParent = [];
$hasParentCol = !empty($allCats) && array_key_exists('parent_id', $allCats[0]);
foreach ($allCats as $cat) {
    if (!$hasParentCol || $cat['parent_id'] === null) {
        $mainCats[] = $cat;
    } else {
        $subsByParent[$cat['parent_id']][] = $cat;
    }
}
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">category</span>
        Categories
    </h2>
    <a href="category_form" class="flex items-center gap-2 px-5 py-2.5 rounded-lg bg-primary text-background-dark font-black uppercase text-sm hover:brightness-110 transition-all shadow-lg shadow-primary/20">
        <span class="material-symbols-outlined">add</span>Add Category
    </a>
</div>

<?php if (empty($mainCats)): ?>
<div class="bg-surface-dark rounded-xl border border-border-dark p-12 text-center text-slate-500">No categories yet.</div>
<?php endif; ?>

<div class="space-y-4">
    <?php foreach ($mainCats as $main): ?>
    <div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
        <div class="flex items-center gap-4 px-6 py-4">
            <?php if ($main['image']): ?>
            <img src="<?php echo preg_match('/^http/', $main['image']) ? $main['image'] : '../' . $main['image']; ?>"
                 class="h-12 w-12 object-cover rounded-lg bg-background-dark shrink-0">
            <?php else: ?>
            <div class="h-12 w-12 rounded-lg bg-background-dark flex items-center justify-center text-slate-600 shrink-0">
                <span class="material-symbols-outlined">category</span>
            </div>
            <?php endif; ?>
            <div class="flex-1 min-w-0">
                <p class="font-black text-white"><?php echo htmlspecialchars($main['name']); ?></p>
                <p class="text-xs text-slate-500"><?php echo count($subsByParent[$main['id']] ?? []); ?> subcategories</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="category_form?parent=<?php echo $main['id']; ?>"
                   class="flex items-center gap-1 px-3 py-2 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-primary/10 text-xs font-bold transition-all">
                    <span class="material-symbols-outlined text-sm">add</span>Add Sub
                </a>
                <a href="category_form?id=<?php echo $main['id']; ?>"
                   class="p-2 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-primary/10 transition-all">
                    <span class="material-symbols-outlined text-sm">edit</span>
                </a>
                <a href="categories?action=delete&id=<?php echo $main['id']; ?>"
                   onclick="return confirm('Delete this category? Its subcategories will become independent.')"
                   class="p-2 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all">
                    <span class="material-symbols-outlined text-sm">delete</span>
                </a>
            </div>
        </div>

        <?php if (!empty($subsByParent[$main['id']])): ?>
        <div class="border-t border-border-dark/50 divide-y divide-border-dark/30">
            <?php foreach ($subsByParent[$main['id']] as $sub): ?>
            <div class="flex items-center gap-3 px-6 py-3 pl-16 bg-background-dark/30">
                <span class="material-symbols-outlined text-slate-600 text-sm shrink-0">subdirectory_arrow_right</span>
                <?php if ($sub['image']): ?>
                <img src="<?php echo preg_match('/^http/', $sub['image']) ? $sub['image'] : '../' . $sub['image']; ?>"
                     class="h-8 w-8 object-cover rounded bg-background-dark shrink-0">
                <?php else: ?>
                <div class="h-8 w-8 rounded bg-background-dark flex items-center justify-center text-slate-600 shrink-0">
                    <span class="material-symbols-outlined text-xs">label</span>
                </div>
                <?php endif; ?>
                <p class="flex-1 text-slate-300 text-sm font-semibold"><?php echo htmlspecialchars($sub['name']); ?></p>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="category_form?id=<?php echo $sub['id']; ?>"
                       class="p-1.5 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-primary/10 transition-all">
                        <span class="material-symbols-outlined text-sm">edit</span>
                    </a>
                    <a href="categories?action=delete&id=<?php echo $sub['id']; ?>"
                       onclick="return confirm('Delete this subcategory?')"
                       class="p-1.5 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all">
                        <span class="material-symbols-outlined text-sm">delete</span>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

</main>
</body>
</html>
