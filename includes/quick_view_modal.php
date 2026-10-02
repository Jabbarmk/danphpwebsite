<!-- Quick View Modal -->
<div id="quickViewModal" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity" onclick="closeQuickView()"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-4xl px-4">
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden relative flex flex-col md:flex-row max-h-[90vh] md:max-h-[600px] animate-in fade-in zoom-in duration-300">
            <button onclick="closeQuickView()" class="absolute top-4 right-4 z-10 p-2 bg-white/80 backdrop-blur text-text-muted rounded-full hover:bg-primary hover:text-white transition-colors shadow-sm">
                <span class="material-symbols-outlined">close</span>
            </button>
            
            <div class="w-full md:w-1/2 bg-background-light relative flex flex-col items-center justify-center p-8">
                <div class="relative w-full h-64 md:h-full flex items-center justify-center">
                     <img id="qv-main-image" src="" class="max-h-full max-w-full object-contain mix-blend-multiply filter drop-shadow-xl transition-all duration-500">
                </div>
                <!-- Thumbnails -->
                <div id="qv-thumbnails" class="absolute bottom-4 left-0 w-full flex justify-center items-center gap-2 px-4 overflow-x-auto">
                    <!-- Thumbnails injected via JS -->
                </div>
            </div>
            
            <div class="w-full md:w-1/2 p-8 md:p-12 flex flex-col overflow-y-auto bg-white">
                <div class="mb-auto">
                    <p id="qv-category" class="text-secondary text-xs font-bold uppercase tracking-widest mb-2"></p>
                    <h2 id="qv-title" class="text-3xl font-black uppercase tracking-tight text-text-main mb-4 leading-none"></h2>
                    
                    <div class="flex items-center gap-4 mb-6 border-b border-border-light pb-6">
                        <div class="flex text-primary" id="qv-rating"></div>
                        <span id="qv-reviews" class="text-text-muted text-sm font-medium"></span>
                    </div>

                    <div class="mb-6">
                         <div id="qv-price-container" class="flex items-baseline gap-3"></div>
                    </div>

                    <p id="qv-description" class="text-text-muted leading-relaxed mb-6 font-medium"></p>
                </div>
                
                <form action="cart.php" method="POST" class="mt-8 pt-6 border-t border-border-light">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" id="qv-product-id" name="product_id" value="">
                    
                    <div class="flex gap-4">
                        <div class="w-24">
                            <label class="text-xs font-bold text-text-muted uppercase block mb-2">Quantity</label>
                            <div class="relative">
                                <input type="number" name="quantity" value="1" min="1" class="w-full bg-background-light border border-border-light rounded-lg px-4 py-3 text-text-main font-bold text-center focus:ring-primary focus:border-primary outline-none">
                            </div>
                        </div>
                        <button type="submit" id="qv-add-btn" class="flex-1 bg-primary text-white font-black uppercase tracking-wider rounded-lg hover:shadow-lg hover:-translate-y-1 transition-all flex items-center justify-center gap-2 mt-auto h-[50px]">
                            Add to Cart
                            <span class="material-symbols-outlined">shopping_cart</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function openQuickView(id) {
        const modal = document.getElementById('quickViewModal');
        modal.classList.remove('hidden');
        
        // Use consistent formatting for currency
        const CURRENCY_SYMBOL = '<?php echo defined("CURRENCY") ? CURRENCY : "$"; ?>';

        fetch(`products.php?ajax_product_id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('qv-title').textContent = data.name;
                document.getElementById('qv-category').textContent = data.cat_name || 'Category';
                document.getElementById('qv-description').textContent = data.description;
                document.getElementById('qv-product-id').value = data.id;
                
                const priceContainer = document.getElementById('qv-price-container');
                if (data.sale_price) {
                     priceContainer.innerHTML = `
                        <span class="text-4xl font-black text-primary">${CURRENCY_SYMBOL}${parseFloat(data.sale_price).toFixed(2)}</span>
                        <span class="text-xl text-text-muted line-through font-bold">${CURRENCY_SYMBOL}${parseFloat(data.price).toFixed(2)}</span>
                     `;
                } else {
                    priceContainer.innerHTML = `<span class="text-4xl font-black text-primary">${CURRENCY_SYMBOL}${parseFloat(data.price).toFixed(2)}</span>`;
                }
                
                const ratingContainer = document.getElementById('qv-rating');
                ratingContainer.innerHTML = '';
                for(let i=0; i<5; i++) {
                    const span = document.createElement('span');
                    span.className = 'material-symbols-outlined text-lg';
                    span.textContent = i < data.rating ? 'star' : 'star_border';
                    if(i < data.rating) span.classList.add('fill-1');
                    ratingContainer.appendChild(span);
                }
                document.getElementById('qv-reviews').textContent = `(${data.reviews_count} Reviews)`;

                // Out-of-stock products can't be ordered from the quick view
                const addBtn = document.getElementById('qv-add-btn');
                const outOfStock = data.stock !== null && data.stock !== undefined && parseInt(data.stock) <= 0;
                addBtn.disabled = outOfStock;
                if (outOfStock) {
                    addBtn.innerHTML = 'Out of Stock <span class="material-symbols-outlined">production_quantity_limits</span>';
                    addBtn.classList.add('!bg-gray-400', 'cursor-not-allowed');
                } else {
                    addBtn.innerHTML = 'Add to Cart <span class="material-symbols-outlined">shopping_cart</span>';
                    addBtn.classList.remove('!bg-gray-400', 'cursor-not-allowed');
                }

                const mainImg = document.getElementById('qv-main-image');
                const thumbContainer = document.getElementById('qv-thumbnails');
                thumbContainer.innerHTML = '';
                
                // Set main image - ensure it handles placeholder images correctly
                mainImg.src = data.image;

                // If images exist (even if one), maybe show thumbnails? 
                // For simplicity, just main image logic for now as placeholder images are single mainly.
                // But let's keep the thumbnail logic if array exists.
                if (data.images && data.images.length > 1) {
                    data.images.forEach(img => {
                         const thumb = document.createElement('img');
                         thumb.src = img;
                         thumb.className = 'h-12 w-12 object-cover rounded-md border-2 border-transparent cursor-pointer hover:border-primary transition-all';
                         thumb.onclick = () => mainImg.src = img;
                         thumbContainer.appendChild(thumb);
                    });
                }
            })
            .catch(err => console.error('Error fetching product details', err));
    }

    function closeQuickView() {
        document.getElementById('quickViewModal').classList.add('hidden');
    }
    
    // Close on Escape
    document.addEventListener('keydown', function(event) {
        if (event.key === "Escape") {
            closeQuickView();
        }
    });
</script>
