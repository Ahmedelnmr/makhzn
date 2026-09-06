/**
 * Mokhtar Vet ERP — Wholesale POS Client Logic
 * Version 3.0 — Pure Clinical White & Medical Blue
 */

(function() {
    // Application State
    window.posState = {
        cart: [],
        discount: 0,
        discountType: 'fixed', // 'fixed' or 'percent'
        customer: null,
        paymentType: 'full', // 'full', 'partial', 'credit'
        paidAmount: 0,
        notes: '',
        activeCategory: ''
    };

    // DOM Elements
    var searchInput, productsGrid, cartBody, emptyCartView;

    window.initPOS = function() {
        searchInput = document.getElementById('posSearchInput');
        productsGrid = document.getElementById('posProductsGrid');
        cartBody = document.getElementById('posCartBody');
        emptyCartView = document.getElementById('posCartEmpty');

        // Initial catalog load
        searchCatalog('');

        // Apply saved zoom if any
        if (window.posZoom) window.posZoom.apply();

        // Initial cart render to update counters and empty states
        renderCart();

        // Focus search input
        if (searchInput) searchInput.focus();

        // Bind Shortcuts
        document.addEventListener('keydown', handleShortcuts);
    };

    // ========================================================
    // Catalog & Search
    // ========================================================
    window.searchCatalog = function(query) {
        var url = '?page=pos&action=search&q=' + encodeURIComponent(query || '');
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(data => {
                renderProductCards(data.data || []);
            })
            .catch(err => console.error(err));
    };

    window.filterCategory = function(catName, btnElem) {
        window.posState.activeCategory = catName;
        document.querySelectorAll('.pos-w-cat-pill').forEach(el => el.classList.remove('active'));
        if (btnElem) btnElem.classList.add('active');

        var q = searchInput ? searchInput.value : '';
        searchCatalog(q);
    };

    function renderProductCards(products) {
        if (!productsGrid) return;
        productsGrid.innerHTML = '';

        var activeCat = window.posState.activeCategory;
        var filtered = products.filter(p => !activeCat || p.category === activeCat);

        if (filtered.length === 0) {
            productsGrid.innerHTML = `
                <div style="grid-column: 1/-1; text-align:center; padding:40px; color:#94a3b8;">
                    <p style="font-size:15px; margin:0;">لم يتم العثور على أي صنف مطابق للبحث</p>
                </div>
            `;
            return;
        }

        filtered.forEach(p => {
            var isPack = (p.type === 'pack' && parseFloat(p.pack_unit_quantity) > 1);
            var packQty = isPack ? parseFloat(p.pack_unit_quantity) : 1;
            var packLabel = p.pack_type || 'كرتونة';
            var stock = parseFloat(p.stock_quantity) || 0;
            var minStock = parseFloat(p.min_stock) || 0;

            var stockText = '';
            if (isPack) {
                var pk = Math.floor(stock / packQty);
                var un = Math.round(stock % packQty);
                stockText = pk + ' ' + packLabel + (un > 0 ? ' + ' + un + ' ق' : '');
            } else {
                stockText = stock + ' قطعة';
            }

            var isLowStock = (minStock > 0 && stock <= minStock);

            var card = document.createElement('div');
            card.className = 'pos-w-product-card';
            card.innerHTML = `
                <div>
                    <div class="pos-w-product-name">${escapeHtml(p.name)}</div>
                    <div class="pos-w-product-meta">
                        <span class="pos-w-product-stock-pill ${isLowStock ? 'low' : ''}">
                            المتاح: ${stockText}
                        </span>
                        ${p.category ? `<span style="background:#f1f5f9; padding:2px 6px; border-radius:4px;">${escapeHtml(p.category)}</span>` : ''}
                    </div>
                </div>
                <div class="pos-w-product-actions">
                    ${isPack ? `
                        <button type="button" class="pos-w-btn-pack" onclick="addToCartById(${p.id}, 'pack')" title="إضافة ${packLabel}">
                            + ${packLabel} (${parseFloat(p.pack_sale_price || 0).toFixed(2)} ج.م)
                        </button>
                        <button type="button" class="pos-w-btn-unit" onclick="addToCartById(${p.id}, 'unit')" title="إضافة قطعة مفردة">
                            + قطعة (${parseFloat(p.sale_price_unit || 0).toFixed(2)} ج.م)
                        </button>
                    ` : `
                        <button type="button" class="pos-w-btn-pack" style="flex:1;" onclick="addToCartById(${p.id}, 'unit')">
                            + إضافة (${parseFloat(p.sale_price_unit || 0).toFixed(2)} ج.م)
                        </button>
                    `}
                </div>
            `;
            productsGrid.appendChild(card);
        });
    }

    // ========================================================
    // Cart Actions
    // ========================================================
    window.addToCartById = function(productId, mode) {
        fetch('?page=pos&action=findProductById&id=' + productId, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    addItemToCart(data.data, mode);
                } else {
                    showToast(data.message || 'تعذر إضافة الصنف', 'error');
                }
            });
    };

    function addItemToCart(product, mode) {
        var isPack = (mode === 'pack');
        var packQty = parseFloat(product.pack_unit_quantity) || 1;
        var packLabel = product.pack_type || 'كرتونة';
        var price = isPack ? parseFloat(product.pack_sale_price || 0) : parseFloat(product.sale_price_unit || 0);

        // Check if item already exists in cart with same mode
        var existingIndex = window.posState.cart.findIndex(item => item.product_id === product.id && item.sale_mode === mode);

        if (existingIndex > -1) {
            window.posState.cart[existingIndex].quantity += 1;
            recalcItem(window.posState.cart[existingIndex]);
        } else {
            var item = {
                product_id: product.id,
                product_name: product.name,
                barcode: product.barcode || '',
                type: product.type || 'unit',
                sale_mode: mode,
                pack_type: packLabel,
                pack_unit_quantity: packQty,
                pack_sale_price: parseFloat(product.pack_sale_price || 0),
                sale_price_unit: parseFloat(product.sale_price_unit || 0),
                price: price,
                quantity: 1,
                actual_quantity: isPack ? packQty : 1,
                subtotal: price
            };
            window.posState.cart.push(item);
        }

        renderCart();
        showToast(`تمت إضافة: ${product.name} (${isPack ? packLabel : 'قطعة'})`, 'success');
    }

    function recalcItem(item) {
        var isPack = (item.sale_mode === 'pack');
        item.actual_quantity = isPack ? (item.quantity * item.pack_unit_quantity) : item.quantity;
        item.subtotal = item.quantity * item.price;
    }

    window.setCartItemQty = function(index, delta) {
        var item = window.posState.cart[index];
        if (!item) return;

        var newQty = item.quantity + delta;
        if (newQty <= 0) {
            removeCartItem(index);
            return;
        }

        item.quantity = newQty;
        recalcItem(item);
        renderCart();
    };

    window.updateCartItemQtyDirect = function(index, val) {
        var item = window.posState.cart[index];
        if (!item) return;

        var q = parseFloat(val) || 1;
        if (q <= 0) q = 1;
        item.quantity = q;
        recalcItem(item);
        renderCart();
    };

    window.toggleCartItemMode = function(index) {
        var item = window.posState.cart[index];
        if (!item || item.type !== 'pack') return;

        if (item.sale_mode === 'pack') {
            item.sale_mode = 'unit';
            item.price = item.sale_price_unit;
        } else {
            item.sale_mode = 'pack';
            item.price = item.pack_sale_price;
        }

        recalcItem(item);
        renderCart();
    };

    window.removeCartItem = function(index) {
        window.posState.cart.splice(index, 1);
        renderCart();
    };

    window.clearCart = function() {
        if (window.posState.cart.length === 0) return;
        if (!confirm('هل تريد تفريغ سلة البيع بالكامل؟')) return;
        window.posState.cart = [];
        window.posState.discount = 0;
        renderCart();
    };

    // ========================================================
    // Render Cart & Totals
    // ========================================================
    function renderCart() {
        if (!cartBody || !emptyCartView) return;

        var items = window.posState.cart;
        cartBody.innerHTML = '';

        if (items.length === 0) {
            emptyCartView.style.display = 'flex';
            document.getElementById('posCartTableContainer').style.display = 'none';
        } else {
            emptyCartView.style.display = 'none';
            document.getElementById('posCartTableContainer').style.display = 'block';
        }

        var subtotal = 0;
        var totalPieces = 0;

        items.forEach((item, idx) => {
            subtotal += item.subtotal;
            totalPieces += (parseFloat(item.quantity) || 0);
            var isPack = (item.sale_mode === 'pack');
            var unitLabel = isPack ? (item.pack_type || 'كرتونة') : 'قطعة';

            var tr = document.createElement('tr');
            tr.className = 'pos-w-cart-row';
            tr.innerHTML = `
                <td style="color:#94a3b8; font-size:11px; font-weight:700; text-align:center;">${idx + 1}</td>
                <td>
                    <div style="font-weight:700; color:#0f172a; font-size:12px; line-height:1.2; word-break:break-word;">${escapeHtml(item.product_name)}</div>
                    <div style="font-size:10px; color:#64748b; margin-top:2px;">
                        ${item.type === 'pack' ? `
                            <span class="pos-w-unit-toggle">
                                <button type="button" class="pos-w-unit-btn ${isPack ? 'active' : ''}" onclick="toggleCartItemMode(${idx})">${item.pack_type || 'كرتونة'}</button>
                                <button type="button" class="pos-w-unit-btn ${!isPack ? 'active' : ''}" onclick="toggleCartItemMode(${idx})">قطعة</button>
                            </span>
                        ` : '<span class="badge badge-info" style="font-size:9px; padding:1px 5px;">قطعة</span>'}
                    </div>
                </td>
                <td style="font-weight:700; color:#334155; font-size:11.5px; text-align:center;">
                    ${item.price.toFixed(2)}
                </td>
                <td style="text-align:center;">
                    <div class="pos-w-qty-control">
                        <button type="button" class="pos-w-qty-btn" onclick="setCartItemQty(${idx}, -1)" title="تقليل">-</button>
                        <input type="number" class="pos-w-qty-input" value="${item.quantity}" min="1" step="1" onchange="updateCartItemQtyDirect(${idx}, this.value)" oninput="updateCartItemQtyDirect(${idx}, this.value)">
                        <button type="button" class="pos-w-qty-btn" onclick="setCartItemQty(${idx}, 1)" title="زيادة">+</button>
                    </div>
                </td>
                <td style="font-weight:800; color:#2563eb; font-size:12px; text-align:center;">
                    ${item.subtotal.toFixed(2)}
                </td>
                <td style="text-align:center;">
                    <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="removeCartItem(${idx})" title="حذف" style="padding:0; font-weight:800; font-size:16px; line-height:1; width:20px; height:20px;">×</button>
                </td>
            `;
            cartBody.appendChild(tr);
        });

        // Compute Grand Total
        var discount = window.posState.discount || 0;
        var grandTotal = Math.max(0, subtotal - discount);

        var elSubtotal = document.getElementById('posSubtotalDisplay');
        if (elSubtotal) elSubtotal.textContent = subtotal.toFixed(2) + ' ج.م';

        var elDiscount = document.getElementById('posDiscountDisplay');
        if (elDiscount) elDiscount.textContent = discount > 0 ? ('- ' + discount.toFixed(2) + ' ج.م') : '0.00 ج.م';

        var elGrandTotal = document.getElementById('posGrandTotalDisplay');
        if (elGrandTotal) elGrandTotal.textContent = grandTotal.toFixed(2) + ' ج.م';

        // Cart items count & piece count
        var elItemCount = document.getElementById('posItemCountBadge');
        if (elItemCount) elItemCount.textContent = items.length;

        var elPiecesCount = document.getElementById('posTotalPiecesBadge');
        if (elPiecesCount) elPiecesCount.textContent = totalPieces;

        // Topbar Cart Indicator
        var elTopbarCount = document.getElementById('posTopbarCartCount');
        if (elTopbarCount) elTopbarCount.textContent = items.length;

        var elTopbarTotal = document.getElementById('posTopbarCartTotal');
        if (elTopbarTotal) elTopbarTotal.textContent = grandTotal.toFixed(2) + ' ج.م';
    }

    window.focusCart = function() {
        var el = document.getElementById('posCartItemsWrapper');
        if (el) el.scrollIntoView({ behavior: 'smooth' });
    };

    // ========================================================
    // Customer Picker
    // ========================================================
    window.openCustomerModal = function() {
        document.getElementById('posCustomerSearch').value = '';
        searchCustomersModal('');
        openModal('posCustomerModal');
    };

    window.searchCustomersModal = function(q) {
        fetch('?page=customers&action=search&q=' + encodeURIComponent(q || ''), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(data => {
                var list = document.getElementById('posCustomerList');
                if (!list) return;
                list.innerHTML = '';
                var customers = data.data || [];

                if (customers.length === 0) {
                    list.innerHTML = '<div style="padding:16px; text-align:center; color:#94a3b8;">لا يوجد عملاء مطابقين</div>';
                    return;
                }

                customers.forEach(c => {
                    var div = document.createElement('div');
                    div.style = 'padding:10px 14px; border-bottom:1px solid #f1f5f9; cursor:pointer; display:flex; justify-content:space-between; align-items:center;';
                    div.onmouseover = function() { this.style.background = '#eff6ff'; };
                    div.onmouseout = function() { this.style.background = ''; };
                    div.onclick = function() { selectCustomer(c); };

                    div.innerHTML = `
                        <div>
                            <div style="font-weight:700; color:#0f172a;">${escapeHtml(c.name)}</div>
                            <div style="font-size:11px; color:#64748b;">هاتف: ${c.phone || '—'}</div>
                        </div>
                        <div>
                            ${parseFloat(c.balance || 0) > 0 ? `
                                <span class="badge badge-danger" style="font-size:11px;">مديونية: ${parseFloat(c.balance).toFixed(2)} ج.م</span>
                            ` : '<span class="badge badge-success" style="font-size:11px;">خالص</span>'}
                        </div>
                    `;
                    list.appendChild(div);
                });
            });
    };

    function selectCustomer(cust) {
        window.posState.customer = cust;
        var badge = document.getElementById('posActiveCustomerBadge');
        if (badge) {
            badge.style.display = 'flex';
            badge.innerHTML = `
                <span>عميل: <strong>${escapeHtml(cust.name)}</strong></span>
                ${parseFloat(cust.balance || 0) > 0 ? `<small style="color:#dc2626; margin-right:6px;">(مديونية: ${parseFloat(cust.balance).toFixed(2)})</small>` : ''}
                <button type="button" onclick="clearCustomer(event)" style="border:none; background:none; color:#dc2626; font-size:14px; cursor:pointer; margin-right:6px;">×</button>
            `;
        }
        closeModal('posCustomerModal');
        showToast('تم اختيار العميل: ' + cust.name);
    }

    window.clearCustomer = function(e) {
        if (e) e.stopPropagation();
        window.posState.customer = null;
        var badge = document.getElementById('posActiveCustomerBadge');
        if (badge) badge.style.display = 'none';
        showToast('تم إلغاء تحديد العميل');
    };

    // ========================================================
    // Discount Modal
    // ========================================================
    window.openDiscountModal = function() {
        document.getElementById('posDiscountInput').value = window.posState.discount || '';
        openModal('posDiscountModal');
    };

    window.applyDiscount = function() {
        var val = parseFloat(document.getElementById('posDiscountInput').value) || 0;
        if (val < 0) {
            showToast('لا يمكن إدخال خصم سالب', 'error');
            return;
        }
        window.posState.discount = val;
        renderCart();
        closeModal('posDiscountModal');
        showToast('تم تطبيق الخصم: ' + val + ' ج.م');
    };

    // ========================================================
    // Checkout Modal & Flow
    // ========================================================
    window.openCheckoutModal = function() {
        if (window.posState.cart.length === 0) {
            showToast('السلة فارغة، أضف أصنافاً أولاً', 'error');
            return;
        }

        var subtotal = 0;
        window.posState.cart.forEach(i => subtotal += i.subtotal);
        var grandTotal = Math.max(0, subtotal - (window.posState.discount || 0));

        document.getElementById('checkoutTotalDisplay').textContent = grandTotal.toFixed(2) + ' ج.م';
        setPaymentType('full');

        // Customer display in checkout
        var custBox = document.getElementById('checkoutCustomerInfo');
        if (window.posState.customer) {
            custBox.innerHTML = `
                <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 14px;">
                    <div style="font-weight:700; color:#1e40af;">العميل: ${escapeHtml(window.posState.customer.name)}</div>
                    <div style="font-size:12px; color:#64748b;">الهاتف: ${window.posState.customer.phone || '—'}</div>
                </div>
            `;
        } else {
            custBox.innerHTML = `
                <div style="color:#64748b; font-size:13px;">بيع مباشر ونقدي (بدون حساب عميل)</div>
            `;
        }

        openModal('posCheckoutModal');
    };

    window.setPaymentType = function(type) {
        window.posState.paymentType = type;
        document.querySelectorAll('.pay-type-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.type === type);
        });

        var partialRow = document.getElementById('checkoutPartialRow');
        if (type === 'partial') {
            partialRow.style.display = 'block';
            document.getElementById('checkoutPartialInput').focus();
        } else {
            partialRow.style.display = 'none';
        }
    };

    window.confirmCheckout = function() {
        var subtotal = 0;
        window.posState.cart.forEach(i => subtotal += i.subtotal);
        var grandTotal = Math.max(0, subtotal - (window.posState.discount || 0));

        var payType = window.posState.paymentType;
        var paidAmount = grandTotal;

        if (payType === 'credit') {
            if (!window.posState.customer) {
                showToast('يجب تحديد عميل لتسجيل فاتورة آجلة (شِكّ)', 'error');
                return;
            }
            paidAmount = 0;
        } else if (payType === 'partial') {
            if (!window.posState.customer) {
                showToast('يجب تحديد عميل لتسجيل دفع جزئي ومتبقي آجل', 'error');
                return;
            }
            var pVal = parseFloat(document.getElementById('checkoutPartialInput').value) || 0;
            if (pVal <= 0 || pVal >= grandTotal) {
                showToast('أدخل مبلغ دفع جزئي صحيح أقل من إجمالي الفاتورة', 'error');
                return;
            }
            paidAmount = pVal;
        }

        var btn = document.getElementById('confirmCheckoutBtn');
        btn.disabled = true;
        btn.textContent = 'جاري الحفظ...';

        var payload = {
            items: window.posState.cart,
            discount: window.posState.discount || 0,
            payment_method: payType === 'credit' ? 'credit' : 'cash',
            customer_id: window.posState.customer ? window.posState.customer.id : null,
            paid_amount: paidAmount,
            notes: document.getElementById('checkoutNotesInput') ? document.getElementById('checkoutNotesInput').value : ''
        };

        fetch('?page=pos&action=checkout', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            btn.disabled = false;
            btn.textContent = 'تأكيد البيع وحفظ الفاتورة';

            if (res.success) {
                closeModal('posCheckoutModal');
                var saleId = res.data ? res.data.sale_id : res.sale_id;
                showSuccessModal(saleId);
                // Clear state
                window.posState.cart = [];
                window.posState.discount = 0;
                renderCart();
            } else {
                showToast(res.message || 'فشل إتمام البيع', 'error');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.textContent = 'تأكيد البيع وحفظ الفاتورة';
            console.error(err);
            showToast('خطأ في الاتصال بالخادم', 'error');
        });
    };

    function showSuccessModal(saleId) {
        document.getElementById('successSaleNumber').textContent = '#' + saleId;
        document.getElementById('printReceiptBtn').onclick = function() {
            window.open('?page=sales&action=view&id=' + saleId, '_blank');
        };
        openModal('posSuccessModal');
    }

    // ========================================================
    // Shortcuts & Barcode Listener
    // ========================================================
    function handleShortcuts(e) {
        if (e.key === 'F2') {
            e.preventDefault();
            if (searchInput) searchInput.focus();
        } else if (e.key === 'F4') {
            e.preventDefault();
            openCustomerModal();
        } else if (e.key === 'F8') {
            e.preventDefault();
            openDiscountModal();
        } else if (e.key === 'F9') {
            e.preventDefault();
            openCheckoutModal();
        } else if (e.key === 'F11') {
            e.preventDefault();
            window.toggleFullscreen();
        } else if (e.key === 'Escape') {
            document.querySelectorAll('.pos-w-modal-overlay').forEach(m => m.classList.remove('active'));
        }
    }

    // ========================================================
    // Screen Zoom & Fullscreen Controller
    // ========================================================
    window.posZoom = {
        current: parseFloat(localStorage.getItem('pos_zoom_level') || '1'),
        apply: function() {
            document.body.style.zoom = this.current;
            localStorage.setItem('pos_zoom_level', this.current);
            var label = document.getElementById('zoomDisplayLabel');
            if (label) label.textContent = Math.round(this.current * 100) + '%';
        },
        zoomIn: function() {
            if (this.current < 1.3) {
                this.current = +(this.current + 0.05).toFixed(2);
                this.apply();
            }
        },
        zoomOut: function() {
            if (this.current > 0.75) {
                this.current = +(this.current - 0.05).toFixed(2);
                this.apply();
            }
        },
        reset: function() {
            this.current = 1;
            this.apply();
        }
    };

    window.toggleFullscreen = function() {
        if (!document.fullscreenElement && !document.webkitFullscreenElement && !document.mozFullScreenElement && !document.msFullscreenElement) {
            var el = document.documentElement;
            if (el.requestFullscreen) {
                el.requestFullscreen().catch(err => console.log(err));
            } else if (el.webkitRequestFullscreen) {
                el.webkitRequestFullscreen();
            } else if (el.mozRequestFullScreen) {
                el.mozRequestFullScreen();
            } else if (el.msRequestFullscreen) {
                el.msRequestFullscreen();
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen().catch(err => console.log(err));
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.mozCancelFullScreen) {
                document.mozCancelFullScreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
        }
    };

    function updateFullscreenUI() {
        var isFull = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement);
        var iconSpan = document.getElementById('posFullscreenIcon');
        var textSpan = document.getElementById('posFullscreenText');
        var btn = document.getElementById('posFullscreenBtn');
        if (iconSpan && textSpan) {
            if (isFull) {
                iconSpan.innerHTML = `<svg class="erp-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3"/></svg>`;
                textSpan.textContent = 'تصغير الشاشة';
                if (btn) btn.title = 'تصغير الشاشة (Esc)';
            } else {
                iconSpan.innerHTML = `<svg class="erp-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>`;
                textSpan.textContent = 'ملء الشاشة';
                if (btn) btn.title = 'تكبير / ملء الشاشة (F11)';
            }
        }
    }

    document.addEventListener('fullscreenchange', updateFullscreenUI);
    document.addEventListener('webkitfullscreenchange', updateFullscreenUI);

    // Initialize on DOM ready or immediately if already loaded
    if (document.readyState === 'loading') {
        window.addEventListener('DOMContentLoaded', initPOS);
    } else {
        initPOS();
    }
})();
