<style>
    .pos-layout { display: flex; gap: 20px; height: calc(100vh - 100px); }
    /* Hide Number Spinners */
    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { 
        -webkit-appearance: none; 
        margin: 0; 
    }
    input[type=number] { -moz-appearance: textfield; }
    .pos-scanner-section { flex: 0 0 320px; background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
    .pos-main-section { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 15px; }
    
    #reader { width: 100%; border-radius: 8px; overflow: hidden; background: #000; min-height: 240px; }
    .scanner-status { text-align: center; margin-top: 10px; font-weight: bold; padding: 5px; border-radius: 4px; }
    
    .items-table-container { background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); flex: 1; overflow-x: auto; overflow-y: auto; }
    table { width: 100%; min-width: 900px; border-collapse: collapse; }
    th { background: #f8f9fa; padding: 10px; text-align: right; position: sticky; top: 0; z-index: 10; border-bottom: 2px solid #eee; color: #333; font-size: 13px; }
    td { padding: 6px 8px; border-bottom: 1px solid #eee; vertical-align: middle; font-size: 13px; }
    
    .qty-input, .price-input { width: 70px; padding: 5px; text-align: center; border: 1px solid #ddd; border-radius: 4px; font-size: 13px; }
    .unit-select { padding: 5px; border: 1px solid #ddd; border-radius: 4px; max-width: 100%; font-size: 13px; }
    
    .summary-card { background: #2c3e50; color: white; padding: 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; }
    .total-amount { font-size: 24px; font-weight: bold; color: #f1c40f; }

    /* Search Results Styling - FORCE VISIBILITY */
    .search-results {
        position: absolute !important;
        top: 100% !important;
        left: 0 !important;
        right: 0 !important;
        background: #fff !important;
        border: 1px solid #ddd !important;
        border-radius: 0 0 8px 8px !important;
        box-shadow: 0 4px 6px rgba(0,0,0,0.2) !important;
        z-index: 9999 !important;
        max-height: 300px;
        overflow-y: auto;
        display: none;
    }
    .search-results.active { display: block !important; }
    .search-item {
        padding: 12px 10px !important;
        border-bottom: 1px solid #eee !important;
        cursor: pointer;
        background: #fff;
        color: #333;
        font-size: 14px;
        transition: background 0.2s;
    }
    .search-item:hover { background: #f0f4f8 !important; }
    .search-item strong { display: block; color: #000; }
    .search-item small { color: #666; font-size: 11px; }
</style>

<div class="page-header">
    <div>
        <h1><?= Icon::get('truck', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) ?> فاتورة شراء جديدة</h1>
    </div>
    <a href="?page=purchases" class="btn btn-outline">← العودة</a>
</div>

<div class="pos-layout">
    <!-- Left: Scanner & Input -->
    <div class="pos-scanner-section">
        <!-- Supplier -->
        <div class="form-group">
            <label>المورد *</label>
            <select id="supplierId" class="form-control" onchange="checkLastInvoice()">
                <option value="">اختر المورد</option>
                <?php foreach ($suppliers as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>رقم الفاتورة <small class="text-muted">(تلقائي)</small></label>
            <input type="text" id="invoiceNumber" class="form-control" placeholder="سيتم إنشاؤه تلقائياً" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
        </div>

        <div class="form-group">
            <label>التاريخ</label>
            <input type="date" id="invoiceDate" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        
        <hr>



        <hr>
        
    <!-- Manual Search -->
        <div class="form-group" style="position:relative;">
            <label>بحث يدوي (باركد/اسم)</label>
            <input type="text" id="manualSearch" class="form-control" placeholder="امسح الباركود أو اكتب للبحث..." autocomplete="off" oninput="handleSearchInput(this.value)" onkeydown="if(event.key==='Enter'){event.preventDefault();scanFromInput(this);}" onblur="hideSearchResults()">
            <div id="searchDebug" style="color:#666; font-size:12px; margin-top:5px; min-height:18px;"></div>
            <div id="searchResults" class="search-results"></div>
        </div>
    </div>

    <!-- Right: Items Table -->
    <div class="pos-main-section">
        <div class="items-table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 4%;">#</th>
                        <th style="width: 20%;">المنتج</th>
                        <th style="width: 16%;">الوحدة</th>
                        <th style="width: 10%;">الكمية</th>
                        <th style="width: 6%;">هدية</th>
                        <th style="width: 6%;">مرتجع</th>
                        <th style="width: 11%;">سعر الشراء</th>
                        <th style="width: 11%;">سعر البيع (تحديث)</th>
                        <th style="width: 12%;">المجموع</th>
                        <th style="width: 4%;"></th>
                    </tr>
                </thead>
                <tbody id="invoiceItems">
                    <!-- Items will go here -->
                </tbody>
            </table>
        </div>

        <!-- Summary -->
        <!-- Summary Card (Clean & Standard Horizontal Layout) -->
        <div class="summary-card" style="background:#fff; border:1px solid #ddd; box-shadow:0 -4px 6px rgba(0,0,0,0.05); color:#333; padding:15px; border-radius:8px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; align-items: start;">
                
                <!-- Totals Section (Right side in RTL) -->
                <div style="background:#f8f9fa; padding:12px; border-radius:6px; border: 1px solid #eee; display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap:wrap;">
                        <span style="color:#27ae60; font-weight:bold; font-size:14px;">إجمالي الشراء:</span>
                        <span style="font-size: 16px; font-weight:bold; color:#27ae60; direction:ltr;" id="purchaseSubtotal">0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap:wrap;">
                        <span style="color:#e74c3c; font-weight:bold; font-size:14px;">إجمالي المرتجع:</span>
                        <span style="font-size: 16px; font-weight:bold; color:#e74c3c; direction:ltr;" id="returnSubtotal">0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #ddd; padding-bottom: 5px; flex-wrap:wrap;">
                        <span style="color:#555; font-weight:bold; font-size:14px;">الصافي:</span>
                        <span style="font-size: 18px; font-weight:bold; direction:ltr;" id="subtotalAmount">0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 5px; flex-wrap:wrap;">
                        <span style="font-size: 16px; font-weight: bold;">النهائي:</span>
                        <span class="total-amount" id="totalAmount" style="color:#27ae60; font-size:24px; font-weight:bold; direction:ltr;">0.00</span>
                    </div>
                </div>
                
                <!-- Middle: Discount Section -->
                <div style="background:#f8f9fa; padding:12px; border-radius:6px; border: 1px solid #eee;">
                    <label style="display:block; font-size:13px; margin-bottom:8px; color:#555; font-weight:bold;">الخصم</label>
                    <div style="display: flex;">
                        <select id="discountType" class="form-control" style="width: 90px; height:38px; border-radius: 0 4px 4px 0; border-left:0; font-size:13px;" onchange="updateTotals()">
                            <option value="fixed">مبلغ</option>
                            <option value="percent">نسبة %</option>
                        </select>
                        <input type="number" id="invoiceDiscount" class="form-control" style="flex:1; height:38px; border-radius: 4px 0 0 4px; text-align:center; font-weight:bold;" value="0" min="0" step="0.01" onchange="updateTotals()">
                    </div>
                    <!-- Actual Value Display -->
                    <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 13px; flex-wrap:wrap;">
                        <span id="discountLabel" style="color:#666; font-weight:bold;">قيمة الخصم:</span>
                        <span id="actualDiscount" style="font-weight:bold; color:#e74c3c; direction:ltr;">0.00</span>
                    </div>
                </div>
                
                <!-- Left: Payment Status & Save Action -->
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <div style="background:#f8f9fa; padding:10px; border-radius:6px; border: 1px solid #eee;">
                        <label style="display:flex; align-items:center; font-size:13px; margin-bottom:8px; color:#555; font-weight:bold;"><?= Icon::get('wallet', ['size' => 14, 'strokeWidth' => '2', 'style' => 'margin-left:4px; color:#2563eb;']) ?> حالة السداد</label>
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:6px; margin-bottom:8px;">
                            <button type="button" class="purchase-pay-btn active" data-type="full" onclick="setPurchasePayType('full')" 
                                    style="padding:8px 2px;border:2px solid #d1faf5;border-radius:6px;background:#fff;cursor:pointer;font-weight:700;font-size:12px;transition:all 0.2s;">
                                مدفوعة
                            </button>
                            <button type="button" class="purchase-pay-btn" data-type="partial" onclick="setPurchasePayType('partial')"
                                    style="padding:8px 2px;border:2px solid #d1faf5;border-radius:6px;background:#fff;cursor:pointer;font-weight:700;font-size:12px;transition:all 0.2s;">
                                جزئي
                            </button>
                            <button type="button" class="purchase-pay-btn" data-type="credit" onclick="setPurchasePayType('credit')"
                                    style="padding:8px 2px;border:2px solid #d1faf5;border-radius:6px;background:#fff;cursor:pointer;font-weight:700;font-size:12px;transition:all 0.2s;color:#dc2626;">
                                آجل
                            </button>
                        </div>
                        <div id="purchasePartialRow" style="display:none;">
                            <input type="number" id="purchasePaidAmount" class="form-control" min="0" step="0.01" placeholder="المدفوع" style="height:36px; text-align:center; font-weight:bold;">
                        </div>
                    </div>
                    
                    <button class="btn btn-primary" onclick="saveInvoice()" style="width:100%; height:46px; font-size:15px; font-weight:bold;">
                        <?= Icon::get('check', ['size' => 18, 'strokeWidth' => '2.5']) ?> حفظ الفاتورة
                    </button>
                    <style>.purchase-pay-btn.active { border-color: #0d9488 !important; background: rgba(13,148,136,0.1) !important; color: #0d9488 !important; }</style>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Global Error Handler
window.onerror = function(msg, url, line) {
    console.error("JS ERROR: " + msg + "\nLine: " + line);
    return false;
};
</script>

<script>
// UTILITIES (ES5 Compatible)
function debounce(func, wait) {
    var timeout;
    return function() {
        var context = this;
        var args = arguments;
        var later = function() {
            timeout = null;
            func.apply(context, args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// API Request (ES5 - No Async/Await)
function apiRequest(url, options) {
    options = options || {};
    var defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };

    if (options.body && typeof options.body === 'object') {
        options.body = JSON.stringify(options.body);
    }

    var fetchOptions = Object.assign({}, defaultOptions, options);
    
    return fetch(url, fetchOptions)
        .then(function(response) { 
            return response.json(); 
        })
        .catch(function(error) {
            console.error('API Error:', error);
            return { success: false, message: 'خطأ في الاتصال: ' + error };
        });
}

// MAIN LOGIC
var invoiceItems = [];

document.addEventListener('DOMContentLoaded', function() {
    renderItems();
    
    // Auto-focus search on load
    var manualSearch = document.getElementById('manualSearch');
    if (manualSearch) manualSearch.focus();
});

// Scanner Input Handler - Auto-add product from search field
function scanFromInput(input) {
    var code = input.value.trim();
    if (code.length > 0) {
        // Hide search results
        var results = document.getElementById('searchResults');
        if (results) results.classList.remove('active');
        var debugEl = document.getElementById('searchDebug');
        if (debugEl) debugEl.innerText = "";
        
        // Find and add product
        findAndAddProduct(code);
        
        // Clear input and keep focus for next scan
        input.value = '';
        input.focus();
    }
}

var scanBuffer = '';
var lastKeyTime = 0;
var SCAN_TIMING_THRESHOLD = 500; // Increased to 500ms for slower scanners

document.addEventListener('keydown', function(e) {
    // SCANNER SAFETY: Block F12 and DevTools shortcuts
    if (e.keyCode === 123) { e.preventDefault(); return false; }
    if (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74 || e.keyCode === 67)) {
        e.preventDefault(); return false;
    }

    var target = e.target;
    if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT') {
        return;
    }

    var currentTime = Date.now();
    if (currentTime - lastKeyTime > SCAN_TIMING_THRESHOLD) {
        scanBuffer = '';
    }
    lastKeyTime = currentTime;

    if (e.ctrlKey || e.altKey || e.metaKey) return;

    if (e.key === 'Enter') {
        if (scanBuffer.length > 0) {
            e.preventDefault();
            console.log('Scanner Input Detected:', scanBuffer);
            findAndAddProduct(scanBuffer);
            scanBuffer = '';
        }
    } else if (e.key.length === 1) {
        scanBuffer += e.key;
    }
});

// Manual Search Logic
var searchTimeout;
var selectedSearchIndex = -1;

function handleSearchInput(value, event) {
    var resultsBox = document.getElementById('searchResults');
    
    // Keyboard Navigation
    if(event) {
        if(event.key === 'ArrowDown') {
            event.preventDefault();
            navigateSearch(1);
            return;
        }
        if(event.key === 'ArrowUp') {
            event.preventDefault();
            navigateSearch(-1);
            return;
        }
        if(event.key === 'Enter') {
            event.preventDefault();
            if(selectedSearchIndex >= 0) {
                var items = resultsBox.querySelectorAll('.search-item');
                if(items[selectedSearchIndex]) items[selectedSearchIndex].click();
            } else if(value.trim().length > 0) {
                // If no selection but exact match possible or barcode, try find
                handleManualSearch(value); 
            }
            return;
        }
    }

    // Visual Feedback
    var debugEl = document.getElementById('searchDebug');
    if(debugEl) {
        if(value && value.trim().length > 0) {
            debugEl.innerText = "⏳ جاري البحث عن: " + value + "...";
            debugEl.style.color = "blue";
        } else {
            debugEl.innerText = "";
        }
    }

    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
        if(value && value.trim().length > 0) {
            handleManualSearch(value);
        } else {
            document.getElementById('searchResults').classList.remove('active');
            if(debugEl) debugEl.innerText = "";
        }
    }, 300);
}

function navigateSearch(direction) {
    var resultsBox = document.getElementById('searchResults');
    var items = resultsBox.querySelectorAll('.search-item');
    if(items.length === 0) return;
    
    // Remove previous hover
    if(selectedSearchIndex >= 0 && items[selectedSearchIndex]) {
        items[selectedSearchIndex].style.background = '#fff';
    }
    
    selectedSearchIndex += direction;
    
    // Loop
    if(selectedSearchIndex >= items.length) selectedSearchIndex = 0;
    if(selectedSearchIndex < 0) selectedSearchIndex = items.length - 1;
    
    // Highlight
    var current = items[selectedSearchIndex];
    if(current) {
        current.style.background = '#e3f2fd';
        current.scrollIntoView({block: 'nearest'});
    }
}

// Hide results on blur
function hideSearchResults() {
    setTimeout(function() {
        var results = document.getElementById('searchResults');
        if(results) results.classList.remove('active');
        selectedSearchIndex = -1;
    }, 400);
}

// ==========================================
// 2. PRODUCT LOGIC
// ==========================================
function findAndAddProduct(query) {
    if (!query) return;
    
    apiRequest('?page=pos&action=findProduct&q=' + encodeURIComponent(query))
        .then(function(res) {
            if (res.success && res.data) {
                addItem(res.data);
            } else {
                alert('المنتج غير موجود: ' + query);
            }
        })
        .catch(function(e) {
            alert("Find Error: " + e.message);
        });
}

// Manual Search Logic (POS Style)
function handleManualSearch(q) {
    var resultsBox = document.getElementById('searchResults');
    var debugEl = document.getElementById('searchDebug');
    if(debugEl) debugEl.innerText = ""; // Clear debug
    
    q = q.trim();
    
    if (q.length < 2) {
        resultsBox.innerHTML = '';
        resultsBox.classList.remove('active');
        return;
    }
    
    // Show Loading
    resultsBox.innerHTML = '<div style="padding:10px; text-align:center; color:#666;">⏳ جاري البحث...</div>';
    resultsBox.classList.add('active');
    
    // Use Date.now() for cache busting
    apiRequest('?page=pos&action=search&q=' + encodeURIComponent(q) + '&_=' + Date.now())
        .then(function(res) {
            if (res.success && res.data) {
                if(res.data.length > 0) {
                    var html = res.data.map(function(p) {
                         var json = JSON.stringify(p).replace(/'/g, "&#39;");
                         
                         // Determine price display
                         var priceDisplay = parseFloat(p.sale_price_unit).toFixed(2);
                         
                         return '<div class="search-item" onclick=\'selectSearchProduct(' + json + ')\'>' +
                                '<div>' + 
                                    '<strong>' + p.name + '</strong>' +
                                    '<small>' + (p.barcode || '---') + (p.plu_code ? ' | PLU: ' + p.plu_code : '') + '</small>' +
                                '</div>' +
                                '<div style="font-weight:bold; color:#2c3e50;">' + priceDisplay + '</div>' +
                                '</div>';
                    }).join('');
                    
                    resultsBox.innerHTML = html;
                    resultsBox.classList.add('active');
                } else {
                    resultsBox.innerHTML = '<div style="padding:10px; text-align:center; color:#666;">لا توجد نتائج</div>';
                    resultsBox.classList.add('active');
                }
            }
        })
        .catch(function(err) {
            console.error(err);
        });
}

function selectSearchProduct(product) {
    addItem(product);
    document.getElementById('manualSearch').value = '';
    document.getElementById('searchResults').innerHTML = '';
    document.getElementById('searchResults').classList.remove('active');
    document.getElementById('manualSearch').focus();
}

// Totals Logic
function updateTotals() {
    var purchaseTotal = 0;
    var returnTotal = 0;
    
    invoiceItems.forEach(function(item) {
        var itemSubtotal = item.quantity * item.purchase_price;
        if (item.is_bonus) {
            // Bonus items don't affect any total
        } else if (item.is_return) {
            returnTotal += itemSubtotal;
        } else {
            purchaseTotal += itemSubtotal;
        }
    });
    
    var netSubtotal = purchaseTotal - returnTotal;
    
    var discountInput = parseFloat(document.getElementById('invoiceDiscount').value) || 0;
    var discountType = document.getElementById('discountType').value;
    
    var discountValue = 0;
    var discountLabelText = 'القيمة المخصومة:';
    
    if(discountType === 'percent') {
        discountValue = (netSubtotal * discountInput) / 100;
        discountLabelText = 'خصم (' + discountInput + '%):';    } else {
        discountValue = discountInput;
        discountLabelText = 'خصم (مبلغ ثابت):';
    }
    
    // Safety check
    if(discountValue > netSubtotal) discountValue = netSubtotal;
    if(discountValue < 0) discountValue = 0;
    
    // Allow negative total (returns > purchases)
    var finalTotal = netSubtotal - discountValue;
    
    // Update displays
    var purchaseEl = document.getElementById('purchaseSubtotal');
    var returnEl = document.getElementById('returnSubtotal');
    if(purchaseEl) purchaseEl.textContent = purchaseTotal.toFixed(2);
    if(returnEl) returnEl.textContent = returnTotal > 0 ? '-' + returnTotal.toFixed(2) : '0.00';
    
    var totalEl = document.getElementById('totalAmount');
    totalEl.textContent = finalTotal.toFixed(2);
    totalEl.style.color = finalTotal < 0 ? '#e74c3c' : '';
    
    document.getElementById('subtotalAmount').textContent = netSubtotal.toFixed(2);
    
    var actualDiscountEl = document.getElementById('actualDiscount');
    var discountLabelEl = document.getElementById('discountLabel');
    if(actualDiscountEl) actualDiscountEl.textContent = discountValue.toFixed(2);
    if(discountLabelEl) discountLabelEl.textContent = discountLabelText;
}

// ==========================================
// 4. LAST INVOICE LOGIC & AUTO-NUMBERING
// ==========================================
function checkLastInvoice() {
    var supplierId = document.getElementById('supplierId').value;
    if (!supplierId) return;

    // 1. Fetch Next Invoice Number
    fetchNextInvoiceNumber(supplierId);
    
    // 2. Check for Last Invoice items
    // Don't overwrite if items exist
    if (invoiceItems.length > 0) return;

    if (confirm('هل تريد استيراد أصناف آخر فاتورة لهذا المورد؟')) {
        apiRequest('?page=purchases&action=getLastInvoice&supplier_id=' + supplierId)
            .then(function(res) {
                if (res.success && res.data && res.data.length > 0) {
                    // Map items to our structure
                    invoiceItems = res.data.map(function(i) {
                        var unitName = 'قطعة';
                        if (i.product_type === 'weight') unitName = 'كيلو';
                        
                        var packName = i.pack_type || 'عبوة';
                        if (i.product_type === 'weight' && !i.pack_type) packName = 'شوال';

                        var defaultMode = (parseFloat(i.pack_unit_quantity) > 1 && parseFloat(i.purchase_price) == parseFloat(i.current_pack_cost)) ? 'pack' : 'unit';
                        var currentUnitName = (defaultMode === 'pack') ? packName : unitName;

                        return {
                            product_id: i.product_id,
                            product_name: i.product_name,
                            unit_mode: defaultMode, 
                            quantity: parseFloat(i.quantity) || 1,
                            
                            db_pack_cost: parseFloat(i.current_pack_cost) || 0,
                            db_unit_cost: parseFloat(i.current_unit_cost) || 0,
                            db_pack_price: parseFloat(i.current_pack_price) || 0,
                            db_unit_price: parseFloat(i.current_unit_price) || 0,
                            pack_qty: parseFloat(i.pack_unit_quantity) || 1,
                            pack_type: packName || 'عبوة',
                            
                            unit_name: unitName || 'قطعة',
                            pack_name: packName || 'عبوة',
                            current_unit_name: currentUnitName,
                            
                            is_bonus: false,
                            is_return: false,
                            original_price: parseFloat(i.purchase_price),
                            purchase_price: parseFloat(i.purchase_price),
                            sale_price: defaultMode === 'pack' ? (parseFloat(i.current_pack_price) || 0) : (parseFloat(i.current_unit_price) || 0)
                        };
                    });
                    
                    renderItems();
                } else {
                    // alert('لا توجد فواتير سابقة لهذا المورد');
                }
            })
            .catch(function(e) {
                console.error(e);
            });
    }
}

function fetchNextInvoiceNumber(supplierId) {
    apiRequest('?page=purchases&action=next_invoice_number&supplier_id=' + supplierId)
        .then(function(res) {
            if (res.success && res.next_number) {
                document.getElementById('invoiceNumber').value = res.next_number;
            }
        })
        .catch(function(e) {
            console.error(e);
        });
}

// ==========================================
// 3. INVOICE ITEMS LOGIC
// ==========================================
// ==========================================
// 3. INVOICE ITEMS LOGIC
// ==========================================
// ==========================================
// 3. INVOICE ITEMS LOGIC
// ==========================================
// ==========================================
// 3. INVOICE ITEMS LOGIC
// ==========================================
function addItem(product, qty) {
    qty = qty || 1;
    try {
        if (!product || !product.id) {
            alert("بيانات المنتج غير صحيحة");
            return;
        }

        // Determine default unit type (Logic from POS)
        var hasPack = (parseFloat(product.pack_unit_quantity) || 0) > 1;
        var defaultMode = hasPack ? 'pack' : 'unit';
        
        // Define Unit Names based on Product Type
        var unitName = 'قطعة';
        if (product.type === 'weight') unitName = 'كيلو';
        
        var packName = product.pack_type || 'عبوة';
        if (product.type === 'weight' && !product.pack_type) packName = 'شوال';
        
        // Set Current Unit Name
        var currentUnitName = defaultMode === 'pack' ? packName : unitName;

        // ALWAYS ADD NEW ROW - Per user request for flexibility
        invoiceItems.push({
            product_id: product.id,
            product_name: product.name,
            unit_mode: defaultMode, 
            quantity: parseFloat(qty) || 1,
            
            // Current DB values (Safe Parsing)
            db_pack_cost: parseFloat(product.pack_purchase_price) || 0,
            db_unit_cost: parseFloat(product.purchase_price) || 0,
            db_pack_price: parseFloat(product.pack_sale_price) || 0,
            db_unit_price: parseFloat(product.sale_price_unit) || 0,
            pack_qty: parseFloat(product.pack_unit_quantity) || 1,
            
            // Store Unit Names
            unit_name: unitName,
            pack_name: packName,
            
            // Current Selected Unit Name (Editable)
            current_unit_name: currentUnitName,
            
            // Bonus Flag
            is_bonus: false,
            // Return Flag (مرتجع)
            is_return: false,
            original_price: defaultMode === 'pack' ? (parseFloat(product.pack_purchase_price) || 0) : (parseFloat(product.purchase_price) || 0),
            
            // Editable values
            purchase_price: defaultMode === 'pack' ? (parseFloat(product.pack_purchase_price) || 0) : (parseFloat(product.purchase_price) || 0),
            sale_price: defaultMode === 'pack' ? (parseFloat(product.pack_sale_price) || 0) : (parseFloat(product.sale_price_unit) || 0),
        });
        
        // Play success sound
        var audio = new Audio("public/audio/beep.mp3");
        audio.play().catch(function(e){});
        
        renderItems();

        // Visual Feedback
        var status = document.getElementById('scannerStatus');
        if(status) {
            status.textContent = "تمت إضافة: " + product.name;
        }

    } catch(e) {
        console.error("Error in addItem:", e);
        alert("خطأ في إضافة المنتج: " + e.message);
    }
}

function renderItems() {
    var tbody = document.getElementById('invoiceItems');
    if (invoiceItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="text-center text-muted" style="padding:40px">امسح باركود أو ابحث لإضافة منتجات</td></tr>';
        updateTotals();
        return;
    }
    
    var total = 0;
    
    tbody.innerHTML = invoiceItems.map(function(item, i) {
        var isPack = item.unit_mode === 'pack';
        var subtotal = item.quantity * item.purchase_price;
        
        // Build SELECT dropdown (not datalist)
        var unitOptions = '';
        
        // Option 1: Unit (always available)
        var safeUnitName = item.unit_name || 'قطعة';
        var unitLabel = safeUnitName + ' - ' + (parseFloat(item.db_unit_cost)||0).toFixed(2) + ' ج.م';
        var unitSelected = item.unit_mode === 'unit' ? 'selected' : '';
        unitOptions += '<option value="unit" ' + unitSelected + '>' + unitLabel + '</option>';
        
        // Option 2: Pack (only if pack_qty > 1)
        if (parseFloat(item.pack_qty) > 1) {
            var safePackName = item.pack_name || 'عبوة';
            var packLabel = safePackName + ' (' + item.pack_qty + ' ' + safeUnitName + ') - ' + (parseFloat(item.db_pack_cost)||0).toFixed(2) + ' ج.م';
            var packSelected = item.unit_mode === 'pack' ? 'selected' : '';
            unitOptions += '<option value="pack" ' + packSelected + '>' + packLabel + '</option>';
        }

        var typeStyle = '';
        var priceStyle = '';
        var bonusBadge = '';
        var returnBadge = '';
        
        if (item.is_return) {
            typeStyle = 'background-color: #ffebee; border-left: 5px solid #e74c3c;';
            returnBadge = '<span class="badge badge-danger" style="font-size:10px; margin-right:5px;">مرتجع</span>';
        } else if (item.is_bonus) {
            typeStyle = 'background-color: #d4edda; border-left: 5px solid #28a745;';
            priceStyle = 'background-color: #f8f9fa; color: #6c757d; text-decoration: line-through;';
            bonusBadge = '<span class="badge badge-success" style="font-size:10px; margin-right:5px;">بونص / هدية</span>';
        }

        // For return items, show subtotal as negative
        var displaySubtotal = item.is_return ? -subtotal : (item.is_bonus ? 0 : subtotal);
        var subtotalColor = item.is_return ? 'color:#e74c3c;' : '';

        return '<tr style="' + typeStyle + '">' +
                '<td>' + (i + 1) + '</td>' +
                '<td>' + 
                    item.product_name + 
                    bonusBadge +
                    returnBadge +
                '</td>' +
                '<td>' +
                    '<select class="unit-select" onchange="switchUnitMode(' + i + ', this.value)" style="width:100%; max-width:130px; padding:4px;">' +
                        unitOptions +
                    '</select>' +
                '</td>' +
                '<td>' +
                    '<input type="number" class="qty-input" value="' + item.quantity + '" step="0.01" onchange="updateItemProp(' + i + ', \'quantity\', this.value)">' +
                '</td>' +
                '<td style="text-align:center;">' +
                    '<div style="display:flex; flex-direction:column; align-items:center; gap:2px;">' +
                        '<label style="font-size:10px; color:#666; margin:0;">هدية؟</label>' +
                        '<input type="checkbox" ' + (item.is_bonus ? 'checked' : '') + ' ' + (item.is_return ? 'disabled' : '') + ' onchange="toggleBonus(' + i + ', this.checked)" title="منتج هدية (بونص)" style="width:18px; height:18px; cursor:pointer;">' +
                    '</div>' +
                '</td>' +
                '<td style="text-align:center;">' +
                    '<div style="display:flex; flex-direction:column; align-items:center; gap:2px;">' +
                        '<label style="font-size:10px; color:#e74c3c; margin:0;">مرتجع؟</label>' +
                        '<input type="checkbox" ' + (item.is_return ? 'checked' : '') + ' ' + (item.is_bonus ? 'disabled' : '') + ' onchange="toggleReturn(' + i + ', this.checked)" title="منتج مرتجع للمورد" style="width:18px; height:18px; cursor:pointer;">' +
                    '</div>' +
                '</td>' +
                '<td>' +
                    '<input type="number" class="price-input" value="' + item.purchase_price + '" step="0.01" onchange="updateItemProp(' + i + ', \'purchase_price\', this.value)" ' + (item.is_bonus ? 'readonly' : '') + ' style="' + priceStyle + '">' +
                '</td>' +
                '<td>' +
                    '<input type="number" class="price-input" value="' + item.sale_price + '" step="0.01" onchange="updateItemProp(' + i + ', \'sale_price\', this.value)">' +
                '</td>' +
                '<td style="font-weight:bold; ' + subtotalColor + '">' + displaySubtotal.toFixed(2) + '</td>' +
                '<td style="text-align:center;">' +
                    '<button onclick="removeItem(' + i + ')" style="color:red; background:none; border:none; font-size:18px; cursor:pointer;">&times;</button>' +
                '</td>' +
            '</tr>';
    }).join('');
    
    updateTotals();
}

function switchUnitMode(index, mode) {
    var item = invoiceItems[index];
    
    console.log('Switching Unit Mode:', mode, 'for', item.product_name);
    
    if (mode === 'pack') {
        item.unit_mode = 'pack';
        item.original_price = item.db_pack_cost;
        if (!item.is_bonus) item.purchase_price = item.db_pack_cost;
        item.sale_price = item.db_pack_price;
        console.log('Switched to PACK | Price:', item.purchase_price);
    } else {
        item.unit_mode = 'unit';
        item.original_price = item.db_unit_cost;
        if (!item.is_bonus) item.purchase_price = item.db_unit_cost;
        item.sale_price = item.db_unit_price;
        console.log('Switched to UNIT | Price:', item.purchase_price);
    }
    
    renderItems();
}

function toggleBonus(index, isBonus) {
    var item = invoiceItems[index];
    item.is_bonus = isBonus;
    if (isBonus) {
        item.is_return = false; // Can't be both
        item.purchase_price = 0;
    } else {
        item.purchase_price = item.original_price;
    }
    renderItems();
}

function toggleReturn(index, isReturn) {
    var item = invoiceItems[index];
    item.is_return = isReturn;
    if (isReturn) {
        item.is_bonus = false; // Can't be both
        // Restore price if it was zeroed by bonus
        if (item.purchase_price === 0) {
            item.purchase_price = item.original_price;
        }
    }
    renderItems();
}

function updateItemProp(index, prop, value) {
    var item = invoiceItems[index];
    
    // Handle string properties (like current_unit_name)
    if (prop === 'current_unit_name') {
        item.current_unit_name = value;
        renderItems();
        return;
    }
    
    // Handle numeric properties
    var val = parseFloat(value) || 0;
    
    if (prop === 'purchase_price' && !item.is_bonus) {
        item.purchase_price = val;
    } else if (prop === 'quantity') {
        item.quantity = val;
    } else if (prop === 'sale_price') {
        item.sale_price = val;
    } else {
        item[prop] = val;
    }
    renderItems();
}

function removeItem(index) {
    if (confirm('حذف هذا الصنف؟')) {
        invoiceItems.splice(index, 1);
        renderItems();
    }
}


// ==========================================
// 5. SAVE
// ==========================================
function saveInvoice() {
    if (invoiceItems.length === 0) {
        alert('لا توجد أصناف في الفاتورة');
        return;
    }
    
    var supplierId = document.getElementById('supplierId').value;
    if (!supplierId) {
        alert('اختر المورد');
        return;
    }
    
    if (!confirm('هل أنت متأكد من حفظ الفاتورة؟ سيتم تحديث المخزون والأسعار.')) return;
    
    // Get actual calculated discount value
    var discountValue = document.getElementById('actualDiscount').textContent;
    
    // Get payment status
    var activePayBtn = document.querySelector('.purchase-pay-btn.active');
    var payType = activePayBtn ? activePayBtn.getAttribute('data-type') : 'full';
    var paidAmountValue = null;
    if (payType === 'partial') {
        paidAmountValue = parseFloat(document.getElementById('purchasePaidAmount').value) || 0;
    } else if (payType === 'credit') {
        paidAmountValue = 0;
    }
    // for 'full', leave as null (will be set to total by backend)
    
    var payload = {
        supplier_id: supplierId,
        invoice_number: document.getElementById('invoiceNumber').value,
        date: document.getElementById('invoiceDate').value,
        items: invoiceItems,
        discount: parseFloat(discountValue) || 0,
        paid_amount: paidAmountValue
    };
    
    apiRequest('?page=purchases&action=save', {
        method: 'POST',
        body: payload
    })
    .then(function(res) {
        if (res.success) {
            alert('تم الحفظ بنجاح');
            window.location.href = '?page=purchases';
        } else {
            alert('خطأ: ' + res.message);
        }
    })
    .catch(function(e) {
        console.error(e);
        alert('حدث خطأ في الاتصال');
    });
}

function setPurchasePayType(type) {
    document.querySelectorAll('.purchase-pay-btn').forEach(function(b) { b.classList.remove('active'); });
    var btn = document.querySelector('.purchase-pay-btn[data-type="' + type + '"]');
    if (btn) btn.classList.add('active');
    var row = document.getElementById('purchasePartialRow');
    if (type === 'partial') {
        if (row) row.style.display = 'block';
        setTimeout(function() { var el = document.getElementById('purchasePaidAmount'); if(el) el.focus(); }, 100);
    } else {
        if (row) row.style.display = 'none';
    }
}

<?php if (!empty($invoice)): ?>
// ==========================================
// EDIT MODE INITIALIZATION
// ==========================================
(function() {
    var editInvoiceId = <?= $invoice['id'] ?>;
    
    // Set supplier
    var supplierSelect = document.getElementById('supplierId');
    if (supplierSelect) {
        supplierSelect.value = '<?= $invoice['supplier_id'] ?>';
    }
    
    // Set invoice number
    var invoiceNumberEl = document.getElementById('invoiceNumber');
    if (invoiceNumberEl) {
        invoiceNumberEl.value = '<?= htmlspecialchars($invoice['invoice_number'] ?: '') ?>';
    }
    
    // Set date
    var invoiceDateEl = document.getElementById('invoiceDate');
    if (invoiceDateEl) {
        invoiceDateEl.value = '<?= $invoice['date'] ?>';
    }

    // Load items
    var editItems = <?= json_encode($invoice['items']) ?>;
    editItems.forEach(function(item) {
        var isReturn = parseFloat(item.quantity) < 0 || parseFloat(item.subtotal) < 0;
        var isBonus = item.is_bonus ? true : false;
        
        var isPack = (item.unit_type && item.unit_type !== 'قطعة' && item.unit_type !== 'سم');
        var unitMode = isPack ? 'pack' : 'unit';
        var currentUnitName = item.unit_type || 'قطعة';

        invoiceItems.push({
            product_id: item.product_id,
            product_name: item.product_name,
            unit_mode: unitMode,
            unit_name: 'قطعة',
            pack_name: isPack ? currentUnitName : 'عبوة',
            current_unit_name: currentUnitName,
            db_unit_cost: unitMode === 'unit' ? (parseFloat(item.purchase_price) || 0) : 0,
            db_pack_cost: unitMode === 'pack' ? (parseFloat(item.purchase_price) || 0) : 0,
            db_unit_price: parseFloat(item.purchase_price) || 0,
            db_pack_price: 0,
            pack_qty: 1,
            quantity: parseFloat(item.quantity) || 0,
            purchase_price: parseFloat(item.purchase_price) || 0,
            sale_price: 0,
            is_bonus: isBonus,
            is_return: isReturn,
            original_price: parseFloat(item.purchase_price) || 0
        });
    });
    
    renderItems();

    // Override save to delete old + create new
    var originalSave = saveInvoice;
    saveInvoice = function() {
        if (invoiceItems.length === 0) {
            alert('لا توجد أصناف في الفاتورة');
            return;
        }
        
        var supplierId = document.getElementById('supplierId').value;
        if (!supplierId) {
            alert('اختر المورد');
            return;
        }
        
        if (!confirm('هل أنت متأكد من حفظ التعديلات؟ سيتم تحديث المخزون والأسعار.')) return;
        
        // First delete old invoice
        apiRequest('?page=purchases&action=delete&id=' + editInvoiceId, { method: 'GET' })
        .then(function() {
            // Then create new
            // Get payment status
            var activePayBtn = document.querySelector('.purchase-pay-btn.active');
            var payType = activePayBtn ? activePayBtn.getAttribute('data-type') : 'full';
            var paidAmountValue = null;
            if (payType === 'partial') {
                paidAmountValue = parseFloat(document.getElementById('purchasePaidAmount').value) || 0;
            } else if (payType === 'credit') {
                paidAmountValue = 0;
            }

            var discountValue = document.getElementById('actualDiscount').textContent;
            var payload = {
                supplier_id: supplierId,
                invoice_number: document.getElementById('invoiceNumber').value,
                date: document.getElementById('invoiceDate').value,
                items: invoiceItems,
                discount: parseFloat(discountValue) || 0,
                paid_amount: paidAmountValue
            };
            
            return apiRequest('?page=purchases&action=save', {
                method: 'POST',
                body: payload
            });
        })
        .then(function(res) {
            if (res.success) {
                alert('تم تعديل الفاتورة بنجاح');
                window.location.href = '?page=purchases';
            } else {
                alert('خطأ: ' + res.message);
            }
        })
        .catch(function(e) {
            console.error(e);
            alert('حدث خطأ في الاتصال');
        });
    };
    
    // Update page title
    var pageTitle = document.querySelector('.page-header h1, h1');
    if (pageTitle) {
        pageTitle.textContent = 'تعديل فاتورة شراء #' + editInvoiceId;
    }
})();
<?php endif; ?>

</script>
