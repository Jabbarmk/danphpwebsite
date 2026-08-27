<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login?redirect=profile"); exit;
}

$uid = (int)$_SESSION['user_id'];

$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$uid]);
$user = $user_stmt->fetch();
if (!$user) { session_destroy(); header("Location: login"); exit; }

$tab = $_GET['tab'] ?? 'orders';
$addr_error = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_address') {
        $label    = trim($_POST['label'] ?? 'Home');
        $fullname = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $addr_val = trim($_POST['address'] ?? '');
        $is_def   = isset($_POST['is_default']) ? 1 : 0;
        if ($fullname && $phone && $addr_val) {
            try {
                if ($is_def) {
                    $pdo->prepare("UPDATE user_addresses SET is_default=0 WHERE user_id=?")->execute([$uid]);
                }
                $pdo->prepare("INSERT INTO user_addresses (user_id,label,full_name,phone,address,is_default) VALUES (?,?,?,?,?,?)")
                    ->execute([$uid, $label, $fullname, $phone, $addr_val, $is_def]);
                header("Location: profile?tab=addresses&msg=added"); exit;
            } catch (PDOException $e) {
                $addr_error = $e->getMessage();
            }
        } else {
            $addr_error = "Please fill in all required fields.";
        }
        $tab = 'addresses';
    }

    if ($action === 'update_address') {
        $aid      = (int)($_POST['address_id'] ?? 0);
        $label    = trim($_POST['label'] ?? 'Home');
        $fullname = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $addr_val = trim($_POST['address'] ?? '');
        $is_def   = isset($_POST['is_default']) ? 1 : 0;
        if ($aid && $fullname && $phone && $addr_val) {
            try {
                if ($is_def) {
                    $pdo->prepare("UPDATE user_addresses SET is_default=0 WHERE user_id=?")->execute([$uid]);
                }
                $pdo->prepare("UPDATE user_addresses SET label=?,full_name=?,phone=?,address=?,is_default=? WHERE id=? AND user_id=?")
                    ->execute([$label, $fullname, $phone, $addr_val, $is_def, $aid, $uid]);
                header("Location: profile?tab=addresses&msg=updated"); exit;
            } catch (PDOException $e) {
                $addr_error = $e->getMessage();
            }
        } else {
            $addr_error = "Please fill in all required fields.";
        }
        $tab = 'addresses';
    }

    if ($action === 'set_default') {
        $aid = (int)$_POST['address_id'];
        try {
            $pdo->prepare("UPDATE user_addresses SET is_default=0 WHERE user_id=?")->execute([$uid]);
            $pdo->prepare("UPDATE user_addresses SET is_default=1 WHERE id=? AND user_id=?")->execute([$aid, $uid]);
        } catch (PDOException $e) {}
        header("Location: profile?tab=addresses&msg=default"); exit;
    }

    if ($action === 'delete_address') {
        $aid = (int)$_POST['address_id'];
        try {
            $pdo->prepare("DELETE FROM user_addresses WHERE id=? AND user_id=?")->execute([$aid, $uid]);
        } catch (PDOException $e) {}
        header("Location: profile?tab=addresses&msg=deleted"); exit;
    }
}

// Fetch orders
$orders = [];
try {
    $os = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
    $os->execute([$uid]);
    $orders = $os->fetchAll();
    if (empty($orders)) {
        $os2 = $pdo->prepare("SELECT * FROM orders WHERE customer_email=? ORDER BY created_at DESC");
        $os2->execute([$user['email']]);
        $orders = $os2->fetchAll();
    }
} catch (PDOException $e) {
    try {
        $os2 = $pdo->prepare("SELECT * FROM orders WHERE customer_email=? ORDER BY created_at DESC");
        $os2->execute([$user['email']]);
        $orders = $os2->fetchAll();
    } catch (PDOException $e2) {}
}

// Fetch addresses
$addresses = [];
try {
    $as = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id=? ORDER BY is_default DESC, created_at DESC");
    $as->execute([$uid]);
    $addresses = $as->fetchAll();
} catch (PDOException $e) {}

$page_title = 'My Profile';
include 'includes/header.php';
?>

