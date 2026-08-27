<?php
include 'includes/header.php';

// Fetch Current Settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // Gets [key => value]

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        $fields = ['currency_symbol', 'currency_code', 'whatsapp_number', 'contact_email', 'site_title',
                   'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_from_name',
                   'order_cc_email'];
        
        foreach ($fields as $key) {
            if (isset($_POST[$key])) {
                $value = trim($_POST[$key]);
                // Upsert logic
                $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $value, $value]);
            }
        }
        
        $pdo->commit();
        $success = "Settings updated successfully!";
        
        // Refresh local variable
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        $settings_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Update failed: " . $e->getMessage();
    }
}

// Helper to get value
function get_setting($key, $data) {
    return isset($data[$key]) ? htmlspecialchars($data[$key]) : '';
}
?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-4 mb-8">
        <h2 class="text-3xl font-black uppercase italic tracking-tight text-white flex items-center gap-3">
            <span class="material-symbols-outlined text-4xl text-primary">settings</span>
            Site <span class="text-primary">Settings</span>
        </h2>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-500/20 text-green-400 p-4 rounded-lg mb-6 border border-green-500/50 flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-500/20 text-red-400 p-4 rounded-lg mb-6 border border-red-500/50 flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="bg-surface-dark p-8 rounded-xl border border-border-dark space-y-8">
        
        <!-- General Settings -->
        <div>
            <h3 class="text-xl font-bold text-white mb-4 pb-2 border-b border-border-dark">General Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Site Title</label>
                    <input type="text" name="site_title" value="<?php echo get_setting('site_title', $settings_raw); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
            </div>
        </div>

        <!-- Currency Settings -->
        <div>
            <h3 class="text-xl font-bold text-white mb-4 pb-2 border-b border-border-dark">Currency Configuration</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Currency Symbol (e.g. $, AED)</label>
                    <input type="text" name="currency_symbol" value="<?php echo get_setting('currency_symbol', $settings_raw); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Currency Code (e.g. USD, AED)</label>
                    <input type="text" name="currency_code" value="<?php echo get_setting('currency_code', $settings_raw); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
            </div>
        </div>

        <!-- Contact Settings -->
        <div>
            <h3 class="text-xl font-bold text-white mb-4 pb-2 border-b border-border-dark">Contact Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">WhatsApp Number</label>
                    <input type="text" name="whatsapp_number" value="<?php echo get_setting('whatsapp_number', $settings_raw); ?>" placeholder="e.g. 1234567890 (No spaces or +)" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                    <p class="text-xs text-slate-500 mt-1">Used for WhatsApp links. Enter number with country code, no symbols.</p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Contact Email</label>
                    <input type="email" name="contact_email" value="<?php echo get_setting('contact_email', $settings_raw); ?>" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
            </div>
        </div>

        <!-- Email / SMTP Settings -->
        <div>
            <h3 class="text-xl font-bold text-white mb-4 pb-2 border-b border-border-dark">Email / SMTP Configuration</h3>
            <p class="text-xs text-slate-500 mb-4">Used for sending order confirmations and OTP emails. Use Gmail SMTP or any SMTP provider.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">SMTP Host</label>
                    <input type="text" name="smtp_host" value="<?php echo get_setting('smtp_host', $settings_raw); ?>" placeholder="e.g. smtp.gmail.com" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">SMTP Port</label>
                    <input type="number" name="smtp_port" value="<?php echo get_setting('smtp_port', $settings_raw) ?: '587'; ?>" placeholder="587" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">SMTP Username</label>
                    <input type="text" name="smtp_user" value="<?php echo get_setting('smtp_user', $settings_raw); ?>" placeholder="your@email.com" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">SMTP Password</label>
                    <input type="password" name="smtp_pass" value="<?php echo get_setting('smtp_pass', $settings_raw); ?>" placeholder="App password or SMTP password" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">From Email</label>
                    <input type="email" name="smtp_from" value="<?php echo get_setting('smtp_from', $settings_raw); ?>" placeholder="noreply@yoursite.com" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">From Name</label>
                    <input type="text" name="smtp_from_name" value="<?php echo get_setting('smtp_from_name', $settings_raw); ?>" placeholder="Blue Crown Plastic" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-400 mb-2">Order CC Email</label>
                    <input type="email" name="order_cc_email" value="<?php echo get_setting('order_cc_email', $settings_raw); ?>" placeholder="e.g. bluecrownplastic@gmail.com" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                    <p class="text-xs text-slate-500 mt-1">Every new order email will also be sent to this address. Leave blank to disable.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 border-t border-border-dark">
            <button type="submit" class="px-8 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20 flex items-center gap-2">
                <span class="material-symbols-outlined">save</span>
                Save Settings
            </button>
        </div>
    </form>
</div>

</main>
</body>
</html>
