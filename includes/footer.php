</main>
<!-- Footer -->
<footer class="bg-surface-light border-t border-border-light px-6 md:px-10 py-16">
    <div class="mx-auto <?php echo $container_max ?? 'max-w-[1440px]'; ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12">
            <div class="flex flex-col gap-6">
                <!-- Logo -->
                <a href="./" class="flex items-center gap-2 shrink-0">
                    <img src="<?php echo htmlspecialchars(!empty($site_settings['site_logo']) ? $site_settings['site_logo'] : 'logo.png'); ?>" alt="<?php echo htmlspecialchars(SITE_TITLE); ?> Logo" class="h-12 w-auto object-contain" />
                </a>
                <p class="text-text-muted text-sm leading-relaxed max-w-xs">
                    Your trusted partner for high-quality trading solutions. Quality products and reliable service across the UAE.
                </p>
                <div class="flex items-center gap-4">
                    <a class="h-10 w-10 flex items-center justify-center rounded-full bg-surface-dark text-text-main hover:bg-primary hover:text-white transition-colors border border-border-light" href="#">
                        <span class="material-symbols-outlined text-lg">public</span>
                    </a>
                    <a class="h-10 w-10 flex items-center justify-center rounded-full bg-surface-dark text-text-main hover:bg-primary hover:text-white transition-colors border border-border-light" href="#">
                        <span class="material-symbols-outlined text-lg">chat</span>
                    </a>
                    <a class="h-10 w-10 flex items-center justify-center rounded-full bg-surface-dark text-text-main hover:bg-primary hover:text-white transition-colors border border-border-light" href="#">
                        <span class="material-symbols-outlined text-lg">alternate_email</span>
                    </a>
                </div>
            </div>
            <div>
                <h4 class="font-black uppercase tracking-wider mb-6 text-primary text-sm">Quick Links</h4>
                <ul class="flex flex-col gap-4 text-sm font-semibold text-text-muted">
                    <li><a class="hover:text-primary transition-colors" href="products?sort=newest">New Arrivals</a></li>
                    <li><a class="hover:text-primary transition-colors" href="products">All Products</a></li>
                    <li><a class="hover:text-primary transition-colors" href="#">About Us</a></li>
                    <li><a class="hover:text-primary transition-colors" href="contact">Contact Us</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-black uppercase tracking-wider mb-6 text-primary text-sm">Customer Care</h4>
                <ul class="flex flex-col gap-4 text-sm font-semibold text-text-muted">
                    <li><a class="hover:text-primary transition-colors" href="wholesale/">Wholesale Inquiries</a></li>
                    <li><a class="hover:text-primary transition-colors" href="#">Shipping Policy</a></li>
                    <li><a class="hover:text-primary transition-colors" href="#">Privacy Policy</a></li>
                    <li><a class="hover:text-primary transition-colors" href="#">Terms of Service</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-black uppercase tracking-wider mb-6 text-primary text-sm">Newsletter</h4>
                <p class="text-text-muted text-sm mb-6">Subscribe to get updates on new products and offers.</p>
                <form class="flex gap-2">
                    <input class="flex-1 bg-white border border-border-light rounded-lg text-sm focus:ring-primary focus:border-primary text-text-main placeholder:text-text-muted" placeholder="Email address" type="email"/>
                    <button class="h-10 px-4 bg-primary text-white font-bold uppercase text-xs rounded-lg hover:bg-primary/90 transition-all">Join</button>
                </form>
            </div>
        </div>
        <div class="mt-16 pt-8 border-t border-border-light flex flex-col md:flex-row items-center justify-between gap-4">
            <p class="text-xs text-text-muted font-medium">© 2026 Dan Trading — Dar Al Nahda Trading. All Rights Reserved.</p>
            <div class="flex items-center gap-6 opacity-50 text-text-main">
                <span class="material-symbols-outlined text-2xl">credit_card</span>
                <span class="material-symbols-outlined text-2xl">account_balance_wallet</span>
                <span class="material-symbols-outlined text-2xl">local_mall</span>
            </div>
        </div>
    </div>
</footer>
</div>
<script>
// "Notify me when back in stock" - logged-in customers subscribe with one tap;
// guests are sent to the login page first.
function notifyStock(pid, btn) {
    fetch('stock_notify.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + pid
    }).then(function (r) {
        if (r.status === 401) {
            window.location.href = 'login?redirect=' + encodeURIComponent('product?id=' + pid);
            return null;
        }
        return r.json();
    }).then(function (data) {
        if (data && data.ok && btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="material-symbols-outlined text-base">mark_email_read</span>We\'ll notify you';
            btn.classList.add('opacity-70', 'cursor-default');
        }
    }).catch(function () {});
}
</script>
</body>
</html>
