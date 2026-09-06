<?php
/**
 * Clinical Hospital White & Medical Blue Dashboard
 * Bento Grid Architecture (2026 Edition)
 */

function formatCurrency($val) {
    return number_format((float)$val, 2);
}

// Calculate Average Ticket / Invoice Value
$todayCount = (int)($summary['today_sales_count'] ?? 0);
$todayTotal = (float)($summary['today_sales_total'] ?? 0);
$avgTicket = $todayCount > 0 ? ($todayTotal / $todayCount) : 0;
?>

<div style="margin-bottom: 24px;">
    <!-- Dashboard Header Meta -->
    <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:16px;">
        <div>
            <div style="display:inline-flex; align-items:center; gap:8px; background:#eff6ff; border:1px solid #bfdbfe; padding:4px 14px; border-radius:20px; font-size:12px; color:#1d4ed8; font-weight:700; margin-bottom:8px;">
                <span class="erp-status-beacon" style="width:7px; height:7px;"></span>
                <span>المستودع الطبي المركزي — حالة التشغيل: ممتازة</span>
            </div>
            <h1 style="margin:0; font-size:26px; font-weight:900; letter-spacing:-0.5px; color:#0f172a;">
                لوحة الرقابة والعمليات المركزية
            </h1>
            <p style="margin:4px 0 0 0; color:#64748b; font-size:13.5px;">
                متابعة حركة المبيعات وتوزيع الجملة، التدفق النقدي، وتقييم أرصدة الأدوية بالمستودع
            </p>
        </div>

        <div style="display:flex; align-items:center; gap:12px;">
            <button id="globalSalesToggleBtn" class="btn btn-outline" style="height:42px; padding:0 18px;" onclick="toggleSalesVisibility(this)">
                <?= Icon::get('eye-off', ['size' => 16, 'strokeWidth' => '2']) ?>
                <span>إخفاء المبيعات</span>
            </button>
            <a href="?page=pos" class="erp-primary-action-btn">
                <?= Icon::get('cart', ['size' => 17, 'strokeWidth' => '2.2']) ?>
                <span>فتح شاشة البيع السريع</span>
            </a>
        </div>
    </div>
</div>

<!-- ==========================================================================
     BENTO GRID SYSTEM — CLINICAL WHITE & BLUE
     ========================================================================== -->
