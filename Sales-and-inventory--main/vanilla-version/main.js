// POS Logic for the Vanilla Version
document.addEventListener('DOMContentLoaded', () => {
    // Start Lucide
    if (window.lucide) lucide.createIcons();

    // The Global 'pos' object
    window.pos = {
        cart: [],
        
        // Simulation: Handle Barcode Input via Keyboard
        initBarcodeListener: function() {
            let barcodeBuffer = "";
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    if (barcodeBuffer.length > 3) {
                        console.log("Scanned Barcode:", barcodeBuffer);
                        this.handleBarcodeScan(barcodeBuffer);
                    }
                    barcodeBuffer = "";
                } else {
                    if (e.key.length === 1) barcodeBuffer += e.key;
                }
            });
        },

        handleBarcodeScan: function(code) {
            fetch('api.php?action=get_product_by_barcode&barcode=' + encodeURIComponent(code))
                .then(res => res.json())
                .then(product => {
                    if (!product || product.error) {
                        alert(product?.error || 'Product barcode not found');
                        return;
                    }
                    if (product.stock <= 0) {
                        alert('This product is out of stock');
                        return;
                    }
                    this.decreaseStock(product.id)
                        .then(updated => {
                            if (updated?.error) {
                                alert(updated.error);
                                return;
                            }
                            product.stock = updated.stock;
                            this.addToCart(product);
                            this.updateProductCardStock(product.id, updated.stock);
                        })
                        .catch(err => alert('Stock update failed: ' + err));
                })
                .catch(err => alert('Barcode lookup failed: ' + err));
        },

        decreaseStock: function(productId) {
            return fetch('api.php?action=decrease_stock', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, amount: 1 })
            })
            .then(res => res.json());
        },

        updateProductCardStock: function(productId, stock) {
            const stockLabel = document.getElementById('product-stock-' + productId);
            if (!stockLabel) return;
            stockLabel.innerText = `${stock} IN STOCK`;
            stockLabel.classList.toggle('text-rose-500', stock < 10);
            stockLabel.classList.toggle('text-emerald-500', stock >= 10);

            const card = document.querySelector(`[data-product-id="${productId}"]`);
            if (card) {
                card.classList.toggle('opacity-50', stock <= 0);
                card.classList.toggle('pointer-events-none', stock <= 0);
            }
        },

        addToCart: function(product) {
            const existing = this.cart.find(item => item.id === product.id);
            if (existing) {
                if (existing.quantity < product.stock) {
                    existing.quantity++;
                    this.renderCart();
                } else {
                    alert("Out of stock!");
                }
            } else {
                this.cart.push({ ...product, quantity: 1 });
                this.renderCart();
            }
        },

        updateQty: function(id, delta) {
            const item = this.cart.find(i => i.id === id);
            if (!item) return;

            if (delta > 0 && item.quantity < item.stock) {
                item.quantity++;
            } else if (delta < 0 && item.quantity > 1) {
                item.quantity--;
            } else if (delta < 0 && item.quantity === 1) {
                this.cart = this.cart.filter(i => i.id !== id);
            }
            this.renderCart();
        },

        removeFromCart: function(id) {
            this.cart = this.cart.filter(item => item.id !== id);
            this.renderCart();
        },

        clearCart: function() {
            this.cart = [];
            this.renderCart();
        },

        renderCart: function() {
            const container = document.getElementById('cart-container');
            if (!container) return; // If not on pos.php

            if (this.cart.length === 0) {
                container.innerHTML = `
                    <div class="flex flex-col items-center justify-center h-full opacity-20 text-center grayscale">
                        <i data-lucide="shopping-bag" class="w-16 h-16 mb-4"></i>
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] leading-relaxed max-w-[200px]">Scanning terminal active... Add products to punch sale</p>
                    </div>
                `;
                document.getElementById('sale-btn').disabled = true;
                document.getElementById('cart-total').innerText = '₱0.00';
                document.getElementById('cart-subtotal').innerText = '₱0.00';
                lucide.createIcons();
                return;
            }

            container.innerHTML = this.cart.map(item => `
                <div class="bg-slate-50 p-4 rounded-2xl group flex items-center justify-between border border-transparent hover:border-emerald-500/20 transition-all">
                    <div class="flex-1 min-w-0 pr-4">
                        <h4 class="text-[11px] font-black text-slate-800 uppercase truncate leading-none mb-1">${item.name}</h4>
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">₱${item.price.toFixed(2)} x ${item.quantity}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="flex border border-slate-200 rounded-lg bg-white overflow-hidden shadow-sm">
                            <button onclick="pos.updateQty(${item.id}, -1)" class="w-6 h-6 flex items-center justify-center hover:bg-rose-50 text-slate-400 hover:text-rose-500 transition-all text-[10px] font-black">-</button>
                            <div class="w-7 h-6 flex items-center justify-center text-[10px] font-black text-slate-800 bg-slate-50/50">${item.quantity}</div>
                            <button onclick="pos.updateQty(${item.id}, 1)" class="w-6 h-6 flex items-center justify-center hover:bg-emerald-50 text-slate-400 hover:text-emerald-500 transition-all text-[10px] font-black">+</button>
                        </div>
                        <button onclick="pos.removeFromCart(${item.id})" class="text-slate-200 hover:text-rose-500 transition-all ml-2">
                            <i data-lucide="circle-x" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            `).join('');

            const total = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            document.getElementById('cart-subtotal').innerText = `₱${total.toFixed(2)}`;
            document.getElementById('cart-total').innerText = `₱${total.toFixed(2)}`;
            document.getElementById('sale-btn').disabled = false;
            
            lucide.createIcons();
        },

        processSale: function() {
            const total = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            // In a real PHP app, you would send this to api.php via fetch()
            // Example: 
            /*
            fetch('api.php?action=save_sale', {
                method: 'POST',
                body: JSON.stringify(this.cart)
            });
            */
            
            document.getElementById('final-total').innerText = `₱${total.toFixed(2)}`;
            document.getElementById('receipt-modal').classList.remove('hidden');
            document.getElementById('receipt-modal').classList.add('flex');
            
            this.clearCart();
        },

        printThermalReceipt: function() {
            console.log("Sending RAW ESC/POS data to Thermal Printer...");
            alert("Sent to Thermal Printer: JJ JUDEJUSH POS v1.0\n----------------------\nSale Punched Successfully!");
        }
    };

    window.inventory = {
        openModal: function(id) {
            document.getElementById('product-modal-backdrop').classList.remove('hidden');
            document.getElementById('product-modal-backdrop').classList.add('flex');
            
            // Hide all modals internally first
            ['product-modal', 'damage-modal', 'delete-modal', 'variants-modal'].forEach(m => document.getElementById(m).classList.add('hidden'));
            
            if (id === 'add-product-modal') {
                document.getElementById('modal-title').innerText = 'ADD NEW PRODUCT';
                document.getElementById('product-id').value = '';
                document.getElementById('product-form').reset();
                const preview = document.getElementById('p-barcode-preview');
                if (preview) preview.innerHTML = '';
                document.getElementById('product-modal').classList.remove('hidden');
            } else if (id === 'variants-modal') {
                document.getElementById('variants-modal').classList.remove('hidden');
            }
        },

        editProduct: function(product) {
            this.openModal('add-product-modal');
            document.getElementById('modal-title').innerText = 'EDIT PRODUCT';
            document.getElementById('product-id').value = product.id;
            document.getElementById('p-name').value = product.name;
            document.getElementById('p-category').value = product.category;
            document.getElementById('p-price').value = product.price;
            document.getElementById('p-stock').value = product.stock;
            document.getElementById('p-barcode').value = product.barcode || product.sku;
            this.renderBarcodePreview('p-barcode', 'p-barcode-preview');
        },

        openDamageModal: function(id, name) {
            document.getElementById('product-modal-backdrop').classList.remove('hidden');
            document.getElementById('product-modal-backdrop').classList.add('flex');
            
            ['product-modal', 'damage-modal', 'delete-modal'].forEach(m => document.getElementById(m).classList.add('hidden'));
            
            document.getElementById('damage-modal').classList.remove('hidden');
            document.getElementById('damage-product-id').value = id;
            document.getElementById('damage-item-name').innerText = name;
        },

        confirmDelete: function(id) {
            document.getElementById('product-modal-backdrop').classList.remove('hidden');
            document.getElementById('product-modal-backdrop').classList.add('flex');
            
            ['product-modal', 'damage-modal', 'delete-modal'].forEach(m => document.getElementById(m).classList.add('hidden'));
            
            document.getElementById('delete-modal').classList.remove('hidden');
            document.getElementById('delete-product-id').value = id;
        },

        closeModal: function() {
            document.getElementById('product-modal-backdrop').classList.add('hidden');
            document.getElementById('product-modal-backdrop').classList.remove('flex');
        },

        openUserModal: function() {
            document.getElementById('user-modal-backdrop').classList.remove('hidden');
            document.getElementById('user-modal-backdrop').classList.add('flex');
            document.getElementById('user-modal-title').innerText = 'PROVISION NEW USER';
            document.getElementById('user-form').reset();
            document.getElementById('staff-id').value = '';
        },

        editUser: function(user) {
            this.openUserModal();
            document.getElementById('user-modal-title').innerText = 'MANAGE STAFF ACCESS';
            document.getElementById('staff-id').value = user.id || '';
            document.getElementById('staff-name').value = user.name;
            document.getElementById('staff-email').value = user.email;
            document.getElementById('staff-role').value = user.role;
            document.getElementById('staff-pass').placeholder = 'Enter new or keep current';
        },

        closeUserModal: function() {
            document.getElementById('user-modal-backdrop').classList.add('hidden');
            document.getElementById('user-modal-backdrop').classList.remove('flex');
        },

        generateBarcode: function() {
            const code = 'JJ' + Math.floor(100000000 + Math.random() * 900000000);
            document.getElementById('p-barcode').value = code;
            this.renderBarcodePreview('p-barcode', 'p-barcode-preview');
        },

        renderBarcodePreview: function(inputId, svgId) {
            const input = document.getElementById(inputId);
            const svg = document.getElementById(svgId);
            if (!input || !svg || typeof JsBarcode !== 'function') return;
            const value = input.value.trim();
            if (!value) {
                svg.innerHTML = '';
                return;
            }
            try {
                JsBarcode(svg, value, {
                    format: 'CODE128',
                    displayValue: false,
                    lineColor: '#0f172a',
                    background: '#ffffff',
                    height: 40,
                    width: 2,
                    margin: 0
                });
            } catch (error) {
                svg.innerHTML = '';
                console.warn('Barcode render failed', error);
            }
        },

        renderVariantBarcodes: function() {
            const items = document.querySelectorAll('.variant-barcode-preview');
            if (typeof JsBarcode !== 'function') return;
            items.forEach(el => {
                const value = el.dataset.barcode?.trim();
                if (!value) return;
                try {
                    JsBarcode(el, value, {
                        format: 'CODE128',
                        displayValue: false,
                        lineColor: '#0f172a',
                        background: '#ffffff',
                        height: 40,
                        width: 2,
                        margin: 0
                    });
                } catch (error) {
                    el.innerHTML = '';
                }
            });
        },

        // Product Variants Management
        viewVariants: function(productId, productName) {
            document.getElementById('variants-product-id').value = productId;
            document.getElementById('variants-product-name').textContent = productName;
            this.loadVariants(productId);
            this.openModal('variants-modal');
        },

        loadVariants: function(productId) {
            fetch('api.php?action=get_product_barcodes&product_id=' + productId)
                .then(res => res.json())
                .then(data => {
                    const list = document.getElementById('variants-list');
                    if (data.length === 0) {
                        list.innerHTML = '<p class="text-xs text-slate-400 italic">No variants created yet. Add one below.</p>';
                    } else {
                        list.innerHTML = data.map(v => `
                            <div class="flex flex-col gap-3 p-4 bg-slate-50 border border-slate-200 rounded-2xl">
                                <div class="flex items-center justify-between gap-4">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-black text-slate-900">${v.variant_name}</p>
                                        <p class="text-[10px] text-slate-400 font-bold mt-1">Barcode: <span class="font-black">${v.barcode}</span></p>
                                        <p class="text-[10px] text-slate-500 mt-1">${v.variant_details}</p>
                                    </div>
                                    <button type="button" onclick="inventory.deleteVariant(${v.id})" class="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 rounded-lg transition-colors">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-white p-3">
                                    <svg class="variant-barcode-preview w-full h-16" data-barcode="${v.barcode}"></svg>
                                </div>
                            </div>
                        `).join('');
                        // Re-initialize lucide icons for newly added elements
                        if (window.lucide) lucide.createIcons();
                    this.renderVariantBarcodes();
                    }
                })
                .catch(err => alert('Error loading variants: ' + err));
        },

        generateVariantBarcode: function() {
            const code = 'JJ' + Math.floor(100000000 + Math.random() * 900000000);
            document.getElementById('variant-barcode').value = code;
            this.renderBarcodePreview('variant-barcode', 'variant-barcode-preview');
        },

        addVariant: function() {
            const productId = document.getElementById('variants-product-id').value;
            const variantName = document.getElementById('variant-name').value.trim();
            const variantDetails = document.getElementById('variant-details').value.trim();
            const barcode = document.getElementById('variant-barcode').value.trim();
            
            if (!variantName || !barcode) {
                alert('Please enter variant name and barcode');
                return;
            }

            fetch('api.php?action=add_product_barcode', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    product_id: productId,
                    barcode: barcode,
                    variant_name: variantName,
                    variant_details: variantDetails
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('variant-name').value = '';
                    document.getElementById('variant-details').value = '';
                    document.getElementById('variant-barcode').value = '';
                    this.loadVariants(productId);
                    alert('Variant added successfully!');
                } else {
                    alert('Error: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => alert('Error adding variant: ' + err));
        },

        deleteVariant: function(barcodeId) {
            if (!confirm('Delete this variant?')) return;

            fetch('api.php?action=delete_product_barcode', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ barcode_id: barcodeId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const productId = document.getElementById('variants-product-id').value;
                    this.loadVariants(productId);
                    alert('Variant deleted successfully!');
                } else {
                    alert('Error: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => alert('Error deleting variant: ' + err));
        },

        initQRScanner: function() {
            const reader = document.getElementById('qr-reader');
            if (reader) {
                reader.addEventListener('click', () => {
                    reader.classList.add('bg-emerald-50');
                    alert("Scanning QR Identity... Identity Verified!");
                    window.location.href = 'index.php';
                });
            }
        }
    };

    pos.initBarcodeListener();
    inventory.initQRScanner();

    const productBarcodeInput = document.getElementById('p-barcode');
    if (productBarcodeInput) {
        productBarcodeInput.addEventListener('input', () => inventory.renderBarcodePreview('p-barcode', 'p-barcode-preview'));
    }
    const variantBarcodeInput = document.getElementById('variant-barcode');
    if (variantBarcodeInput) {
        variantBarcodeInput.addEventListener('input', () => inventory.renderBarcodePreview('variant-barcode', 'variant-barcode-preview'));
    }
});