<div class="max-w-[1100px] mx-auto px-6 py-10 min-h-screen">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-sm text-text-muted mb-8">
        <a href="./" class="hover:text-primary flex items-center gap-1 font-bold"><span class="material-symbols-outlined text-base">home</span>Home</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-text-main font-bold">My Profile</span>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar -->
        <aside class="w-full lg:w-64 shrink-0">
            <div class="bg-white rounded-2xl border border-border-light p-6 mb-4 text-center shadow-sm">
                <div class="h-16 w-16 rounded-full bg-primary/10 flex items-center justify-center mx-auto mb-3">
                    <span class="material-symbols-outlined text-3xl text-primary">person</span>
                </div>
                <p class="font-black text-text-main text-lg"><?php echo htmlspecialchars(($user['full_name'] ?? '') ?: $user['username']); ?></p>
                <p class="text-xs text-text-muted mt-1"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
            <nav class="bg-white rounded-2xl border border-border-light overflow-hidden shadow-sm">
                <a href="profile?tab=orders" class="flex items-center gap-3 px-5 py-4 text-sm font-bold border-b border-border-light hover:bg-primary/5 transition-colors <?php echo $tab==='orders' ? 'text-primary bg-primary/5' : 'text-text-muted'; ?>">
                    <span class="material-symbols-outlined text-xl">shopping_bag</span>My Orders
                    <?php if (!empty($orders)): ?>
                    <span class="ml-auto text-xs bg-primary/10 text-primary font-black px-2 py-0.5 rounded-full"><?php echo count($orders); ?></span>
                    <?php endif; ?>
                </a>
                <a href="profile?tab=addresses" class="flex items-center gap-3 px-5 py-4 text-sm font-bold hover:bg-primary/5 transition-colors <?php echo $tab==='addresses' ? 'text-primary bg-primary/5' : 'text-text-muted'; ?>">
                    <span class="material-symbols-outlined text-xl">location_on</span>Saved Addresses
                    <?php if (!empty($addresses)): ?>
                    <span class="ml-auto text-xs bg-primary/10 text-primary font-black px-2 py-0.5 rounded-full"><?php echo count($addresses); ?></span>
                    <?php endif; ?>
                </a>
                <a href="user_logout" class="flex items-center gap-3 px-5 py-4 text-sm font-bold text-red-500 hover:bg-red-50 transition-colors">
                    <span class="material-symbols-outlined text-xl">logout</span>Sign Out
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 min-w-0">

            <?php if (isset($_GET['msg'])): ?>
            <div class="bg-green-50 text-green-700 p-4 rounded-xl mb-6 border border-green-200 flex items-center gap-2 text-sm">
                <span class="material-symbols-outlined text-base">check_circle</span>
                <?php
                $msgs = ['added'=>'Address saved successfully.','updated'=>'Address updated successfully.','deleted'=>'Address deleted.','default'=>'Default address updated.'];
                echo $msgs[$_GET['msg']] ?? 'Done.';
                ?>
            </div>
            <?php endif; ?>

            <!-- ORDERS TAB -->
            <?php if ($tab === 'orders'): ?>
            <div class="bg-white rounded-2xl border border-border-light shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-border-light flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary">shopping_bag</span>
                    <h2 class="text-xl font-black text-text-main uppercase">Order History</h2>
                </div>
                <?php if (empty($orders)): ?>
                <div class="p-16 text-center">
                    <span class="material-symbols-outlined text-5xl text-text-muted mb-3 block">shopping_bag</span>
                    <p class="font-bold text-text-muted">You haven't placed any orders yet.</p>
                    <a href="products" class="inline-flex items-center gap-2 mt-5 px-6 py-3 rounded-full bg-primary text-white font-bold hover:shadow-lg transition-all text-sm">
                        Browse Products <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                </div>
                <?php else: ?>
                <div class="divide-y divide-border-light">
                    <?php foreach ($orders as $o): ?>
                    <div class="px-6 py-5 flex flex-col sm:flex-row sm:items-center gap-4 hover:bg-surface-light transition-colors">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3 mb-1">
                                <span class="font-black text-primary">Order #<?php echo $o['id']; ?></span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?php
                                    if ($o['status']==='completed') echo 'bg-green-100 text-green-700';
                                    elseif ($o['status']==='cancelled') echo 'bg-red-100 text-red-700';
                                    else echo 'bg-blue-100 text-blue-700';
                                ?>"><?php echo ucfirst($o['status']); ?></span>
                            </div>
                            <p class="text-xs text-text-muted"><?php echo date('d M Y, h:i A', strtotime($o['created_at'])); ?></p>
                            <p class="text-xs text-text-muted mt-1 line-clamp-1"><?php echo htmlspecialchars($o['address']); ?></p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="font-black text-lg text-primary"><?php echo CURRENCY . number_format($o['total_amount'], 2); ?></p>
                            <p class="text-xs text-text-muted capitalize"><?php echo $o['payment_method']; ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- ADDRESSES TAB -->
            <?php elseif ($tab === 'addresses'): ?>
            <div class="space-y-6">

                <?php if (!empty($addr_error)): ?>
                <div class="bg-red-50 text-red-700 p-4 rounded-xl border border-red-200 flex items-center gap-2 text-sm">
                    <span class="material-symbols-outlined text-base">error</span>
                    <?php echo htmlspecialchars($addr_error); ?>
                </div>
                <?php endif; ?>

                <!-- Header row -->
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-black text-text-main uppercase tracking-tight">Saved Addresses</h2>
                    <button onclick="openAddressForm()" id="btn-add-address"
                        class="flex items-center gap-2 px-5 py-2.5 bg-primary text-white text-xs font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all">
                        <span class="material-symbols-outlined text-base">add_location_alt</span>Add New
                    </button>
                </div>

                <!-- Address Cards -->
                <?php if (empty($addresses)): ?>
                <div class="bg-white rounded-2xl border border-border-light p-12 text-center">
                    <span class="material-symbols-outlined text-5xl text-text-muted mb-3 block">location_off</span>
                    <p class="font-bold text-text-muted text-sm">No saved addresses yet.</p>
                    <p class="text-xs text-text-muted mt-1">Add an address to speed up checkout.</p>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" id="address-cards">
                    <?php foreach ($addresses as $addr): ?>
                    <div class="bg-white rounded-2xl border <?php echo $addr['is_default'] ? 'border-primary shadow-md shadow-primary/10' : 'border-border-light'; ?> p-5 flex flex-col gap-3">
                        <!-- Top row: label + default badge -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary text-lg">location_on</span>
                                <span class="font-black text-text-main text-sm uppercase tracking-wide"><?php echo htmlspecialchars($addr['label']); ?></span>
                            </div>
                            <?php if ($addr['is_default']): ?>
                            <span class="bg-primary/10 text-primary text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wide">Default</span>
                            <?php endif; ?>
                        </div>
                        <!-- Details -->
                        <div>
                            <p class="font-bold text-text-main text-sm"><?php echo htmlspecialchars($addr['full_name']); ?></p>
                            <p class="text-sm text-text-muted mt-0.5"><?php echo htmlspecialchars($addr['phone']); ?></p>
                            <p class="text-sm text-text-muted mt-1 leading-relaxed"><?php echo nl2br(htmlspecialchars($addr['address'])); ?></p>
                        </div>
                        <!-- Actions -->
                        <div class="flex items-center gap-3 pt-3 border-t border-border-light">
                            <?php if (!$addr['is_default']): ?>
                            <form method="POST" class="contents">
                                <input type="hidden" name="action" value="set_default">
                                <input type="hidden" name="address_id" value="<?php echo $addr['id']; ?>">
                                <button type="submit" class="flex items-center gap-1 text-xs font-bold text-primary hover:text-primary/80 transition-colors">
                                    <span class="material-symbols-outlined text-sm">check_circle</span>Set Default
                                </button>
                            </form>
                            <?php endif; ?>
                            <button type="button"
                                onclick="editAddress(<?php echo htmlspecialchars(json_encode([
                                    'id'        => $addr['id'],
                                    'label'     => $addr['label'],
                                    'full_name' => $addr['full_name'],
                                    'phone'     => $addr['phone'],
                                    'address'   => $addr['address'],
                                    'is_default'=> (bool)$addr['is_default'],
                                ])); ?>)"
                                class="flex items-center gap-1 text-xs font-bold text-text-muted hover:text-primary transition-colors <?php echo $addr['is_default'] ? '' : 'ml-auto'; ?>">
                                <span class="material-symbols-outlined text-sm">edit</span>Edit
                            </button>
                            <?php if (!$addr['is_default']): ?>
                            <?php else: ?>
                            <div class="flex-1"></div>
                            <?php endif; ?>
                            <form method="POST" class="contents" onsubmit="return confirm('Delete this address?')">
                                <input type="hidden" name="action" value="delete_address">
                                <input type="hidden" name="address_id" value="<?php echo $addr['id']; ?>">
                                <button type="submit" class="flex items-center gap-1 text-xs font-bold text-red-500 hover:text-red-700 transition-colors ml-auto">
                                    <span class="material-symbols-outlined text-sm">delete</span>Delete
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Add / Edit Form Panel -->
                <div id="address-form-panel" class="hidden bg-white rounded-2xl border border-primary/30 shadow-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-border-light bg-primary/5 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary" id="form-icon">add_location_alt</span>
                            <h3 class="font-black text-text-main uppercase text-sm" id="form-title">Add New Address</h3>
                        </div>
                        <button type="button" onclick="closeAddressForm()" class="text-text-muted hover:text-text-main transition-colors">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <form method="POST" class="p-6" id="address-form">
                        <input type="hidden" name="action" value="add_address" id="form-action">
                        <input type="hidden" name="address_id" id="form-address-id" value="">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-text-muted mb-1.5 uppercase tracking-wide">Label</label>
                                <select name="label" id="form-label" class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-2.5 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-all">
                                    <option value="Home">Home</option>
                                    <option value="Office">Office</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-text-muted mb-1.5 uppercase tracking-wide">Full Name</label>
                                <input type="text" name="full_name" id="form-full-name" required placeholder="Recipient name"
                                    value="<?php echo htmlspecialchars(($user['full_name'] ?? '') ?: $user['username']); ?>"
                                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-2.5 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-text-muted mb-1.5 uppercase tracking-wide">Phone</label>
                                <input type="tel" name="phone" id="form-phone" required placeholder="+971 50 000 0000"
                                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-2.5 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-all">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-text-muted mb-1.5 uppercase tracking-wide">Address</label>
                                <textarea name="address" id="form-address" required rows="3" placeholder="Building, Street, Area, City"
                                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-2.5 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-all resize-none"></textarea>
                            </div>
                            <div class="sm:col-span-2 flex items-center gap-3">
                                <input type="checkbox" id="form-is-default" name="is_default" value="1"
                                    <?php echo empty($addresses) ? 'checked' : ''; ?>
                                    class="w-4 h-4 text-primary border-border-light rounded focus:ring-primary cursor-pointer">
                                <label for="form-is-default" class="text-sm font-bold text-text-main cursor-pointer">Set as default address</label>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 mt-6 pt-4 border-t border-border-light">
                            <button type="submit" id="form-submit-btn"
                                class="flex items-center gap-2 px-8 py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all text-sm">
                                <span class="material-symbols-outlined text-base">save</span>
                                <span id="form-submit-label">Save Address</span>
                            </button>
                            <button type="button" onclick="closeAddressForm()"
                                class="px-6 py-3 text-text-muted font-bold text-sm hover:text-text-main transition-colors">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>

            </div><!-- end addresses tab -->
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
const defaultFullName = <?php echo json_encode(($user['full_name'] ?? '') ?: $user['username']); ?>;

