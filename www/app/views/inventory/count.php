<!-- Physical Stock Count View — Clinical Wholesale ERP -->
<div class="page-header no-print">
    <div>
        <h1 style="display:flex; align-items:center; gap:10px;">
            <?= Icon::get('boxes', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> استمارة الجرد المخزني الفعلي
        </h1>
        <p class="subtitle" style="color:#64748b; margin-top:4px;">
            مطابقة الأرصدة الدفترية مع الجرد الفعلي على الأرفف وتسوية الفروقات آلياً
        </p>
    </div>
    <div style="display:flex; gap:10px;">
        <button type="button" onclick="window.print()" class="btn btn-outline">
            <?= Icon::get('printer', ['size' => 16, 'strokeWidth' => '2']) ?> طباعة الاستمارة
        </button>
        <button type="button" onclick="confirmApplyStockCount()" class="btn btn-primary" style="background:#2563eb;">
            <?= Icon::get('check', ['size' => 16, 'strokeWidth' => '2.5']) ?> اعتماد وتطبيق نتائج الجرد
        </button>
        <a href="?page=inventory" class="btn btn-ghost">← العودة للمخزون</a>
    </div>
</div>

<!-- Print Header (Visible only on print) -->
<div class="print-only" style="display:none; text-align:center; margin-bottom:20px; border-bottom:2px solid #333; padding-bottom:12px;">
    <h2>Mokhtar Vet ERP — محضر جرد المستودع الفعلي</h2>
    <p>تاريخ الجرد: <?= date('Y/m/d H:i') ?> | المسؤول: أمين المستودع والمراجع</p>
</div>

<!-- Quick Stats Strip -->
<div class="stats-grid no-print" style="grid-template-columns:repeat(4, 1fr); margin-bottom:20px;">
    <div class="stat-card" style="padding:16px;">
        <div class="stat-icon blue"><?= Icon::get('boxes', ['size' => 20, 'strokeWidth' => '2']) ?></div>
        <div class="stat-info">
            <h4 id="statTotalItems"><?= count($products) ?></h4>
            <p>إجمالي الأصناف</p>
        </div>
    </div>
    <div class="stat-card" style="padding:16px;">
        <div class="stat-icon green"><?= Icon::get('check', ['size' => 20, 'strokeWidth' => '2']) ?></div>
        <div class="stat-info">
            <h4 id="statMatched" style="color:#16a34a;">0</h4>
            <p>أصناف مطابقة</p>
        </div>
    </div>
    <div class="stat-card" style="padding:16px;">
        <div class="stat-icon red"><?= Icon::get('alert', ['size' => 20, 'strokeWidth' => '2']) ?></div>
        <div class="stat-info">
            <h4 id="statDeficit" style="color:#dc2626;">0</h4>
            <p>أصناف بها عجز (نقص)</p>
        </div>
    </div>
    <div class="stat-card" style="padding:16px;">
        <div class="stat-icon purple"><?= Icon::get('plus', ['size' => 20, 'strokeWidth' => '2']) ?></div>
        <div class="stat-info">
            <h4 id="statSurplus" style="color:#9333ea;">0</h4>
            <p>أصناف بها زيادة</p>
        </div>
    </div>
</div>

<!-- Search & Filter Strip -->
<div class="card no-print" style="padding:14px 20px; background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; margin-bottom:16px;">
    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
        <div style="flex:1; min-width:240px; position:relative;">
            <input type="text" id="countFilterSearch" class="form-control" placeholder="ابحث باسم الصنف أو الباركود..." oninput="filterTable()">
        </div>
        <select id="countCategoryFilter" class="form-control" style="width:180px;" onchange="filterTable()">
            <option value="">كل الأقسام</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <label style="display:flex; align-items:center; gap:6px; cursor:pointer; padding:8px 14px; border:1px solid #e2e8f0; border-radius:6px; background:#f8fafc; font-size:13px; font-weight:600;">
            <input type="checkbox" id="filterDiffOnly" onchange="filterTable()">
            <span>عرض الأصناف ذات الفروقات فقط</span>
        </label>
        <button type="button" class="btn btn-outline btn-sm" onclick="setAllToSystem()">نسخ الرصيد الدفتري للفعلي</button>
    </div>
</div>

<!-- Stock Count Table -->
<div class="card" style="background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; overflow:hidden;">
    <div class="table-wrapper">
        <table class="table-custom" id="stockCountTable">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th>اسم الدواء / الصنف</th>
                    <th>التعبئة</th>
                    <th>الرصيد الدفتري (النظام)</th>
                    <th style="width:230px; text-align:center;">الجرد الفعلي الحالي</th>
                    <th style="width:110px; text-align:center;">إجمالي الفعلي</th>
                    <th style="width:110px; text-align:center;">الفارق</th>
                    <th>ملاحظات الجرد</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $idx => $p): ?>
                <?php
                    $isPack = ($p['type'] === 'pack' && !empty($p['pack_unit_quantity']) && $p['pack_unit_quantity'] > 1);
                    $packCapacity = $isPack ? (int)$p['pack_unit_quantity'] : 1;
                    $packLabel = htmlspecialchars($p['pack_type'] ?: 'كرتونة');
                    $sysStock = floatval($p['stock_quantity']);
                    $sysPacks = $isPack ? floor($sysStock / $packCapacity) : 0;
                    $sysUnits = $isPack ? fmod($sysStock, $packCapacity) : $sysStock;
                ?>
                <tr class="count-row" 
                    data-id="<?= $p['id'] ?>"
                    data-name="<?= htmlspecialchars($p['name']) ?>"
                    data-barcode="<?= htmlspecialchars($p['barcode'] ?? '') ?>"
                    data-category="<?= htmlspecialchars($p['category'] ?? '') ?>"
                    data-is-pack="<?= $isPack ? '1' : '0' ?>"
                    data-pack-capacity="<?= $packCapacity ?>"
                    data-system-qty="<?= $sysStock ?>">
                    
                    <td class="text-muted"><?= $p['id'] ?></td>
                    <td>
                        <div class="fw-bold" style="color:#0f172a; font-size:14px;"><?= htmlspecialchars($p['name']) ?></div>
                        <div style="font-size:11px; color:#64748b;"><?= $p['barcode'] ?: ($p['plu_code'] ? 'PLU: ' . $p['plu_code'] : '—') ?></div>
                    </td>
                    <td>
                        <?php if ($isPack): ?>
                            <span class="badge" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe;">
                                <?= $packLabel ?> (<?= $packCapacity ?> ق)
                            </span>
                        <?php else: ?>
                            <span class="badge badge-info">قطعة مفردة</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight:700; color:#1e293b;">
                            <?php if ($isPack): ?>
                                <?= $sysPacks ?> <?= $packLabel ?> <?= $sysUnits > 0 ? "+ {$sysUnits} ق" : '' ?>
                                <div style="font-size:11px; color:#64748b; font-weight:normal;">(الإجمالي: <?= $sysStock ?> قطعة)</div>
                            <?php else: ?>
                                <?= $sysStock ?> قطعة
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <?php if ($isPack): ?>
                        <div style="display:flex; align-items:center; gap:6px; justify-content:center;">
                            <div style="display:flex; flex-direction:column; align-items:center;">
                                <input type="number" class="form-control counted-packs" min="0" step="1" 
                                       value="<?= $sysPacks ?>" style="width:75px; text-align:center; font-weight:700; height:34px;" 
                                       placeholder="<?= $packLabel ?>" oninput="recalcRow(this)">
                                <span style="font-size:10px; color:#64748b; margin-top:2px;"><?= $packLabel ?></span>
                            </div>
                            <span style="color:#94a3b8; font-weight:bold;">+</span>
                            <div style="display:flex; flex-direction:column; align-items:center;">
                                <input type="number" class="form-control counted-units" min="0" max="<?= $packCapacity - 1 ?>" step="1" 
                                       value="<?= round($sysUnits) ?>" style="width:75px; text-align:center; font-weight:700; height:34px;" 
                                       placeholder="قطع" oninput="recalcRow(this)">
                                <span style="font-size:10px; color:#64748b; margin-top:2px;">قطع فردية</span>
                            </div>
                        </div>
                        <?php else: ?>
                        <div style="display:flex; justify-content:center;">
                            <input type="number" class="form-control counted-units" min="0" step="1" 
                                   value="<?= $sysStock ?>" style="width:110px; text-align:center; font-weight:700; height:34px;" 
                                   placeholder="قطع" oninput="recalcRow(this)">
                        </div>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center;">
                        <span class="row-total-actual fw-bold" style="font-size:15px; color:#1e293b;"><?= $sysStock ?></span>
                        <span style="font-size:11px; color:#64748b;"> ق</span>
                    </td>
                    <td style="text-align:center;">
                        <span class="row-diff badge badge-success" style="font-size:13px; padding:6px 10px;">0</span>
                    </td>
                    <td>
                        <input type="text" class="form-control row-notes" placeholder="ملاحظات العجز/الزيادة..." style="height:32px; font-size:12px;">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@media print {
    .no-print, .erp-sidebar, .erp-topbar, .toast-container { display: none !important; }
    .print-only { display: block !important; }
    .erp-main-wrapper, .erp-content-viewport { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    table { width: 100% !important; border-collapse: collapse !important; }
    th, td { border: 1px solid #ccc !important; padding: 6px 8px !important; font-size: 11px !important; }
    input { border: none !important; background: transparent !important; }
}
</style>

<script>
function recalcRow(inputElem) {
    var row = inputElem.closest('.count-row');
    var isPack = row.dataset.isPack === '1';
    var packCapacity = parseFloat(row.dataset.packCapacity) || 1;
    var systemQty = parseFloat(row.dataset.systemQty) || 0;

    var packsInput = row.querySelector('.counted-packs');
    var unitsInput = row.querySelector('.counted-units');

    var packs = packsInput ? (parseFloat(packsInput.value) || 0) : 0;
    var units = unitsInput ? (parseFloat(unitsInput.value) || 0) : 0;

    var totalActual = isPack ? ((packs * packCapacity) + units) : units;
    var diff = totalActual - systemQty;

    row.querySelector('.row-total-actual').textContent = totalActual;

    var diffBadge = row.querySelector('.row-diff');
    diffBadge.textContent = (diff > 0 ? '+' : '') + diff;

    if (diff === 0) {
        diffBadge.className = 'row-diff badge badge-success';
        diffBadge.style.background = '#dcfce7';
        diffBadge.style.color = '#15803d';
    } else if (diff < 0) {
        diffBadge.className = 'row-diff badge badge-danger';
        diffBadge.style.background = '#fee2e2';
        diffBadge.style.color = '#b91c1c';
    } else {
        diffBadge.className = 'row-diff badge badge-warning';
        diffBadge.style.background = '#fef3c7';
        diffBadge.style.color = '#b45309';
    }

    row.dataset.diff = diff;
    updateOverallStats();
}

function updateOverallStats() {
    var rows = document.querySelectorAll('.count-row');
    var matched = 0, deficit = 0, surplus = 0;

    rows.forEach(function(row) {
        var diff = parseFloat(row.dataset.diff || 0);
        if (diff === 0) matched++;
        else if (diff < 0) deficit++;
        else surplus++;
    });

    document.getElementById('statMatched').textContent = matched;
    document.getElementById('statDeficit').textContent = deficit;
    document.getElementById('statSurplus').textContent = surplus;
}

function filterTable() {
    var query = (document.getElementById('countFilterSearch').value || '').toLowerCase().trim();
    var category = document.getElementById('countCategoryFilter').value;
    var diffOnly = document.getElementById('filterDiffOnly').checked;

    var rows = document.querySelectorAll('.count-row');
    rows.forEach(function(row) {
        var name = (row.dataset.name || '').toLowerCase();
        var barcode = (row.dataset.barcode || '').toLowerCase();
        var cat = row.dataset.category || '';
        var diff = parseFloat(row.dataset.diff || 0);

        var matchesQuery = !query || name.includes(query) || barcode.includes(query);
        var matchesCat = !category || cat === category;
        var matchesDiff = !diffOnly || diff !== 0;

        if (matchesQuery && matchesCat && matchesDiff) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function setAllToSystem() {
    if (!confirm('هل تريد إعادة تعيين الأرصدة الفعلية لتطابق الأرصدة الدفترية تماماً؟')) return;
    var rows = document.querySelectorAll('.count-row');
    rows.forEach(function(row) {
        var isPack = row.dataset.isPack === '1';
        var packCapacity = parseFloat(row.dataset.packCapacity) || 1;
        var sysQty = parseFloat(row.dataset.systemQty) || 0;

        var packsInput = row.querySelector('.counted-packs');
        var unitsInput = row.querySelector('.counted-units');

        if (isPack) {
            if (packsInput) packsInput.value = Math.floor(sysQty / packCapacity);
            if (unitsInput) unitsInput.value = Math.round(sysQty % packCapacity);
        } else {
            if (unitsInput) unitsInput.value = sysQty;
        }
        recalcRow(unitsInput || packsInput);
    });
}

function confirmApplyStockCount() {
    var rows = document.querySelectorAll('.count-row');
    var itemsWithDiff = 0;
    var counts = [];

    rows.forEach(function(row) {
        var productId = row.dataset.id;
        var systemQty = parseFloat(row.dataset.systemQty) || 0;
        var totalActual = parseFloat(row.querySelector('.row-total-actual').textContent) || 0;
        var diff = totalActual - systemQty;
        var notes = row.querySelector('.row-notes').value || '';

        if (diff !== 0) itemsWithDiff++;

        counts.push({
            product_id: productId,
            system_qty: systemQty,
            counted_qty: totalActual,
            difference: diff,
            notes: notes
        });
    });

    var msg = 'تأكيد اعتماد نتائج الجرد:\n';
    msg += '- إجمالي الأصناف: ' + counts.length + '\n';
    msg += '- أصناف بها فروق سيتم تعديل مخزونها: ' + itemsWithDiff + '\n\n';
    msg += 'هل أنت متأكد من تطبيق نتائج الجرد؟ سيتم تحديث المخزون فوراً وتسجيل حركات التسوية.';

    if (!confirm(msg)) return;

    fetch('?page=inventory&action=save_count', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            title: 'جرد مخزني دوري - ' + new Date().toLocaleDateString('ar-EG'),
            counts: counts
        })
    })
    .then(function(res) { return res.json(); })
    .then(function(res) {
        if (res.success) {
            alert(res.message || 'تم اعتماد نتائج الجرد وتسوية المخزون بنجاح!');
            window.location.href = '?page=inventory';
        } else {
            alert('حدث خطأ: ' + (res.message || 'فشل تطبيق الجرد'));
        }
    })
    .catch(function(err) {
        console.error(err);
        alert('خطأ في الاتصال بالخادم');
    });
}

// Initial calculation on load
window.addEventListener('DOMContentLoaded', function() {
    updateOverallStats();
});
</script>