<div class="erp-bento-grid">

    <!-- BENTO 1: HERO METRICS — Daily Sales Operations (Span 7) -->
    <div class="erp-bento-card erp-hero-panel col-span-7" id="salesHeroCard">
        <div>
            <div class="erp-hero-meta">
                <div>
                    <div class="erp-hero-title">
                        <?= Icon::get('activity', ['size' => 16, 'strokeWidth' => '2.2', 'style' => 'color:#2563eb;']) ?>
                        <span>حجم مبيعات اليوم | Daily Sales Volume</span>
                    </div>
                    <div class="erp-hero-metric sales-sensitive-val" style="color:#1e40af;">
                        <?= formatCurrency($todayTotal) ?> <span style="font-size:20px; font-weight:700; color:#2563eb;">ج.م</span>
                    </div>
                    <div class="erp-hero-subtext">
                        إجمالي الإيرادات المحققة من الفواتير المكتملة لليوم الحالي
                    </div>
                </div>

                <div style="background:#ffffff; border:1px solid #bfdbfe; padding:10px 18px; border-radius:12px; text-align:center; box-shadow:0 2px 8px rgba(37,99,235,0.06);">
                    <div style="font-size:11px; font-weight:700; color:#64748b;">فواتير اليوم</div>
                    <div style="font-size:24px; font-weight:900; color:#1d4ed8;"><?= $todayCount ?></div>
                </div>
            </div>
        </div>

        <div class="erp-hero-stats-row">
            <div class="erp-micro-stat">
                <span>متوسط قيمة الفاتورة</span>
                <strong class="sales-sensitive-val" style="color:#1e40af;"><?= formatCurrency($avgTicket) ?> ج.م</strong>
            </div>
            <div class="erp-micro-stat" id="monthStatMicro">
                <span>مبيعات الشهر الحالي</span>
                <strong class="sales-sensitive-val" style="color:#0f172a;"><?= formatCurrency($summary['month_total'] ?? 0) ?> ج.م</strong>
            </div>
            <div class="erp-micro-stat" id="yearStatMicro">
                <span>المبيعات السنوية</span>
                <strong class="sales-sensitive-val" style="color:#0f172a;"><?= formatCurrency($summary['year_total'] ?? 0) ?> ج.م</strong>
            </div>
        </div>
    </div>

    <!-- BENTO 2: TREASURY & VAULT (Span 5) -->
    <div class="erp-bento-card col-span-5" style="display:flex; flex-direction:column; justify-content:space-between;">
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <div style="width:38px; height:38px; border-radius:10px; background:#eff6ff; display:flex; align-items:center; justify-content:center; color:#2563eb;">
                        <?= Icon::get('vault', ['size' => 20, 'strokeWidth' => '2']) ?>
                    </div>
                    <div>
                        <div style="font-size:14px; font-weight:800; color:#0f172a;">الخزينة المركزية (الدرج)</div>
                        <div style="font-size:11px; color:#64748b;">النقدية الفعلية المتوفرة حالياً</div>
                    </div>
                </div>
                <span class="erp-badge erp-badge-success">
                    <span class="erp-status-beacon" style="width:6px; height:6px;"></span> متزنة محاسبياً
                </span>
            </div>

            <div style="margin:16px 0;">
                <div style="font-size:32px; font-weight:900; color:#0f172a; letter-spacing:-0.5px; direction:ltr; text-align:right;">
                    <?= formatCurrency($safeBalance) ?> <span style="font-size:18px; font-weight:700; color:#2563eb;">ج.م</span>
                </div>
            </div>

            <!-- Inflows & Outflows today -->
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:10px;">
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; padding:10px 12px; border-radius:10px;">
                    <div style="font-size:11px; color:#15803d; font-weight:700; display:flex; align-items:center; gap:4px;">
                        <?= Icon::get('arrow-down', ['size' => 12, 'strokeWidth' => '2.5']) ?> المقبوضات لليوم:
                    </div>
                    <div style="font-size:15px; font-weight:800; color:#16a34a; margin-top:4px; direction:ltr; text-align:right;">
                        +<?= formatCurrency($safeTodayIn) ?> ج.م
                    </div>
                </div>
                <div style="background:#fef2f2; border:1px solid #fecaca; padding:10px 12px; border-radius:10px;">
                    <div style="font-size:11px; color:#b91c1c; font-weight:700; display:flex; align-items:center; gap:4px;">
                        <?= Icon::get('arrow-up', ['size' => 12, 'strokeWidth' => '2.5']) ?> المدفوعات لليوم:
                    </div>
                    <div style="font-size:15px; font-weight:800; color:#dc2626; margin-top:4px; direction:ltr; text-align:right;">
                        -<?= formatCurrency($safeTodayOut) ?> ج.م
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex; gap:10px; margin-top:18px;">
            <a href="?page=safe" class="btn btn-outline" style="flex:1; padding:10px 12px; justify-content:center; font-size:12px;">
                <?= Icon::get('vault', ['size' => 14, 'strokeWidth' => '2']) ?>
                <span>دفتر حركات الخزينة</span>
            </a>
            <a href="?page=reports&action=financial" class="btn btn-outline" style="flex:1; padding:10px 12px; justify-content:center; font-size:12px; background:#eff6ff !important; border-color:#bfdbfe !important; color:#1d4ed8 !important;">
                <?= Icon::get('chart', ['size' => 14, 'strokeWidth' => '2']) ?>
                <span>تقرير الأرباح النقدية</span>
            </a>
        </div>
    </div>

    <!-- BENTO 3: WAREHOUSE VALUATION & CATALOG (Span 4) -->
    <div class="erp-bento-card col-span-4" style="display:flex; flex-direction:column; justify-content:space-between;">
        <div>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:14px;">
                <div style="width:38px; height:38px; border-radius:10px; background:#eff6ff; display:flex; align-items:center; justify-content:center; color:#2563eb;">
                    <?= Icon::get('inventory', ['size' => 20, 'strokeWidth' => '2']) ?>
                </div>
                <div>
                    <div style="font-size:14px; font-weight:800; color:#0f172a;">رأس مال المخزون بالتكلفة</div>
                    <div style="font-size:11px; color:#64748b;">القيمة الإجمالية للأدوية المتاحة</div>
                </div>
            </div>

            <div style="margin:16px 0;">
                <div style="font-size:28px; font-weight:900; color:#1e40af; letter-spacing:-0.5px; direction:ltr; text-align:right;">
                    <?= formatCurrency($inventorySummary['total_value'] ?? 0) ?> <span style="font-size:16px; font-weight:700; color:#64748b;">ج.م</span>
                </div>
                <div style="font-size:12px; color:#64748b; margin-top:4px;">
                    رأس المال المقيد على أرفف المستودع الطبي
                </div>
            </div>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:12px; display:flex; justify-content:space-between; align-items:center; margin-top:12px;">
                <div>
                    <div style="font-size:11px; color:#64748b; font-weight:600;">الأصناف المسجلة</div>
                    <div style="font-size:16px; font-weight:800; color:#0f172a;"><?= $inventorySummary['total_products'] ?? 0 ?> صنف دواء</div>
                </div>
                <div style="text-align:left;">
                    <div style="font-size:11px; color:#64748b; font-weight:600;">أصناف أوشكت على النفاد</div>
                    <div style="font-size:16px; font-weight:800; color:#dc2626;"><?= $inventorySummary['low_stock_count'] ?? 0 ?> صنف</div>
                </div>
            </div>
        </div>

        <div style="margin-top:16px;">
            <a href="?page=inventory" style="display:flex; justify-content:space-between; align-items:center; font-size:12.5px; font-weight:700; color:#2563eb; text-decoration:none;">
                <span>تقرير الجرد وكارت الصنف التفصيلي</span>
                <span><?= Icon::get('arrow-left', ['size' => 14, 'strokeWidth' => '2']) ?></span>
            </a>
        </div>
    </div>

    <!-- BENTO 4: WHOLESALE OPERATIONS LAUNCHPAD (Span 8) -->
    <div class="erp-bento-card col-span-8">
        <div style="margin-bottom:16px; display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h3 style="margin:0; font-size:15px; font-weight:800; color:#0f172a;">لوحة أوامر المبيعات والمستودع</h3>
                <p style="margin:2px 0 0 0; font-size:12px; color:#64748b;">الوصول المباشر للعمليات والتحركات اليومية</p>
            </div>
        </div>

        <div class="erp-launchpad-grid">
            <!-- Launchpad Item 1 -->
            <a href="?page=pos" class="erp-launch-tile">
                <div class="erp-launch-icon" style="background:#eff6ff; color:#2563eb;">
                    <?= Icon::get('pos', ['size' => 20, 'strokeWidth' => '2']) ?>
                </div>
                <strong>شاشة الكاشير والبيع السريع</strong>
                <span>مسح الباركود، بيع علب وكراتين، وطباعة الإيصال المباشر</span>
            </a>

            <!-- Launchpad Item 2 -->
            <a href="?page=sales" class="erp-launch-tile">
                <div class="erp-launch-icon" style="background:#f0fdf4; color:#16a34a;">
                    <?= Icon::get('receipt', ['size' => 20, 'strokeWidth' => '2']) ?>
                </div>
                <strong>سجل فواتير المبيعات والآجل</strong>
                <span>فواتير العملاء، متابعة حسابات الصيدليات والمزارع، والمطبوعات</span>
            </a>

            <!-- Launchpad Item 3 -->
            <a href="?page=purchases&action=create" class="erp-launch-tile">
                <div class="erp-launch-icon" style="background:#fffbeb; color:#d97706;">
                    <?= Icon::get('truck', ['size' => 20, 'strokeWidth' => '2']) ?>
                </div>
                <strong>استلام شحنة بضاعة (مشتريات)</strong>
                <span>إدخال فواتير شركات الأدوية، بونص الشراء، وتحديث التكلفة</span>
            </a>

            <!-- Launchpad Item 4 -->
            <a href="?page=inventory" class="erp-launch-tile">
                <div class="erp-launch-icon" style="background:#f0f9ff; color:#0284c7;">
                    <?= Icon::get('scale', ['size' => 20, 'strokeWidth' => '2']) ?>
                </div>
                <strong>الجرد الفعلي وكارت الصنف</strong>
                <span>مطابقة أرصدة الرف مع السيستم وتسوية العجز والزيادة</span>
            </a>
        </div>
    </div>

    <!-- BENTO 5: RECENT WHOLESALE ORDERS STREAM (Span 7) -->
    <div class="erp-bento-card col-span-7">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="color:#2563eb; display:flex; align-items:center;"><?= Icon::get('receipt', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                <h3 style="margin:0; font-size:15px; font-weight:800; color:#0f172a;">أحدث فواتير المبيعات الصادرة</h3>
            </div>
            <a href="?page=sales" style="font-size:12px; font-weight:700; color:#2563eb; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                <span>عرض الكل (<?= count($recentSales) ?>)</span>
                <span><?= Icon::get('arrow-left', ['size' => 12, 'strokeWidth' => '2']) ?></span>
            </a>
        </div>

        <?php if (!empty($recentSales)): ?>
        <div class="erp-table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>الفاتورة</th>
                        <th>التوقيت</th>
                        <th>حالة الدفع</th>
                        <th>الإجمالي</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSales as $s): 
                        $statusClass = 'erp-badge-success';
                        $statusText = 'مدفوعة نقداً';
                        if (($s['payment_status'] ?? '') === 'credit') {
                            $statusClass = 'erp-badge-danger';
                            $statusText = 'آجل (شِكّ)';
                        } elseif (($s['payment_status'] ?? '') === 'partial') {
                            $statusClass = 'erp-badge-warning';
                            $statusText = 'دفع جزئي';
                        }
                    ?>
                    <tr>
                        <td style="font-weight:800; color:#0f172a;">
                            #<?= $s['sale_number'] ?? $s['id'] ?>
                        </td>
                        <td style="font-size:12px; color:#64748b; direction:ltr; text-align:right;">
                            <?= date('H:i - Y/m/d', strtotime($s['datetime'])) ?>
                        </td>
                        <td>
                            <span class="erp-badge <?= $statusClass ?>">
                                <?= $statusText ?>
                            </span>
                        </td>
                        <td style="font-weight:800; color:#1e40af; direction:ltr; text-align:right;">
                            <?= formatCurrency($s['total']) ?> ج.م
                        </td>
                        <td>
                            <a href="?page=sales&action=view&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline" style="font-size:11.5px; padding:5px 12px;">
                                <?= Icon::get('file-text', ['size' => 13, 'strokeWidth' => '2']) ?>
                                <span>عرض الفاتورة</span>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding:30px; text-align:center; color:#64748b;">
            لا توجد فواتير مبيعات مسجلة حتى الآن
        </div>
        <?php endif; ?>
    </div>

    <!-- BENTO 6: CRITICAL INVENTORY RADAR (Span 5) -->
    <div class="erp-bento-card col-span-5">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="color:#dc2626; display:flex; align-items:center;"><?= Icon::get('alert-triangle', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                <h3 style="margin:0; font-size:15px; font-weight:800; color:#0f172a;">رادار النواقص والأصناف الحرجة</h3>
            </div>
            <span class="erp-badge erp-badge-warning"><?= count($lowStock) ?> نواقص</span>
        </div>

        <?php if (!empty($lowStock)): ?>
        <div style="display:flex; flex-direction:column; gap:10px;">
            <?php foreach (array_slice($lowStock, 0, 4) as $item): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 12px; border-radius:10px; background:#f8fafc; border:1px solid #e2e8f0;">
                <div>
                    <div style="font-size:13px; font-weight:700; color:#0f172a;">
                        <?= htmlspecialchars($item['name']) ?>
                    </div>
                    <div style="font-size:11px; color:#64748b; margin-top:2px;">
                        حد الأمان: <?= $item['min_stock'] ?> قطعة
                    </div>
                </div>

                <div style="text-align:left;">
                    <span class="erp-badge erp-badge-danger" style="direction:ltr;">
                        <?= $item['stock_quantity'] ?> متبقي
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="margin-top:14px; text-align:center;">
            <a href="?page=purchases&action=create" class="btn btn-sm btn-primary" style="text-decoration:none; display:inline-flex; width:100%; justify-content:center;">
                <?= Icon::get('plus', ['size' => 14, 'strokeWidth' => '2.5']) ?>
                <span>إنشاء أمر شراء نواقص المخزن من المورد</span>
            </a>
        </div>
        <?php else: ?>
        <div style="padding:40px 20px; text-align:center; color:#16a34a; font-weight:700; display:flex; align-items:center; justify-content:center; gap:8px;">
            <?= Icon::get('check-circle', ['size' => 20, 'strokeWidth' => '2']) ?>
            <span>جميع مستويات المخزون في المعدل الآمن الممتاز</span>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- ==========================================================================
     IN-DASHBOARD INSTANT DRUG SEARCH WIDGET
     ========================================================================== -->
<div style="margin-top:24px;">
    <div class="erp-bento-card col-span-12" style="background:#ffffff; border:1px solid #bfdbfe;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:36px; height:36px; border-radius:8px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center;">
                    <?= Icon::get('search', ['size' => 18, 'strokeWidth' => '2']) ?>
                </div>
                <div>
                    <h4 style="margin:0; font-size:14.5px; font-weight:800; color:#0f172a;">استعلام فوري عن رصيد وأسعار دواء في المستودع</h4>
                    <p style="margin:2px 0 0 0; font-size:11.5px; color:#64748b;">اكتب اسم الدواء أو الباركود للاستعلام اللحظي عن رصيده وسعر بيع الجملة والكرتونة</p>
                </div>
            </div>
            <div style="position:relative; width:340px;">
                <input type="text" id="dashDrugQuickSearch" class="erp-command-input" 
                       placeholder="اكتب اسم الدواء للاستعلام اللحظي..." 
                       oninput="handleDashboardDrugSearch(this.value)">
            </div>
        </div>

        <div id="dashSearchResultsContainer" style="display:none; padding-top:14px; border-top:1px solid #e2e8f0;">
            <!-- Dynamic search results render here -->
        </div>
    </div>
</div>

<script>
// Dashboard Instant Search Handler
let drugSearchTimer = null;
async function handleDashboardDrugSearch(query) {
    clearTimeout(drugSearchTimer);
    const container = document.getElementById('dashSearchResultsContainer');
    
    if (!query || query.trim().length < 2) {
        container.style.display = 'none';
        container.innerHTML = '';
        return;
    }

    drugSearchTimer = setTimeout(async () => {
        try {
            const res = await fetch(`?page=products&action=search&q=${encodeURIComponent(query)}`);
            const data = await res.json();
            
            if (data.success && data.data && data.data.length > 0) {
                container.style.display = 'block';
                let html = `
                    <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap:12px;">
                `;
                data.data.forEach(p => {
                    const isLow = parseFloat(p.stock_quantity) <= parseFloat(p.min_stock || 0);
                    html += `
                        <div style="padding:14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px;">
                            <div style="font-weight:800; color:#0f172a; font-size:13.5px; margin-bottom:6px;">${p.name}</div>
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin:4px 0;">
                                <span style="color:#64748b;">المخزون المتاح:</span>
                                <strong style="color:${isLow ? '#dc2626' : '#16a34a'}; font-weight:800;">${p.stock_quantity} قطعة</strong>
                            </div>
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin:4px 0;">
                                <span style="color:#64748b;">سعر القطعة:</span>
                                <strong style="color:#0f172a;">${parseFloat(p.sale_price_unit).toFixed(2)} ج.م</strong>
                            </div>
                            ${p.pack_sale_price ? `
                            <div style="display:flex; justify-content:space-between; font-size:12px; margin:4px 0;">
                                <span style="color:#64748b;">سعر الكرتونة:</span>
                                <strong style="color:#2563eb;">${parseFloat(p.pack_sale_price).toFixed(2)} ج.م</strong>
                            </div>` : ''}
                        </div>
                    `;
                });
                html += `</div>`;
                container.innerHTML = html;
            } else {
                container.style.display = 'block';
                container.innerHTML = '<div style="color:#64748b; text-align:center; padding:12px;">لم يتم العثور على أدوية مطابقة</div>';
            }
        } catch(e) {
            console.error(e);
        }
    }, 250);
}

// Eye Icons for JS Toggle
const erpEyeOffSvg = '<svg class="erp-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
const erpEyeSvg = '<svg class="erp-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';

// Sales Visibility Masking Logic
function toggleSalesVisibility(btn) {
    let isHidden = localStorage.getItem('erp_sales_hidden') === '1';
    let newState = !isHidden;
    
    localStorage.setItem('erp_sales_hidden', newState ? '1' : '0');
    applySalesVisibility(newState);
    
    if (btn) {
        btn.innerHTML = newState ? (erpEyeSvg + ' <span>إظهار المبيعات</span>') : (erpEyeOffSvg + ' <span>إخفاء المبيعات</span>');
    }
}

function applySalesVisibility(hidden) {
    const sensitiveElements = document.querySelectorAll('.sales-sensitive-val');
    sensitiveElements.forEach(el => {
        if (hidden) {
            el.setAttribute('data-real-val', el.innerHTML);
            el.innerHTML = '•••••• <span style="font-size:14px;">ج.م</span>';
        } else {
            const real = el.getAttribute('data-real-val');
            if (real) el.innerHTML = real;
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const isHidden = localStorage.getItem('erp_sales_hidden') === '1';
    if (isHidden) {
        applySalesVisibility(true);
        const btn = document.getElementById('globalSalesToggleBtn');
        if (btn) btn.innerHTML = erpEyeSvg + ' <span>إظهار المبيعات</span>';
    }
});
</script>
