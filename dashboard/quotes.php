<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';

require_once __DIR__ . '/includes/quotation_tables.php';
ensure_quotation_tables($pdo);

// Handle deletes before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_quote_id'])) {
    require_login_and_permission('quotes');
    $del_id = (int)$_POST['delete_quote_id'];
    $pdo->prepare("DELETE FROM quotation_items WHERE quotation_id = ?")->execute([$del_id]);
    $pdo->prepare("DELETE FROM quotation_requests WHERE id = ?")->execute([$del_id]);
    header("Location: quotes?deleted=1");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_quotation_id'])) {
    require_login_and_permission('quotes');
    $del_id = (int)$_POST['delete_quotation_id'];
    $pdo->prepare("DELETE FROM quotation_lines WHERE quotation_id = ?")->execute([$del_id]);
    $pdo->prepare("DELETE FROM quotations WHERE id = ?")->execute([$del_id]);
    header("Location: quotes?quotation_deleted=1");
    exit;
}

include 'includes/header.php';
require_permission('quotes');

// Fetch quotation requests with their item counts
$quotes = $pdo->query("
    SELECT q.*,
           (SELECT COUNT(*) FROM quotation_items qi WHERE qi.quotation_id = q.id) AS product_count,
           (SELECT COALESCE(SUM(qi.quantity),0) FROM quotation_items qi WHERE qi.quotation_id = q.id) AS total_qty
    FROM quotation_requests q
    ORDER BY q.created_at DESC
")->fetchAll();

// Fetch created quotations with line counts and totals
$quotations = $pdo->query("
    SELECT qt.*,
           (SELECT COUNT(*) FROM quotation_lines ql WHERE ql.quotation_id = qt.id) AS line_count,
           (SELECT COALESCE(SUM(ql.quantity * ql.unit_price),0) FROM quotation_lines ql WHERE ql.quotation_id = qt.id) AS subtotal
    FROM quotations qt
    ORDER BY qt.created_at DESC
")->fetchAll();
?>

<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-4xl text-primary">request_quote</span>
        Quotation Requests
    </h2>
    <a href="quote_form" class="flex items-center gap-2 px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20">
        <span class="material-symbols-outlined">add</span>
        Create Quotation
    </a>
</div>
<?php if (isset($_GET['deleted'])): ?>
<div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">check_circle</span> Quotation request deleted successfully.
</div>
<?php endif; ?>
<?php if (isset($_GET['quotation_deleted'])): ?>
<div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
    <span class="material-symbols-outlined">check_circle</span> Quotation deleted successfully.
</div>
<?php endif; ?>

<?php if (empty($quotes)): ?>
<div class="bg-surface-dark rounded-xl border border-dashed border-border-dark text-center py-20">
    <span class="material-symbols-outlined text-5xl text-slate-500 mb-3 block">request_quote</span>
    <p class="text-slate-400 font-bold">No quotation requests yet.</p>
    <p class="text-slate-500 text-sm mt-1">Requests submitted from the Wholesale page will appear here.</p>
</div>
<?php else: ?>
<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">ID</th>
                    <th class="px-6 py-4">Company</th>
                    <th class="px-6 py-4">Email</th>
                    <th class="px-6 py-4">Mobile</th>
                    <th class="px-6 py-4">Items</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Date</th>
                    <th class="px-6 py-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php foreach ($quotes as $q): ?>
                <tr class="hover:bg-white/5 transition-colors">
                    <td class="px-6 py-4 font-mono text-white">#<?php echo $q['id']; ?></td>
                    <td class="px-6 py-4 font-bold text-white">
                        <?php echo htmlspecialchars($q['company_name']); ?>
                        <?php if (!empty($q['contact_name'])): ?>
                        <span class="block text-xs font-medium text-slate-500"><?php echo htmlspecialchars($q['contact_name']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($q['email']); ?></td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($q['phone']); ?></td>
                    <td class="px-6 py-4 font-bold text-primary"><?php echo (int)$q['product_count']; ?> <span class="text-slate-500 font-medium">(<?php echo (int)$q['total_qty']; ?> pcs)</span></td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php
                            if ($q['status'] == 'quoted') echo 'bg-green-100 text-green-800';
                            elseif ($q['status'] == 'closed') echo 'bg-red-100 text-red-800';
                            else echo 'bg-blue-100 text-blue-800';
                        ?>">
                            <?php echo ucfirst($q['status']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4"><?php echo date('M j, Y', strtotime($q['created_at'])); ?></td>
                    <td class="px-6 py-4 text-right flex items-center justify-end gap-2">
                        <a href="quote_details?id=<?php echo $q['id']; ?>" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-slate-800 transition-all" title="View">
                            <span class="material-symbols-outlined text-sm">visibility</span>
                        </a>
                        <a href="quote_form?request_id=<?php echo $q['id']; ?>" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-green-400 hover:bg-green-500/10 transition-all" title="Create Quotation from this request">
                            <span class="material-symbols-outlined text-sm">post_add</span>
                        </a>
                        <form method="POST" onsubmit="return confirm('Delete quotation request #<?php echo $q['id']; ?>? This cannot be undone.');">
                            <input type="hidden" name="delete_quote_id" value="<?php echo $q['id']; ?>">
                            <button type="submit" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all" title="Delete">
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
<?php endif; ?>

<!-- Created Quotations -->
<div class="flex justify-between items-center mt-12 mb-6">
    <h3 class="text-2xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
        <span class="material-symbols-outlined text-3xl text-primary">description</span>
        Quotations
    </h3>
</div>

<?php if (empty($quotations)): ?>
<div class="bg-surface-dark rounded-xl border border-dashed border-border-dark text-center py-16">
    <span class="material-symbols-outlined text-5xl text-slate-500 mb-3 block">description</span>
    <p class="text-slate-400 font-bold">No quotations created yet.</p>
    <p class="text-slate-500 text-sm mt-1">Use <strong class="text-slate-400">Create Quotation</strong> above, or the <span class="material-symbols-outlined text-sm align-middle">post_add</span> icon on a request, to build a priced quotation.</p>
</div>
<?php else: ?>
<div class="bg-surface-dark rounded-xl border border-border-dark overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-400">
            <thead class="bg-background-dark/50 text-xs uppercase font-bold text-slate-500">
                <tr>
                    <th class="px-6 py-4">Number</th>
                    <th class="px-6 py-4">Company</th>
                    <th class="px-6 py-4">Items</th>
                    <th class="px-6 py-4">Total</th>
                    <th class="px-6 py-4">Valid Until</th>
                    <th class="px-6 py-4">Date</th>
                    <th class="px-6 py-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                <?php foreach ($quotations as $qt):
                    $grand_total = $qt['subtotal'] * (1 + $qt['tax_percent'] / 100);
                ?>
                <tr class="hover:bg-white/5 transition-colors">
                    <td class="px-6 py-4 font-mono text-white"><?php echo quotation_number($qt['id']); ?></td>
                    <td class="px-6 py-4 font-bold text-white">
                        <?php echo htmlspecialchars($qt['company_name']); ?>
                        <?php if (!empty($qt['contact_name'])): ?>
                        <span class="block text-xs font-medium text-slate-500"><?php echo htmlspecialchars($qt['contact_name']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4"><?php echo (int)$qt['line_count']; ?></td>
                    <td class="px-6 py-4 font-bold text-primary"><?php echo CURRENCY . number_format($grand_total, 2); ?></td>
                    <td class="px-6 py-4"><?php echo $qt['valid_until'] ? date('M j, Y', strtotime($qt['valid_until'])) : '—'; ?></td>
                    <td class="px-6 py-4"><?php echo date('M j, Y', strtotime($qt['created_at'])); ?></td>
                    <td class="px-6 py-4 text-right flex items-center justify-end gap-2">
                        <a href="quote_view?id=<?php echo $qt['id']; ?>" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-slate-800 transition-all" title="Preview / Download">
                            <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                        </a>
                        <a href="quote_form?id=<?php echo $qt['id']; ?>" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-primary hover:bg-slate-800 transition-all" title="Edit">
                            <span class="material-symbols-outlined text-sm">edit</span>
                        </a>
                        <form method="POST" onsubmit="return confirm('Delete quotation <?php echo quotation_number($qt['id']); ?>? This cannot be undone.');">
                            <input type="hidden" name="delete_quotation_id" value="<?php echo $qt['id']; ?>">
                            <button type="submit" class="inline-flex items-center justify-center p-2 rounded-lg bg-background-dark text-slate-400 hover:text-red-500 hover:bg-red-500/10 transition-all" title="Delete">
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
<?php endif; ?>

</main>
</body>
</html>
