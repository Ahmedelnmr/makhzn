<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نقطة بيع وتوزيع الجملة — Mokhtar Vet ERP</title>
    
    <!-- Design System Stylesheets -->
    <link rel="stylesheet" href="public/css/main.css?v=<?= time() ?>">
    <link rel="stylesheet" href="public/css/modern_erp.css?v=<?= time() ?>">
    <link rel="stylesheet" href="public/css/pos_wholesale.css?v=<?= time() ?>">
</head>
<body class="pos-wholesale-body">
<div class="toast-container" id="toastContainer"></div>

<!-- ========================================================
     Top Navigation Bar
     ======================================================== -->
<header class="pos-w-topbar">
    <div class="pos-w-brand">
        <a href="?page=dashboard" class="btn btn-ghost btn-sm" title="العودة للوحة التحكم" style="padding:6px 10px;">
            <?= Icon::get('dashboard', ['size' => 16, 'strokeWidth' => '2']) ?> الرئيسية
        </a>
        <div class="pos-w-logo-badge">
            <?= Icon::get('medical-shield', ['size' => 20, 'strokeWidth' => '2.2']) ?>
        </div>
        <div class="pos-w-brand-text">
            <h2>منظومة بيع وتوزيع الجملة البيطرية</h2>
            <span>Mokhtar Vet ERP — نقطة البيع السريع</span>
        </div>
    </div>

    <!-- Active Customer Indicator & Selector -->
    <div style="display:flex; align-items:center; gap:10px;">
        <div id="posActiveCustomerBadge" class="pos-w-customer-pill" style="display:none;"></div>
        <button type="button" class="btn btn-outline btn-sm" onclick="openCustomerModal()" style="border-radius:8px; font-weight:700;">
            <?= Icon::get('user', ['size' => 14, 'strokeWidth' => '2']) ?> اختيار عميل (F4)
        </button>
    </div>

    <!-- Action Tools -->
    <div class="pos-w-topbar-actions">
        <!-- Screen Zoom & Fullscreen Control (تكبير وتصغير الشاشة) -->
        <div style="display:inline-flex; align-items:center; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; padding:2px; gap:2px;" title="التحكم بحجم الشاشة">
            <button type="button" class="btn btn-ghost btn-sm" onclick="window.posZoom.zoomOut()" title="تصغير العرض (Zoom -)" style="padding:3px 7px; font-weight:800; font-size:13px; line-height:1; min-width:26px; color:#1e293b;">A-</button>
            <span id="zoomDisplayLabel" style="font-size:11px; font-weight:800; color:#334155; min-width:32px; text-align:center; cursor:pointer;" onclick="window.posZoom.reset()" title="إعادة الضبط 100%">100%</span>
            <button type="button" class="btn btn-ghost btn-sm" onclick="window.posZoom.zoomIn()" title="تكبير العرض (Zoom +)" style="padding:3px 7px; font-weight:800; font-size:13px; line-height:1; min-width:26px; color:#1e293b;">A+</button>
            <div style="width:1px; height:16px; background:#cbd5e1; margin:0 2px;"></div>
            <button type="button" id="posFullscreenBtn" class="btn btn-ghost btn-sm" onclick="window.toggleFullscreen()" title="تكبير / ملء الشاشة (F11)" style="padding:3px 8px; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:700; color:#1e40af;">
                <span id="posFullscreenIcon"><?= Icon::get('maximize', ['size' => 15, 'strokeWidth' => '2.2']) ?></span>
                <span id="posFullscreenText" style="display:inline;">ملء الشاشة</span>
            </button>
        </div>

        <!-- Live Cart Indicator in Topbar -->
        <div class="pos-w-customer-pill" id="posTopbarCartPill" style="background:#eff6ff; border-color:#bfdbfe; color:#1e40af; cursor:pointer;" onclick="focusCart()" title="ملخص السلة">
            <?= Icon::get('cart', ['size' => 15, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?>
            <span>السلة: <strong id="posTopbarCartCount" style="background:#2563eb; color:#ffffff; padding:1px 7px; border-radius:10px; font-size:12px; margin:0 3px;">0</strong></span>
            <span id="posTopbarCartTotal" style="font-weight:800; color:#2563eb;">0.00 ج.م</span>
        </div>

        <!-- Direct Complete Order button in topbar -->
        <button type="button" class="btn btn-primary btn-sm" onclick="openCheckoutModal()" style="border-radius:8px; font-weight:800; display:flex; align-items:center; gap:6px; padding:6px 14px; background:#2563eb; color:#fff;" title="إتمام الطلب والدفع (F9)">
            <?= Icon::get('check', ['size' => 15, 'strokeWidth' => '2.5']) ?> إتمام الطلب (F9)
        </button>

        <!-- Safe Cash Ticker -->
        <div class="pos-w-customer-pill" style="background:#f8fafc; border-color:#e2e8f0; color:#334155;" title="رصيد الخزينة المتاحة">
            <?= Icon::get('vault', ['size' => 15, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?>
            <span>الخزينة: <strong><?= number_format($topbarSafeBalance ?? 0, 2) ?> ج.م</strong></span>
        </div>

        <button type="button" class="btn btn-outline btn-sm" onclick="openDiscountModal()" title="إضافة خصم (F8)">
            <?= Icon::get('tag', ['size' => 14, 'strokeWidth' => '2']) ?> خصم (F8)
        </button>

        <button type="button" class="btn btn-ghost text-danger btn-sm" onclick="clearCart()" title="تفريغ السلة">
            <?= Icon::get('trash', ['size' => 14, 'strokeWidth' => '2']) ?> تفريغ
        </button>
    </div>
</header>

<!-- ========================================================
     Main Workspace Layout (2 Columns)
     ======================================================== -->
<div class="pos-w-workspace">
    <!-- Right Column: Product Search & Quick Wholesale Catalog -->
    <main class="pos-w-catalog-pane">
        <!-- Smart Search Box -->
        <div class="pos-w-search-box">
            <span class="pos-w-search-icon"><?= Icon::get('search', ['size' => 18, 'strokeWidth' => '2']) ?></span>
            <input type="text" id="posSearchInput" class="pos-w-search-input" 
                   placeholder="امسح الباركود بجهاز المسح أو ابحث باسم الدواء / كود PLU (F2)..." 
                   autocomplete="off" autofocus oninput="searchCatalog(this.value)">
        </div>

        <!-- Quick Category Tabs -->
        <div class="pos-w-category-tabs">
            <button type="button" class="pos-w-cat-pill active" onclick="filterCategory('', this)">الكل</button>
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $cat): ?>
                <button type="button" class="pos-w-cat-pill" onclick="filterCategory('<?= htmlspecialchars($cat) ?>', this)"><?= htmlspecialchars($cat) ?></button>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Product Cards Grid -->
        <div class="pos-w-products-grid" id="posProductsGrid">
            <!-- Rendered by pos_wholesale.js -->
        </div>
    </main>

    <!-- Left Column: Cart & Totals Checkout -->
    <aside class="pos-w-cart-pane">
        <!-- Cart Header with Clear Counters -->
        <div class="pos-w-cart-header">
            <div style="display:flex; align-items:center; gap:8px;">
                <div style="width:30px; height:30px; border-radius:8px; background:#eff6ff; border:1px solid #bfdbfe; display:flex; align-items:center; justify-content:center;">
                    <?= Icon::get('cart', ['size' => 16, 'strokeWidth' => '2.2', 'style' => 'color:#2563eb;']) ?>
                </div>
                <div>
                    <h3 style="margin:0; font-size:14px; font-weight:800; color:#0f172a; line-height:1.2;">فاتورة البيع الحالية</h3>
                    <div style="font-size:11px; color:#64748b; font-weight:700; margin-top:1px;">
                        الأصناف: <span class="badge badge-info" id="posItemCountBadge" style="background:#2563eb; color:#ffffff; font-weight:800; font-size:11px; padding:1px 6px; border-radius:8px;">0</span>
                        <span style="margin:0 2px; color:#cbd5e1;">|</span>
                        القطع: <span id="posTotalPiecesBadge" style="color:#0f172a; font-weight:800;">0</span>
                    </div>
                </div>
            </div>
            <span class="badge" style="background:#f8fafc; color:#64748b; font-weight:700; border:1px solid #e2e8f0; font-size:11px; padding:3px 6px;"><?= date('Y/m/d') ?></span>
        </div>

        <!-- Cart Items Scroll Area -->
        <div class="pos-w-cart-items-wrapper" id="posCartItemsWrapper">
            <!-- Empty State -->
            <div class="pos-w-cart-empty" id="posCartEmpty">
                <div style="color:#94a3b8;"><?= Icon::get('cart', ['size' => 42, 'strokeWidth' => '1.5']) ?></div>
                <p>السلة فارغة حالياً</p>
                <small style="color:#94a3b8;">امسح باركود الدواء أو اختر الصنف من القائمة</small>
            </div>

            <!-- Cart Table with Explicit Column Widths -->
            <div id="posCartTableContainer" style="display:none;">
                <table class="pos-w-cart-table">
                    <colgroup>
                        <col style="width: 22px;">
                        <col style="width: auto;">
                        <col style="width: 56px;">
                        <col style="width: 86px;">
                        <col style="width: 62px;">
                        <col style="width: 22px;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th style="text-align:right;">الصنف / التعبئة</th>
                            <th>السعر</th>
                            <th>الكمية</th>
                            <th>المجموع</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="posCartBody">
                        <!-- Rendered by pos_wholesale.js -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Checkout & Totals Summary Panel -->
        <div class="pos-w-checkout-panel" id="posCheckoutPanel">
            <div class="pos-w-totals-row">
                <span>إجمالي الأصناف:</span>
                <span id="posSubtotalDisplay" style="font-weight:700;">0.00 ج.م</span>
            </div>
            <div class="pos-w-totals-row" style="color:#dc2626;">
                <span>الخصم المطبق:</span>
                <span id="posDiscountDisplay" style="font-weight:700;">0.00 ج.م</span>
            </div>
            <div class="pos-w-totals-grand">
                <span>الصافي المطلوب:</span>
                <span class="pos-w-grand-value" id="posGrandTotalDisplay">0.00 ج.م</span>
            </div>

            <button type="button" class="pos-w-btn-checkout" id="posCheckoutBtn" onclick="openCheckoutModal()" title="إتمام الفاتورة وحفظ البيع (F9)">
                <?= Icon::get('check', ['size' => 20, 'strokeWidth' => '2.5']) ?>
                إتمام الطلب والدفع (F9)
            </button>
        </div>
    </aside>
</div>

<!-- ========================================================
     MODALS
     ======================================================== -->

<!-- Customer Selection Modal -->
<div class="pos-w-modal-overlay" id="posCustomerModal">
    <div class="pos-w-modal">
        <div class="pos-w-modal-header">
            <h3 style="margin:0; font-size:16px; font-weight:700;"><?= Icon::get('user', ['size' => 18, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:6px;']) ?> اختيار العميل للفاتورة</h3>
            <button type="button" class="modal-close" onclick="closeModal('posCustomerModal')">&times;</button>
        </div>
        <div class="pos-w-modal-body">
            <input type="text" id="posCustomerSearch" class="form-control" placeholder="ابحث باسم العميل أو هاتفه..." oninput="searchCustomersModal(this.value)">
            <div id="posCustomerList" style="margin-top:12px; max-height:260px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px;">
                <!-- Filled dynamically -->
            </div>
        </div>
        <div class="pos-w-modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('posCustomerModal')">إغلاق</button>
        </div>
    </div>
</div>

<!-- Discount Modal -->
<div class="pos-w-modal-overlay" id="posDiscountModal">
    <div class="pos-w-modal" style="max-width:380px;">
        <div class="pos-w-modal-header">
            <h3 style="margin:0; font-size:16px; font-weight:700;"><?= Icon::get('tag', ['size' => 18, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:6px;']) ?> تطبيق خصم على الفاتورة</h3>
            <button type="button" class="modal-close" onclick="closeModal('posDiscountModal')">&times;</button>
        </div>
        <div class="pos-w-modal-body">
            <div class="form-group">
                <label style="font-weight:600;">قيمة الخصم (بالجنيه المصري)</label>
                <input type="number" id="posDiscountInput" class="form-control" min="0" step="0.01" placeholder="0.00">
            </div>
        </div>
        <div class="pos-w-modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('posDiscountModal')">إلغاء</button>
            <button type="button" class="btn btn-primary" onclick="applyDiscount()">تطبيق الخصم</button>
        </div>
    </div>
</div>

<!-- Final Checkout Modal -->
<div class="pos-w-modal-overlay" id="posCheckoutModal">
    <div class="pos-w-modal" style="max-width:460px;">
        <div class="pos-w-modal-header">
            <h3 style="margin:0; font-size:16px; font-weight:700;"><?= Icon::get('check-circle', ['size' => 18, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:6px;']) ?> تأكيد إتمام عملية البيع</h3>
            <button type="button" class="modal-close" onclick="closeModal('posCheckoutModal')">&times;</button>
        </div>
        <div class="pos-w-modal-body">
            <!-- Grand Total Ticker -->
            <div style="text-align:center; padding:16px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; margin-bottom:16px;">
                <div style="font-size:12px; color:#64748b; font-weight:600;">إجمالي المبلغ المستحق</div>
                <div id="checkoutTotalDisplay" style="font-size:28px; font-weight:800; color:#1e40af; margin-top:2px;">0.00 ج.م</div>
            </div>

            <!-- Customer Info Strip -->
            <div id="checkoutCustomerInfo" style="margin-bottom:16px;"></div>

            <!-- Payment Type Selector -->
            <div class="form-group">
                <label style="font-weight:700; color:#334155; margin-bottom:8px; display:block;">طريقة وحالة السداد *</label>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
                    <button type="button" class="pay-type-btn active" data-type="full" onclick="setPaymentType('full')" style="padding:10px 6px; border:2px solid #e2e8f0; border-radius:8px; background:#fff; cursor:pointer; font-weight:700; font-size:12px;">
                        نقدي كامل
                    </button>
                    <button type="button" class="pay-type-btn" data-type="partial" onclick="setPaymentType('partial')" style="padding:10px 6px; border:2px solid #e2e8f0; border-radius:8px; background:#fff; cursor:pointer; font-weight:700; font-size:12px;">
                        دفع جزئي
                    </button>
                    <button type="button" class="pay-type-btn" data-type="credit" onclick="setPaymentType('credit')" style="padding:10px 6px; border:2px solid #e2e8f0; border-radius:8px; background:#fff; cursor:pointer; font-weight:700; font-size:12px; color:#dc2626;">
                        شِكّ (آجل)
                    </button>
                </div>
            </div>

            <div id="checkoutPartialRow" style="display:none; margin-top:12px;" class="form-group">
                <label style="font-weight:600;">المبلغ المدفوع نقداً الآن (ج.م)</label>
                <input type="number" class="form-control" id="checkoutPartialInput" min="0" step="0.01" placeholder="أدخل المدفوع">
            </div>

            <div class="form-group" style="margin-top:12px;">
                <label style="font-weight:600;">ملاحظات الفاتورة</label>
                <input type="text" class="form-control" id="checkoutNotesInput" placeholder="أي تفاصيل خاصة...">
            </div>
        </div>
        <div class="pos-w-modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('posCheckoutModal')">إلغاء</button>
            <button type="button" class="btn btn-primary" id="confirmCheckoutBtn" onclick="confirmCheckout()">تأكيد البيع وحفظ الفاتورة</button>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div class="pos-w-modal-overlay" id="posSuccessModal">
    <div class="pos-w-modal" style="max-width:400px; text-align:center;">
        <div class="pos-w-modal-body" style="padding:30px 20px;">
            <div style="width:64px; height:64px; background:#dcfce7; color:#16a34a; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; margin-bottom:14px;">
                <?= Icon::get('check-circle', ['size' => 36, 'strokeWidth' => '2.5']) ?>
            </div>
            <h3 style="margin:0 0 6px; color:#0f172a; font-size:18px;">تم إتمام عملية البيع بنجاح!</h3>
            <p style="color:#64748b; font-size:14px; margin-bottom:20px;">
                رقم الفاتورة: <strong id="successSaleNumber" style="color:#2563eb;">#0</strong>
            </p>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <button type="button" class="btn btn-primary" id="printReceiptBtn" style="padding:12px; font-weight:700;">
                    <?= Icon::get('printer', ['size' => 16, 'strokeWidth' => '2']) ?> طباعة الإيصال فوراً
                </button>
                <button type="button" class="btn btn-outline" onclick="closeModal('posSuccessModal'); document.getElementById('posSearchInput').focus();" style="padding:10px;">
                    فاتورة جديدة
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.pay-type-btn.active {
    border-color: #2563eb !important;
    background: #eff6ff !important;
    color: #2563eb !important;
}
</style>

<!-- Scripts -->
<script>
window.escapeHtml = function(text) {
    if (!text) return '';
    return text.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
};

window.openModal = function(id) {
    var m = document.getElementById(id);
    if (m) m.classList.add('active');
};

window.closeModal = function(id) {
    var m = document.getElementById(id);
    if (m) m.classList.remove('active');
};

window.showToast = function(msg, type = 'success') {
    var c = document.getElementById('toastContainer');
    if (!c) return;
    var t = document.createElement('div');
    t.style = 'background:' + (type === 'error' ? '#dc2626' : '#2563eb') + '; color:#fff; padding:10px 18px; border-radius:8px; margin-bottom:8px; font-size:13px; font-weight:600; box-shadow:0 4px 12px rgba(0,0,0,0.15); transition:all .3s ease;';
    t.textContent = msg;
    c.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 2500);
};
</script>
<script src="public/js/pos_wholesale.js?v=<?= time() ?>"></script>
</body>
</html>
