<!-- Product Form (Create/Edit) — Wholesale Veterinary ERP -->
<?php $isEdit = !empty($product); ?>
<div class="page-header">
    <div>
        <h1 style="display:flex; align-items:center; gap:10px;">
            <?= $isEdit ? Icon::get('edit', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) . ' تعديل بيانات الدواء / المستلزم' : Icon::get('plus', ['size' => 24, 'strokeWidth' => '2.5', 'style' => 'color:#2563eb;']) . ' إضافة دواء / مستلزم جديد للمستودع' ?>
        </h1>
        <p class="subtitle" style="margin-top:4px; color:#64748b;">نموذج تسعير وتعبئة الجملة البيطرية</p>
    </div>
    <a href="?page=products" class="btn btn-outline">← العودة لقائمة الأدوية</a>
</div>

<div class="card" style="background:#ffffff; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.04); border:1px solid #e2e8f0; padding:24px;">
    <form method="POST" action="?page=products&action=save" id="productForm">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $product['id'] ?>">
        <?php endif; ?>

        <!-- Basic Info Section -->
        <div style="margin-bottom:24px;">
            <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin-bottom:16px; display:flex; align-items:center; gap:8px;">
                <?= Icon::get('pill', ['size' => 18, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> البيانات الأساسية والتعريفية
            </h3>

            <div class="form-row">
                <div class="form-group" style="flex:2;">
                    <label style="font-weight:600; color:#334155;">اسم الدواء / المستلزم *</label>
                    <input type="text" name="name" class="form-control" required maxlength="60" value="<?= htmlspecialchars($product['name'] ?? '') ?>" placeholder="مثال: أوكسي تتراسيكلين 20%، فيتامين هـ + سيلينيوم...">
                </div>
                <div class="form-group" style="flex:1;">
                    <label style="font-weight:600; color:#334155;">القسم / التصنيف</label>
                    <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($product['category'] ?? '') ?>" placeholder="مثال: مضادات حيوية، فيتامينات، لقاحات...">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group" style="flex:1;">
                    <label style="font-weight:600; color:#334155;">الباركود الأساسي (1)</label>
                    <input type="text" name="barcode" id="barcode" class="form-control" value="<?= htmlspecialchars($product['barcode'] ?? '') ?>" placeholder="مسح الباركود..." onblur="checkDuplicate('barcode', this.value)">
                    <div id="barcode_warning" style="display:none; color:#dc2626; font-size:12px; margin-top:4px; padding:4px 8px; background:#fef2f2; border-radius:4px;"></div>
                </div>
                <div class="form-group" style="flex:1;">
                    <label style="font-weight:600; color:#334155;">باركود إضافي (2)</label>
                    <input type="text" name="barcode2" id="barcode2" class="form-control" value="<?= htmlspecialchars($product['barcode2'] ?? '') ?>" placeholder="اختياري" onblur="checkDuplicate('barcode2', this.value)">
                    <div id="barcode2_warning" style="display:none; color:#dc2626; font-size:12px; margin-top:4px; padding:4px 8px; background:#fef2f2; border-radius:4px;"></div>
                </div>
                <div class="form-group" style="flex:1;">
                    <label style="font-weight:600; color:#334155;">كود سريع PLU</label>
                    <input type="text" name="plu_code" id="plu_code" class="form-control" value="<?= htmlspecialchars($product['plu_code'] ?? '') ?>" placeholder="مثال: 101" onblur="checkDuplicate('plu_code', this.value)">
                    <div id="plu_code_warning" style="display:none; color:#dc2626; font-size:12px; margin-top:4px; padding:4px 8px; background:#fef2f2; border-radius:4px;"></div>
                </div>
                <div class="form-group" style="flex:1;">
                    <label style="font-weight:600; color:#334155; display:flex; align-items:center; gap:6px;">
                        <?= Icon::get('calendar', ['size' => 15, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> تاريخ انتهاء الصلاحية
                    </label>
                    <input type="date" name="expiry_date" id="expiry_date" class="form-control" value="<?= htmlspecialchars($product['expiry_date'] ?? '') ?>">
                </div>
            </div>
        </div>

        <!-- Hidden Type Field -->
        <input type="hidden" name="type" id="product_type" value="<?= ($product['type'] ?? 'unit') === 'pack' ? 'pack' : 'unit' ?>">

        <!-- Wholesale Mode Selector -->
        <div style="margin-bottom:24px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:18px;">
            <div style="font-weight:700; color:#1e293b; margin-bottom:12px; display:flex; align-items:center; gap:8px;">
                <?= Icon::get('boxes', ['size' => 18, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> نظام تعبئة الجملة
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <div id="card_mode_pack" onclick="setProductMode('pack')" style="cursor:pointer; border:2px solid <?= ($product['type'] ?? 'unit') === 'pack' ? '#2563eb' : '#cbd5e1' ?>; background:<?= ($product['type'] ?? 'unit') === 'pack' ? '#eff6ff' : '#ffffff' ?>; border-radius:10px; padding:16px; transition:all 0.2s;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <input type="radio" name="wholesale_mode" value="pack" <?= ($product['type'] ?? 'unit') === 'pack' ? 'checked' : '' ?> style="accent-color:#2563eb; width:18px; height:18px;">
                        <div>
                            <div style="font-weight:700; color:#1e293b; font-size:15px;">عبوة جماعية بداخلها وحدات (كرتونة / شوال / باكيت)</div>
                            <div style="font-size:12px; color:#64748b; margin-top:2px;">يحتوي على عدد محدد من القطع أو الزجاجات، وله سعر للكرتونة وسعر للقطعة</div>
                        </div>
                    </div>
                </div>

                <div id="card_mode_unit" onclick="setProductMode('unit')" style="cursor:pointer; border:2px solid <?= ($product['type'] ?? 'unit') !== 'pack' ? '#2563eb' : '#cbd5e1' ?>; background:<?= ($product['type'] ?? 'unit') !== 'pack' ? '#eff6ff' : '#ffffff' ?>; border-radius:10px; padding:16px; transition:all 0.2s;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <input type="radio" name="wholesale_mode" value="unit" <?= ($product['type'] ?? 'unit') !== 'pack' ? 'checked' : '' ?> style="accent-color:#2563eb; width:18px; height:18px;">
                        <div>
                            <div style="font-weight:700; color:#1e293b; font-size:15px;">قطعة / عبوة مفردة فقط</div>
                            <div style="font-size:12px; color:#64748b; margin-top:2px;">يباع كوحدة مستقلة بسعر شراء وبيع محدد (جهاز، شريط، عبوة فردية)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Packaging & Pricing Details -->
        <div style="border:1px solid #e2e8f0; border-radius:10px; padding:20px; margin-bottom:24px; background:#ffffff;">
            <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin-bottom:16px; display:flex; align-items:center; gap:8px;">
                <?= Icon::get('wallet', ['size' => 18, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> أسعار التكلفة وبيـع الجملة
            </h3>

            <!-- Pack fields container (shown when mode === 'pack') -->
            <div id="packFieldsContainer" style="<?= ($product['type'] ?? 'unit') === 'pack' ? '' : 'display:none;' ?>">
                <div class="form-row">
                    <div class="form-group" style="flex:1;">
                        <label style="font-weight:600; color:#334155;">نوع العبوة الجماعية *</label>
                        <select name="pack_type" id="pack_type" class="form-control">
                            <?php
                            $packOptions = ['كرتونة', 'شوال', 'صندوق', 'باكيت', 'دستة', 'جركن', 'علبة كبيرة', 'شكارة', 'لفة', 'طرد'];
                            $currentPack = $product['pack_type'] ?? 'كرتونة';
                            foreach ($packOptions as $po):
                            ?>
                            <option value="<?= $po ?>" <?= $currentPack === $po ? 'selected' : '' ?>><?= $po ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label style="font-weight:600; color:#334155;">عدد الوحدات (القطع) بالعبوة *</label>
                        <input type="number" name="pack_unit_quantity" id="pack_unit_quantity" class="form-control" min="1" step="1" value="<?= $product['pack_unit_quantity'] ?? '12' ?>" placeholder="مثال: 24" oninput="calculateUnitPrices()">
                        <small style="color:#64748b;">كم قطعة داخل هذه الكرتونة أو العبوة</small>
                    </div>
                </div>

                <div class="form-row" style="background:#f8fafc; padding:14px; border-radius:8px; margin-bottom:16px; border:1px dashed #cbd5e1;">
                    <div class="form-group" style="flex:1;">
                        <label style="font-weight:700; color:#0f172a;">سعر شراء العبوة كاملة (جملة الشراء)</label>
                        <input type="number" name="pack_purchase_price" id="pack_purchase_price" class="form-control" step="0.01" min="0" value="<?= $product['pack_purchase_price'] ?? '' ?>" placeholder="مثال: 1200" oninput="calculateUnitPrices()">
                        <small style="color:#64748b;">سعر توريد الكرتونة كاملة من المصنع أو المورد</small>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label style="font-weight:700; color:#0f172a;">سعر بيع العبوة كاملة (جملة البيع)</label>
                        <input type="number" name="pack_sale_price" id="pack_sale_price" class="form-control" step="0.01" min="0" value="<?= $product['pack_sale_price'] ?? '' ?>" placeholder="مثال: 1500">
                        <small style="color:#64748b;">سعر بيع الكرتونة كاملة للعميل</small>
                    </div>
                </div>
            </div>

            <!-- Single unit pricing (applies to both modes) -->
            <div class="form-row">
                <div class="form-group" style="flex:1;">
                    <label id="lbl_unit_purchase" style="font-weight:600; color:#334155;">سعر شراء القطعة الواحدة *</label>
                    <input type="number" name="purchase_price" id="purchase_price" class="form-control" step="0.001" min="0" required value="<?= $product['purchase_price'] ?? '0' ?>">
                    <small id="help_unit_purchase" style="color:#64748b;">تكلفة القطعة الواحدة</small>
                </div>
                <div class="form-group" style="flex:1;">
                    <label id="lbl_unit_sale" style="font-weight:600; color:#334155;">سعر بيع القطعة الواحدة (جملة القطاعي) *</label>
                    <input type="number" name="sale_price_unit" id="sale_price_unit" class="form-control" step="0.001" min="0" required value="<?= $product['sale_price_unit'] ?? '0' ?>">
                    <small style="color:#64748b;">سعر البيع إذا اشترى العميل بالقطعة المفردة</small>
                </div>
            </div>
        </div>

        <!-- Stock & Inventory Settings -->
        <div style="border:1px solid #e2e8f0; border-radius:10px; padding:20px; margin-bottom:24px; background:#ffffff;">
            <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin-bottom:16px; display:flex; align-items:center; gap:8px;">
                <?= Icon::get('inventory', ['size' => 18, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> إعدادات المخزون
            </h3>

            <div class="form-row">
                <?php if (!$isEdit): ?>
                <div class="form-group" style="flex:1;" id="initial_stock_group">
                    <label id="lbl_stock_qty" style="font-weight:600; color:#334155;">المخزون الابتدائي الحالي</label>
                    <input type="number" name="stock_quantity" id="stock_quantity" class="form-control" step="1" min="0" value="0">
                    <small id="help_stock_qty" style="color:#64748b;">إجمالي عدد القطع المتوفرة في المستودع حالياً</small>
                </div>
                <?php endif; ?>

                <div class="form-group" style="flex:1;">
                    <label style="font-weight:600; color:#334155;">حد المخزون الأدنى (تنبيه النقص بالقطع)</label>
                    <input type="number" name="min_stock" id="min_stock" class="form-control" step="1" min="0" value="<?= $product['min_stock'] ?? '0' ?>">
                    <small style="color:#64748b;">ينبهك النظام عندما يقل المخزون عن هذا الحد</small>
                </div>
            </div>

            <div class="form-group" style="margin-top:14px;">
                <label style="font-weight:600; color:#334155;">ملاحظات إضافية</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="أي تفاصيل خاصة بالدواء، شروط التخزين، الموزع..."><?= htmlspecialchars($product['notes'] ?? '') ?></textarea>
            </div>
        </div>

        <!-- Submit Buttons -->
        <div style="display:flex; align-items:center; gap:12px; margin-top:20px;">
            <button type="submit" class="btn btn-primary btn-lg" style="padding:12px 30px; font-size:15px; font-weight:700;">
                <?= Icon::get('check', ['size' => 18, 'strokeWidth' => '2.5']) ?> <?= $isEdit ? 'حفظ التعديلات' : 'إضافة المنتج للمستودع' ?>
            </button>
            <a href="?page=products" class="btn btn-outline btn-lg" style="padding:12px 24px;">إلغاء</a>
        </div>
    </form>
</div>

<script>
// ==========================================
// WHOLESALE MODE SWITCHER
// ==========================================
function setProductMode(mode) {
    document.getElementById('product_type').value = mode;

    var cardPack = document.getElementById('card_mode_pack');
    var cardUnit = document.getElementById('card_mode_unit');
    var packContainer = document.getElementById('packFieldsContainer');
    var radios = document.getElementsByName('wholesale_mode');

    for (var i = 0; i < radios.length; i++) {
        if (radios[i].value === mode) radios[i].checked = true;
    }

    if (mode === 'pack') {
        cardPack.style.borderColor = '#2563eb';
        cardPack.style.background = '#eff6ff';
        cardUnit.style.borderColor = '#cbd5e1';
        cardUnit.style.background = '#ffffff';
        packContainer.style.display = '';

        document.getElementById('lbl_unit_purchase').textContent = 'سعر شراء القطعة الواحدة (محسوب)';
        document.getElementById('help_unit_purchase').textContent = 'محسوب تلقائياً: سعر الكرتونة ÷ عدد الوحدات';
        calculateUnitPrices();
    } else {
        cardUnit.style.borderColor = '#2563eb';
        cardUnit.style.background = '#eff6ff';
        cardPack.style.borderColor = '#cbd5e1';
        cardPack.style.background = '#ffffff';
        packContainer.style.display = 'none';

        document.getElementById('lbl_unit_purchase').textContent = 'سعر شراء القطعة الواحدة *';
        document.getElementById('help_unit_purchase').textContent = 'تكلفة القطعة الواحدة عليك';
    }
}

// Calculate unit cost from pack price & pack qty
function calculateUnitPrices() {
    var mode = document.getElementById('product_type').value;
    if (mode !== 'pack') return;

    var packPrice = parseFloat(document.getElementById('pack_purchase_price').value) || 0;
    var packQty = parseFloat(document.getElementById('pack_unit_quantity').value) || 1;

    if (packPrice > 0 && packQty > 0) {
        var unitPrice = packPrice / packQty;
        document.getElementById('purchase_price').value = unitPrice.toFixed(3);
    }
}

// Duplicate Barcode / PLU Check
var duplicateFlags = { barcode: false, barcode2: false, plu_code: false };
function checkDuplicate(field, value) {
    if (!value || value.trim() === '') {
        var warn = document.getElementById(field + '_warning');
        if (warn) warn.style.display = 'none';
        duplicateFlags[field] = false;
        return;
    }

    var currentId = <?= json_encode($product['id'] ?? '') ?>;
    var url = '?page=products&action=search&q=' + encodeURIComponent(value.trim());

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            var warn = document.getElementById(field + '_warning');
            if (!warn) return;

            var items = data.data || [];
            var dup = items.find(function(p) {
                if (currentId && String(p.id) === String(currentId)) return false;
                if (field === 'barcode') return p.barcode === value || p.barcode2 === value;
                if (field === 'barcode2') return p.barcode === value || p.barcode2 === value;
                if (field === 'plu_code') return p.plu_code === value;
                return false;
            });

            if (dup) {
                warn.textContent = 'تنبيه: مستخدم بالفعل في صنف (' + dup.name + ')';
                warn.style.display = 'block';
                duplicateFlags[field] = true;
            } else {
                warn.style.display = 'none';
                duplicateFlags[field] = false;
            }
        })
        .catch(function(err) { console.error(err); });
}

document.getElementById('productForm').addEventListener('submit', function(e) {
    if (duplicateFlags.barcode || duplicateFlags.barcode2 || duplicateFlags.plu_code) {
        e.preventDefault();
        alert('يرجى تصحيح الباركود أو الكود المكرر قبل الحفظ');
        return false;
    }
});
</script>