function openAddressForm() {
    const panel = document.getElementById('address-form-panel');
    // Reset to "add" mode
    document.getElementById('form-action').value = 'add_address';
    document.getElementById('form-address-id').value = '';
    document.getElementById('form-title').textContent = 'Add New Address';
    document.getElementById('form-icon').textContent = 'add_location_alt';
    document.getElementById('form-submit-label').textContent = 'Save Address';
    document.getElementById('form-label').value = 'Home';
    document.getElementById('form-full-name').value = defaultFullName;
    document.getElementById('form-phone').value = '';
    document.getElementById('form-address').value = '';
    document.getElementById('form-is-default').checked = <?php echo empty($addresses) ? 'true' : 'false'; ?>;
    panel.classList.remove('hidden');
    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function editAddress(data) {
    const panel = document.getElementById('address-form-panel');
    document.getElementById('form-action').value = 'update_address';
    document.getElementById('form-address-id').value = data.id;
    document.getElementById('form-title').textContent = 'Edit Address';
    document.getElementById('form-icon').textContent = 'edit_location_alt';
    document.getElementById('form-submit-label').textContent = 'Update Address';
    document.getElementById('form-label').value = data.label;
    document.getElementById('form-full-name').value = data.full_name;
    document.getElementById('form-phone').value = data.phone;
    document.getElementById('form-address').value = data.address;
    document.getElementById('form-is-default').checked = data.is_default;
    panel.classList.remove('hidden');
    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function closeAddressForm() {
    document.getElementById('address-form-panel').classList.add('hidden');
}

<?php if (!empty($addr_error)): ?>
// Re-open form if there was a submission error
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('address-form-panel').classList.remove('hidden');
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
