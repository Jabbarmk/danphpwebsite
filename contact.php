<?php
include 'includes/header.php';

// Read flash messages
$success = $_SESSION['contact_success'] ?? '';
$error   = $_SESSION['contact_error'] ?? '';
unset($_SESSION['contact_success'], $_SESSION['contact_error']);
?>

<main class="max-w-[1440px] mx-auto px-6 py-16 min-h-screen">

    <!-- Contact Banner -->
    <div class="relative overflow-hidden rounded-2xl mb-14 shadow-xl" style="min-height:180px;">
        <img src="https://images.unsplash.com/photo-1423666639041-f56000c27a9a?w=1400&q=80" alt="Contact Banner" class="absolute inset-0 w-full h-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-r from-primary/90 to-primary/50"></div>
        <div class="relative z-10 flex flex-col justify-center items-center text-center px-10 py-12">
            <h1 class="text-4xl md:text-5xl font-black uppercase text-white tracking-tight mb-3">Get In <span class="text-secondary">Touch</span></h1>
            <p class="text-white/80 text-lg max-w-2xl">
                Have a question or need a quote? Our team at Dan Trading is ready to assist you.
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
                        Dan Trading<br>Dar Al Nahda Trading,<br>UAE
                    </p>
                </div>
                <div class="bg-white border border-border-light rounded-2xl p-6 hover:shadow-md transition-shadow group">
                    <span class="material-symbols-outlined text-4xl text-secondary mb-4 group-hover:scale-110 transition-transform">call</span>
                    <h4 class="text-lg font-bold text-text-main mb-2">Call Us</h4>
                    <p class="text-text-muted text-sm font-medium">
                        +971 50 983 6868<br>
                        +971 55 968 8846<br>
                        Mon - Sat: 8am - 8pm
                    </p>
                </div>
                <div class="bg-white border border-border-light rounded-2xl p-6 hover:shadow-md transition-shadow group">
                    <span class="material-symbols-outlined text-4xl text-secondary mb-4 group-hover:scale-110 transition-transform">mail</span>
                    <h4 class="text-lg font-bold text-text-main mb-2">Email Us</h4>
                    <p class="text-text-muted text-sm font-medium">
                        info@dantrading.ae<br>
                        sales@dantrading.ae
                    </p>
                </div>
                <div class="bg-white border border-border-light rounded-2xl p-6 hover:shadow-md transition-shadow group">
                    <span class="material-symbols-outlined text-4xl text-secondary mb-4 group-hover:scale-110 transition-transform">chat</span>
                    <h4 class="text-lg font-bold text-text-main mb-2">WhatsApp</h4>
                    <p class="text-text-muted text-sm font-medium">
                        Chat with us directly<br>
                        for quick quotes.
                    </p>
                </div>
            </div>
            <!-- Map Embed -->
            <div class="bg-white border border-border-light rounded-2xl overflow-hidden flex-1 min-h-[300px] shadow-sm">
			
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3605.8535078545187!2d55.402375799999994!3d25.342696299999997!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e5f5bbb8e3f4a97%3A0xc3ca4532e880fbb3!2sBLUE%20CROWN%20PLASTIC%20TRADING%20LLC!5e0!3m2!1sen!2sae!4v1771776362507!5m2!1sen!2sae" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
