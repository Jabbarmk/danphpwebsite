<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

// Approve / reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_review'])) {
    require_login_and_permission('reviews');
    $rid    = (int)$_POST['review_id'];
    $status = (int)$_POST['approve'];
    $pdo->prepare("UPDATE reviews SET is_approved = ? WHERE id = ?")->execute([$status, $rid]);

    // Recalculate product rating & count from approved reviews
    $r = $pdo->prepare("SELECT product_id FROM reviews WHERE id = ?");
    $r->execute([$rid]);
    $pid = $r->fetchColumn();
    $agg = $pdo->prepare("SELECT ROUND(AVG(rating)) as avg_r, COUNT(*) as cnt FROM reviews WHERE product_id = ? AND is_approved = 1");
    $agg->execute([$pid]);
    $data = $agg->fetch();
    $pdo->prepare("UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?")
        ->execute([$data['avg_r'] ?? 5, $data['cnt'] ?? 0, $pid]);

    header("Location: reviews?msg=updated"); exit;
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    require_login_and_permission('reviews');
    $rid = (int)$_POST['review_id'];
    $r = $pdo->prepare("SELECT product_id FROM reviews WHERE id = ?");
    $r->execute([$rid]);
    $pid = $r->fetchColumn();
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$rid]);
    // Recalculate
    $agg = $pdo->prepare("SELECT ROUND(AVG(rating)) as avg_r, COUNT(*) as cnt FROM reviews WHERE product_id = ? AND is_approved = 1");
    $agg->execute([$pid]);
    $data = $agg->fetch();
    $pdo->prepare("UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?")
        ->execute([$data['avg_r'] ?? 5, $data['cnt'] ?? 0, $pid]);
    header("Location: reviews?msg=deleted"); exit;
}

include 'includes/header.php';
require_permission('reviews');

$reviews = $pdo->query("
    SELECT r.*, u.full_name, u.username, u.email, p.name AS product_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.id
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">star</span>
        Reviews
    </h2>
    <span class="text-slate-400 text-sm font-bold"><?php echo count($reviews); ?> total reviews</span>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">check_circle</span>
    <?php echo $_GET['msg'] === 'deleted' ? 'Review deleted.' : 'Review updated.'; ?>
</div>
<?php endif; ?>

<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">Product</th>
                    <th class="px-6 py-4">User</th>
                    <th class="px-6 py-4">Rating</th>
                    <th class="px-6 py-4">Comment</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Date</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php if (empty($reviews)): ?>
                <tr><td colspan="7" class="px-6 py-12 text-center text-slate-500">No reviews yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($reviews as $rev): ?>
                <tr class="hover:bg-white/5 transition-colors">
                    <td class="px-6 py-4 font-bold text-white max-w-[140px] truncate"><?php echo htmlspecialchars($rev['product_name']); ?></td>
                    <td class="px-6 py-4">
                        <p class="font-bold text-white"><?php echo htmlspecialchars($rev['full_name'] ?: $rev['username']); ?></p>
                        <p class="text-xs"><?php echo htmlspecialchars($rev['email']); ?></p>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex gap-0.5">
                            <?php for($i=1;$i<=5;$i++): ?>
                            <span class="material-symbols-outlined text-sm <?php echo $i <= $rev['rating'] ? 'text-yellow-400' : 'text-slate-600'; ?>">star</span>
                            <?php endfor; ?>
                        </div>
                    </td>
                    <td class="px-6 py-4 max-w-[200px]">
                        <p class="truncate"><?php echo htmlspecialchars($rev['comment'] ?? ''); ?></p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $rev['is_approved'] ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                            <?php echo $rev['is_approved'] ? 'Approved' : 'Pending'; ?>
                        </span>
                    </td>
                    <td class="px-6 py-4"><?php echo date('M j, Y', strtotime($rev['created_at'])); ?></td>
                    <td class="px-6 py-4 text-right flex items-center justify-end gap-2">
                        <?php if (!$rev['is_approved']): ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                            <input type="hidden" name="approve" value="1">
                            <button type="submit" name="approve_review" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-green-400 hover:bg-green-500/10 transition-all" title="Approve">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                            </button>
                        </form>
                        <?php else: ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                            <input type="hidden" name="approve" value="0">
                            <button type="submit" name="approve_review" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-yellow-400 hover:bg-yellow-500/10 transition-all" title="Unapprove">
                                <span class="material-symbols-outlined text-sm">unpublished</span>
                            </button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Delete this review?');">
                            <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                            <button type="submit" name="delete_review" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all" title="Delete">
                                <span class="material-symbols-outlined text-sm">delete</span>
                            </button>
                        </form>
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
