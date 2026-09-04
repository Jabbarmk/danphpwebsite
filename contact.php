<?php
include 'includes/header.php';

// Read flash messages
$success = $_SESSION['contact_success'] ?? '';
$error   = $_SESSION['contact_error'] ?? '';
unset($_SESSION['contact_success'], $_SESSION['contact_error']);

// Contact page content - editable from Dashboard > Settings > Contact Page.
// $site_settings comes from config.php.
$contact_heading    = $site_settings['contact_heading'] ?? 'Get In Touch';
$contact_subheading = $site_settings['contact_subheading'] ?? "Have a question or need a quote? Our team is ready to assist you.";
$contact_address    = $site_settings['contact_address'] ?? '';
$contact_phone_1    = $site_settings['contact_phone_1'] ?? '';
$contact_phone_2    = $site_settings['contact_phone_2'] ?? '';
$contact_hours      = $site_settings['contact_hours'] ?? '';
$contact_email_2    = $site_settings['contact_email_2'] ?? '';
$contact_map_embed  = $site_settings['contact_map_embed'] ?? '';
?>

<main class="max-w-[1440px] mx-auto px-6 py-16 min-h-screen">

    <!-- Contact Banner -->
    <div class="relative overflow-hidden rounded-2xl mb-14 shadow-xl" style="min-height:180px;">
        <img src="<?php echo htmlspecialchars(!empty($site_settings['contact_cover']) ? $site_settings['contact_cover'] : 'https://images.unsplash.com/photo-1423666639041-f56000c27a9a?w=1400&q=80'); ?>" alt="Contact Banner" class="absolute inset-0 w-full h-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-r from-primary/90 to-primary/50"></div>
        <div class="relative z-10 flex flex-col justify-center items-center text-center px-10 py-12">
            <h1 class="text-4xl md:text-5xl font-black uppercase text-white tracking-tight mb-3">
                <?php
                    // Highlight the last word to match the site's usual two-tone heading style
                    $headingWords = explode(' ', trim($contact_heading));
                    $headingLast  = array_pop($headingWords);
                    echo htmlspecialchars(implode(' ', $headingWords));
                ?>
                <?php if ($headingLast !== ''): ?> <span class="text-secondary"><?php echo htmlspecialchars($headingLast); ?></span><?php endif; ?>
            </h1>
            <p class="text-white/80 text-lg max-w-2xl">
                <?php echo htmlspecialchars($contact_subheading); ?>
            </p>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="max-w-2xl mx-auto mb-8 flex items-start gap-4 bg-green-50 border border-green-200 text-green-800 rounded-2xl px-6 py-5">
        <span class="material-symbols-outlined text-green-600 text-3xl mt-0.5">check_circle</span>
        <div>
            <p class="font-bold text-base"><?php echo htmlspecialchars($success); ?></p>
            <p class="text-sm text-green-700 mt-1">We typically respond within 1 business day.</p>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="max-w-2xl mx-auto mb-8 flex items-start gap-4 bg-red-50 border border-red-200 text-red-800 rounded-2xl px-6 py-5">
        <span class="material-symbols-outlined text-red-600 text-3xl mt-0.5">error</span>
        <p class="font-bold text-base"><?php echo htmlspecialchars($error); ?></p>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
        <!-- Contact Form -->
        <div class="bg-white border border-border-light rounded-2xl p-8 lg:p-12 shadow-lg">
            <h3 class="text-2xl font-black uppercase text-text-main mb-8">Send us a Message</h3>
            <form action="contact_handler.php" method="POST" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-text-muted mb-2">First Name <span class="text-red-500">*</span></label>
                        <input type="text" name="first_name" required
                               class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                               placeholder="John">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-text-muted mb-2">Last Name</label>
                        <input type="text" name="last_name"
                               class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                               placeholder="Doe">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-text-muted mb-2">Email Address <span class="text-red-500">*</span></label>
                    <input type="email" name="email" required
                           class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                           placeholder="john@example.com">
                </div>
                <div>
                    <label class="block text-sm font-bold text-text-muted mb-2">Subject</label>
                    <select name="subject" class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
                        <option>Product Inquiry</option>
                        <option>Bulk Order Quote</option>
                        <option>Shipping &amp; Delivery</option>
                        <option>Partnership</option>
                        <option>Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-text-muted mb-2">Message <span class="text-red-500">*</span></label>
                    <textarea name="message" rows="5" required
                              class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                              placeholder="Tell us about your inquiry..."></textarea>
                </div>
                <button type="submit" class="w-full h-14 bg-primary text-white font-black uppercase tracking-wider rounded-full hover:shadow-lg hover:-translate-y-1 transition-all flex items-center justify-center gap-2">
                    Send Message <span class="material-symbols-outlined text-sm">send</span>
                </button>
            </form>
        </div>

        <!-- Info & Map -->
        <div class="flex flex-col gap-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white border border-border-light rounded-2xl p-6 hover:shadow-md transition-shadow group">
                    <span class="material-symbols-outlined text-4xl text-secondary mb-4 group-hover:scale-110 transition-transform">location_on</span>
                    <h4 class="text-lg font-bold text-text-main mb-2">Visit Us</h4>
                    <p class="text-text-muted text-sm font-medium">
                        <?php echo $contact_address !== '' ? nl2br(htmlspecialchars($contact_address)) : '<span class="italic text-text-muted/60">Address not set yet</span>'; ?>
                    </p>
                </div>
                <div class="bg-white border border-border-light rounded-2xl p-6 hover:shadow-md transition-shadow group">
                    <span class="material-symbols-outlined text-4xl text-secondary mb-4 group-hover:scale-110 transition-transform">call</span>
                    <h4 class="text-lg font-bold text-text-main mb-2">Call Us</h4>
                    <p class="text-text-muted text-sm font-medium">
                        <?php if ($contact_phone_1 !== ''): ?><?php echo htmlspecialchars($contact_phone_1); ?><br><?php endif; ?>
                        <?php if ($contact_phone_2 !== ''): ?><?php echo htmlspecialchars($contact_phone_2); ?><br><?php endif; ?>
                        <?php if ($contact_hours !== ''): ?><?php echo htmlspecialchars($contact_hours); ?><?php endif; ?>
                        <?php if ($contact_phone_1 === '' && $contact_phone_2 === '' && $contact_hours === ''): ?><span class="italic text-text-muted/60">Phone not set yet</span><?php endif; ?>
                    </p>
                </div>
                <div class="bg-white border border-border-light rounded-2xl p-6 hover:shadow-md transition-shadow group">
                    <span class="material-symbols-outlined text-4xl text-secondary mb-4 group-hover:scale-110 transition-transform">mail</span>
                    <h4 class="text-lg font-bold text-text-main mb-2">Email Us</h4>
                    <p class="text-text-muted text-sm font-medium">
                        <?php if (defined('EMAIL') && EMAIL !== ''): ?><?php echo htmlspecialchars(EMAIL); ?><br><?php endif; ?>
                        <?php if ($contact_email_2 !== ''): ?><?php echo htmlspecialchars($contact_email_2); ?><?php endif; ?>
                        <?php if ((!defined('EMAIL') || EMAIL === '') && $contact_email_2 === ''): ?><span class="italic text-text-muted/60">Email not set yet</span><?php endif; ?>
                    </p>
                </div>
                <div class="bg-white border border-border-light rounded-2xl p-6 hover:shadow-md transition-shadow group">
                    <span class="material-symbols-outlined text-4xl text-secondary mb-4 group-hover:scale-110 transition-transform">chat</span>
                    <h4 class="text-lg font-bold text-text-main mb-2">WhatsApp</h4>
                    <?php if (defined('WHATSAPP') && WHATSAPP !== ''): ?>
                    <p class="text-text-muted text-sm font-medium mb-2">
                        Chat with us directly<br>for quick quotes.
                    </p>
                    <a href="https://wa.me/<?php echo htmlspecialchars(WHATSAPP); ?>" target="_blank"
                       class="inline-flex items-center gap-1.5 text-sm font-bold text-secondary hover:underline">
                        <?php echo htmlspecialchars(WHATSAPP); ?>
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                    <?php else: ?>
                    <p class="text-text-muted text-sm font-medium"><span class="italic text-text-muted/60">WhatsApp not set yet</span></p>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Map Embed -->
            <div class="bg-white border border-border-light rounded-2xl overflow-hidden flex-1 min-h-[300px] shadow-sm">
                <?php if ($contact_map_embed !== ''): ?>
                <iframe src="<?php echo htmlspecialchars($contact_map_embed); ?>" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                <?php else: ?>
                <div class="w-full h-full min-h-[300px] flex flex-col items-center justify-center text-text-muted/60 gap-2">
                    <span class="material-symbols-outlined text-4xl">map</span>
                    <p class="text-sm font-medium italic">Map not set yet</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
