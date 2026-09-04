<?php
include 'includes/header.php';

// Fetch Current Settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // Gets [key => value]

$success = '';
$error = '';
$pw_success = '';
$pw_error = '';

// Change my own password. Not gated behind require_permission('settings') below -
// every logged-in staff member can change their own password regardless of role,
// they just don't get the site-configuration form beneath it.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $me = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $me->execute([$_SESSION['user_id']]);
    $meRow = $me->fetch();

    if (!$meRow || !password_verify($current, $meRow['password'])) {
        $pw_error = "Current password is incorrect.";
    } elseif (strlen($new) < 8) {
        $pw_error = "New password must be at least 8 characters.";
    } elseif ($new !== $confirm) {
        $pw_error = "New password and confirmation don't match.";
    } else {
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
            ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        $pw_success = "Password updated.";
    }
}

// Site-wide configuration - Super Admin / Admin / whichever role is granted 'settings'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    require_permission('settings');
    try {
        $pdo->beginTransaction();

        $fields = ['currency_symbol', 'currency_code', 'whatsapp_number', 'contact_email', 'site_title',
                   'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_from_name',
                   'order_cc_email',
                   'contact_heading', 'contact_subheading', 'contact_address',
                   'contact_phone_1', 'contact_phone_2', 'contact_hours',
                   'contact_email_2', 'contact_map_embed', 'quotation_terms'];

        foreach ($fields as $key) {
            if (isset($_POST[$key])) {
                $value = trim($_POST[$key]);
                // Upsert logic
                $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $value, $value]);
            }
        }

        // Page images - cover banners and the home about photo. Stored as a
        // root-relative 'uploads/...' path, same convention as product images.
        $image_fields = ['site_logo', 'products_cover', 'offers_cover', 'contact_cover', 'wholesale_cover', 'about_image'];
        foreach ($image_fields as $key) {
            if (isset($_FILES[$key]) && $_FILES[$key]['error'] === 0) {
                $upload_dir = '../uploads/';
                if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                $file_name = time() . '_' . $key . '_' . basename($_FILES[$key]['name']);
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    if (move_uploaded_file($_FILES[$key]['tmp_name'], $upload_dir . $file_name)) {
                        $value = 'uploads/' . $file_name;
                        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                        $stmt->execute([$key, $value, $value]);
                    }
                } else {
                    throw new Exception("Invalid image type for " . $key . " - use JPG, PNG, GIF or WEBP.");
                }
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

    <!-- Change My Password - available to every logged-in staff member -->
    <div class="bg-surface-dark p-8 rounded-xl border border-border-dark space-y-6 mb-8">
        <h3 class="text-xl font-bold text-white pb-2 border-b border-border-dark flex items-center gap-2">
            <span class="material-symbols-outlined text-primary">lock</span>
            My Password
        </h3>

        <?php if ($pw_success): ?>
            <div class="bg-green-500/20 text-green-400 p-4 rounded-lg border border-green-500/50 flex items-center gap-2">
                <span class="material-symbols-outlined">check_circle</span>
                <?php echo htmlspecialchars($pw_success); ?>
            </div>
        <?php endif; ?>
        <?php if ($pw_error): ?>
            <div class="bg-red-500/20 text-red-400 p-4 rounded-lg border border-red-500/50 flex items-center gap-2">
                <span class="material-symbols-outlined">error</span>
                <?php echo htmlspecialchars($pw_error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
            <input type="hidden" name="change_password" value="1">
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Current Password</label>
                <input type="password" name="current_password" required autocomplete="current-password"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">New Password</label>
                <input type="password" name="new_password" required minlength="8" autocomplete="new-password"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Confirm New Password</label>
                <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"
                       class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
            </div>
            <div class="md:col-span-3 flex justify-end">
                <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-background-dark font-black uppercase hover:brightness-110 transition-all shadow-lg shadow-primary/20 flex items-center gap-2">
                    <span class="material-symbols-outlined">save</span>
                    Update Password
                </button>
            </div>
        </form>
    </div>

    <?php if (user_can('settings')): ?>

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

    <form method="POST" enctype="multipart/form-data" class="bg-surface-dark p-8 rounded-xl border border-border-dark space-y-8">
        <input type="hidden" name="save_settings" value="1">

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
                    <p class="text-xs text-slate-500 mt-1">Also used as the first email shown on the Contact page.</p>
                </div>
            </div>
        </div>

        <!-- Contact Page CMS -->
        <div>
            <h3 class="text-xl font-bold text-white mb-1 pb-2 border-b border-border-dark">Contact Page</h3>
            <p class="text-xs text-slate-500 mb-4">Controls the content shown on the public <a href="../contact" target="_blank" class="text-primary hover:underline">Contact page</a> - banner text, the info cards, and the map.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Banner Heading</label>
                    <input type="text" name="contact_heading" value="<?php echo get_setting('contact_heading', $settings_raw); ?>" placeholder="Get In Touch" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Business Hours</label>
                    <input type="text" name="contact_hours" value="<?php echo get_setting('contact_hours', $settings_raw); ?>" placeholder="Mon - Sat: 8am - 8pm" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-400 mb-2">Banner Subheading</label>
                    <textarea name="contact_subheading" rows="2" placeholder="Have a question or need a quote? Our team is ready to assist you." class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors"><?php echo get_setting('contact_subheading', $settings_raw); ?></textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-400 mb-2">Address</label>
                    <textarea name="contact_address" rows="3" placeholder="Street, area, city, country" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors"><?php echo get_setting('contact_address', $settings_raw); ?></textarea>
                    <p class="text-xs text-slate-500 mt-1">Line breaks are kept exactly as typed.</p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Phone Number 1</label>
                    <input type="text" name="contact_phone_1" value="<?php echo get_setting('contact_phone_1', $settings_raw); ?>" placeholder="+971 50 983 6868" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2">Phone Number 2 <span class="text-slate-600 font-normal">(optional)</span></label>
                    <input type="text" name="contact_phone_2" value="<?php echo get_setting('contact_phone_2', $settings_raw); ?>" placeholder="+971 55 968 8846" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-400 mb-2">Second Email <span class="text-slate-600 font-normal">(optional)</span></label>
                    <input type="email" name="contact_email_2" value="<?php echo get_setting('contact_email_2', $settings_raw); ?>" placeholder="e.g. sales@yourcompany.com" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-400 mb-2">Location Map</label>
                    <textarea name="contact_map_embed" rows="3" placeholder="Paste the Google Maps embed link here" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white font-mono text-xs focus:outline-none focus:border-primary transition-colors"><?php echo get_setting('contact_map_embed', $settings_raw); ?></textarea>
                    <p class="text-xs text-slate-500 mt-1">
                        In Google Maps: search your location &rarr; <strong class="text-slate-300">Share</strong> &rarr; <strong class="text-slate-300">Embed a map</strong> &rarr; copy the <code class="text-primary">src="..."</code> link from the HTML box and paste just that URL here.
                    </p>
                    <?php $mapPreview = get_setting('contact_map_embed', $settings_raw); ?>
                    <?php if ($mapPreview): ?>
                    <div class="mt-4 rounded-lg overflow-hidden border border-border-dark" style="height:220px;">
                        <iframe src="<?php echo $mapPreview; ?>" width="100%" height="100%" style="border:0;" loading="lazy"></iframe>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quotation Settings -->
        <div>
            <h3 class="text-xl font-bold text-white mb-1 pb-2 border-b border-border-dark">Quotations</h3>
            <p class="text-xs text-slate-500 mb-4">Default Terms &amp; Conditions template for new quotations created in <a href="quotes" class="text-primary hover:underline">Quotation Requests</a>. Each quotation can still edit its own copy before sending.</p>
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Terms &amp; Conditions Template</label>
                <textarea name="quotation_terms" rows="7" placeholder="1. Prices are quoted in AED and are exclusive of VAT unless stated otherwise.&#10;2. This quotation is valid until the date stated above.&#10;3. Payment terms: 100% upon delivery unless otherwise agreed in writing.&#10;..." class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-sm focus:outline-none focus:border-primary transition-colors"><?php echo get_setting('quotation_terms', $settings_raw); ?></textarea>
                <p class="text-xs text-slate-500 mt-1">Leave blank to use the built-in basic template. One condition per line - line breaks are kept.</p>
            </div>
        </div>

        <!-- Page Images -->
        <div>
            <h3 class="text-xl font-bold text-white mb-1 pb-2 border-b border-border-dark">Page Images</h3>
            <p class="text-xs text-slate-500 mb-4">Cover banners shown at the top of the public pages, and the photo in the home page "About" section. Recommended: wide images (around 1400&times;400px) for covers, 800&times;600px for the About photo.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php
                $page_images = [
                    'site_logo'       => 'Site Logo (header & footer)',
                    'products_cover'  => 'Products Page Cover',
                    'offers_cover'    => 'Offers Page Cover',
                    'contact_cover'   => 'Contact Page Cover',
                    'wholesale_cover' => 'Wholesale Page Cover',
                    'about_image'     => 'Home Page About Photo',
                ];
                foreach ($page_images as $img_key => $img_label):
                    $img_val = $settings_raw[$img_key] ?? '';
                    $img_src = $img_val !== '' ? (preg_match('#^https?://#', $img_val) ? $img_val : '../' . $img_val) : '';
                ?>
                <div>
                    <label class="block text-sm font-bold text-slate-400 mb-2"><?php echo $img_label; ?></label>
                    <?php if ($img_src !== ''): ?>
                    <div class="mb-3 rounded-lg overflow-hidden border border-border-dark bg-slate-800" style="height:120px;">
                        <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo $img_label; ?>" class="w-full h-full <?php echo $img_key === 'site_logo' ? 'object-contain p-2' : 'object-cover'; ?>">
                    </div>
                    <?php endif; ?>
                    <input type="file" name="<?php echo $img_key; ?>" accept="image/*"
                           class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary transition-colors file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-background-dark text-sm">
                    <p class="text-xs text-slate-500 mt-1"><?php echo $img_src !== '' ? 'Upload a new file to replace the current image.' : 'No image set - the page uses its default stock photo.'; ?></p>
                </div>
                <?php endforeach; ?>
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
    <?php endif; ?>
</div>

</main>
</body>
</html>
