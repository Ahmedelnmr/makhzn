<!-- Reports Dashboard -->
<div class="page-header">
    <div>
        <h1 style="display:flex; align-items:center; gap:10px;"><?= Icon::get('chart', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> التقارير</h1>
        <p class="subtitle">تقارير المبيعات والمخزون</p>
    </div>
</div>

<!-- Report Type Tabs -->
<div class="card" style="padding:12px 16px;">
    <div class="btn-group">
        <button class="btn btn-primary" onclick="loadReport('daily')"><?= Icon::get('calendar', ['size' => 15]) ?> يومي</button>
        <button class="btn btn-outline" onclick="loadReport('weekly')"><?= Icon::get('calendar', ['size' => 15]) ?> أسبوعي</button>
        <button class="btn btn-outline" onclick="loadReport('monthly')"><?= Icon::get('calendar', ['size' => 15]) ?> شهري</button>
        <button class="btn btn-outline" onclick="loadReport('yearly')"><?= Icon::get('calendar', ['size' => 15]) ?> سنوي</button>
        <button class="btn btn-outline" onclick="loadReport('topProducts')"><?= Icon::get('arrow-up', ['size' => 15]) ?> الأكثر مبيعاً</button>
        <button class="btn btn-outline" onclick="loadReport('leastProducts')"><?= Icon::get('arrow-down', ['size' => 15]) ?> الأقل مبيعاً</button>
        <button class="btn btn-outline" onclick="loadReport('lowStock')"><?= Icon::get('alert-triangle', ['size' => 15]) ?> المخزون المنخفض</button>
        <button class="btn btn-outline" onclick="loadReport('suppliers')"><?= Icon::get('factory', ['size' => 15]) ?> المشتريات حسب المورد</button>
        <button class="btn btn-outline" onclick="loadReport('financial')"><?= Icon::get('wallet', ['size' => 15]) ?> الأرباح والمصروفات</button>
    </div>
</div>

<script>
function loadRangeReport() {
    const from = document.getElementById('reportDateFrom').value;
    const to = document.getElementById('reportDateTo').value;
    
    if (!from || !to) {
        alert('الرجاء اختيار الفترة الزمنية');
        return;
    }
    
    if (currentReport === 'financial') {
        loadReport('financial');
    }
}
</script>

<!-- Date Range Picker (for range reports) -->
<div class="card" id="dateRangeCard" style="padding:14px 20px;display:none;">
    <div class="d-flex align-center gap-2">
        <label class="text-muted">من:</label>
        <input type="date" id="reportDateFrom" class="form-control" style="width:160px;">
        <label class="text-muted">إلى:</label>
        <input type="date" id="reportDateTo" class="form-control" style="width:160px;">
        <button class="btn btn-primary btn-sm" onclick="loadRangeReport()">عرض</button>
    </div>
</div>

<!-- Report Content Area -->
<div class="card" id="reportContent">
    <div style="padding:40px; text-align:center;">
        <div class="spinner"></div>
        <p style="margin-top:10px; font-weight:bold;">جاري تحميل التقرير...</p>
    </div>
</div>

<script>
const ICONS = {
    calendar: '<?= addslashes(Icon::get('calendar', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;'])) ?>',
    cash: '<?= addslashes(Icon::get('wallet', ['size' => 22, 'strokeWidth' => '2'])) ?>',
    receipt: '<?= addslashes(Icon::get('receipt', ['size' => 22, 'strokeWidth' => '2'])) ?>',
    tag: '<?= addslashes(Icon::get('tag', ['size' => 22, 'strokeWidth' => '2'])) ?>',
    trendingDown: '<?= addslashes(Icon::get('arrow-down', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;'])) ?>',
    alert: '<?= addslashes(Icon::get('alert-triangle', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;'])) ?>',
    factory: '<?= addslashes(Icon::get('factory', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;'])) ?>',
    vault: '<?= addslashes(Icon::get('vault', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;'])) ?>',
    cart: '<?= addslashes(Icon::get('cart', ['size' => 22, 'strokeWidth' => '2'])) ?>',
    box: '<?= addslashes(Icon::get('inventory', ['size' => 22, 'strokeWidth' => '2'])) ?>',
    expense: '<?= addslashes(Icon::get('arrow-up', ['size' => 22, 'strokeWidth' => '2'])) ?>',
    award: '<?= addslashes(Icon::get('award', ['size' => 22, 'strokeWidth' => '2'])) ?>',
    error: '<?= addslashes(Icon::get('alert-triangle', ['size' => 36, 'strokeWidth' => '2', 'style' => 'color:#ef4444;'])) ?>'
};

// API Request Helper (inlined)
async function apiRequest(url, options = {}) {
    try {
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };


        const finalOptions = Object.assign({}, defaultOptions, options);
        if (options.body && typeof options.body === 'object') {
            finalOptions.body = JSON.stringify(options.body);
        }

        const response = await fetch(url, finalOptions);
        
        if (!response.ok) {
            throw new Error('HTTP Error ' + response.status);
        }

        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, message: 'خطأ في الاتصال: ' + error.message };
    }
}

let currentReport = '';

function getLocalDate(d) {
    if (!d) d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
}

async function loadReport(type) {
    currentReport = type;
    const content = document.getElementById('reportContent');
    const dateCard = document.getElementById('dateRangeCard');
    content.innerHTML = '<div class="spinner"></div>';

    // Update active button (only if event exists)
    document.querySelectorAll('.btn-group .btn').forEach(b => {
        b.className = b.className.replace('btn-primary', 'btn-outline');
    });
    
    // Find and activate the button for this report type
    const buttons = document.querySelectorAll('.btn-group .btn');
    const buttonTexts = ['يومي', 'أسبوعي', 'شهري', 'سنوي', 'الأكثر', 'الأقل', 'المخزون', 'المشتريات', 'الأرباح'];
    const reportTypes = ['daily', 'weekly', 'monthly', 'yearly', 'topProducts', 'leastProducts', 'lowStock', 'suppliers', 'financial'];
    const index = reportTypes.indexOf(type);
    if (index >= 0 && buttons[index]) {
        buttons[index].className = buttons[index].className.replace('btn-outline', 'btn-primary');
    }

    try {
        let url = '';
        switch (type) {
            case 'daily':
                dateCard.style.display = 'none';
                url = '?page=reports&action=daily&date=' + getLocalDate();
                const dailyRes = await apiRequest(url);
                if (dailyRes.success) {
                    renderDailyReport(dailyRes.data);
                } else {
                    throw new Error(dailyRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'weekly':
                dateCard.style.display = 'none';
                let wd = new Date(); wd.setDate(wd.getDate() - 7);
                const weekFrom = getLocalDate(wd);
                const weekTo = getLocalDate();
                url = `?page=reports&action=range&from=${weekFrom}&to=${weekTo}`;
                const weeklyRes = await apiRequest(url);
                if (weeklyRes.success) {
                    renderRangeReport(weeklyRes.data, 'التقرير الأسبوعي');
                } else {
                    throw new Error(weeklyRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'monthly':
                dateCard.style.display = 'none';
                let md = new Date();
                const monthFrom = md.getFullYear() + '-' + String(md.getMonth()+1).padStart(2,'0') + '-01';
                const monthTo = getLocalDate();
                url = `?page=reports&action=range&from=${monthFrom}&to=${monthTo}`;
                const monthlyRes = await apiRequest(url);
                if (monthlyRes.success) {
                    renderRangeReport(monthlyRes.data, 'التقرير الشهري');
                } else {
                    throw new Error(monthlyRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'yearly':
                dateCard.style.display = 'none';
                const yearFrom = new Date().getFullYear() + '-01-01';
                const yearTo = getLocalDate();
                url = `?page=reports&action=range&from=${yearFrom}&to=${yearTo}`;
                const yearlyRes = await apiRequest(url);
                if (yearlyRes.success) {
                    renderRangeReport(yearlyRes.data, 'التقرير السنوي');
                } else {
                    throw new Error(yearlyRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'topProducts':
                dateCard.style.display = 'none';
                const topRes = await apiRequest('?page=reports&action=topProducts');
                if (topRes.success) {
                    renderProductReport(topRes.data, `${ICONS.award} الأكثر مبيعاً`);
                } else {
                    throw new Error(topRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'leastProducts':
                dateCard.style.display = 'none';
                const leastRes = await apiRequest('?page=reports&action=leastProducts');
                if (leastRes.success) {
                    renderLeastReport(leastRes.data);
                } else {
                    throw new Error(leastRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'lowStock':
                dateCard.style.display = 'none';
                const lowRes = await apiRequest('?page=reports&action=lowStock');
                if (lowRes.success) {
                    renderLowStockReport(lowRes.data);
                } else {
                    throw new Error(lowRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'suppliers':
                dateCard.style.display = 'none';
                const supRes = await apiRequest('?page=reports&action=supplierPurchases');
                if (supRes.success) {
                    renderSupplierReport(supRes.data);
                } else {
                    throw new Error(supRes.message || 'فشل تحميل التقرير');
                }
                break;

            case 'financial':
                dateCard.style.display = 'flex';
                // Use input values if set, otherwise default to current month (local time)
                let fmd = new Date();
                const fmFrom = fmd.getFullYear() + '-' + String(fmd.getMonth()+1).padStart(2,'0') + '-01';
                const fmTo = getLocalDate();
                const finFrom = document.getElementById('reportDateFrom').value || fmFrom;
                const finTo = document.getElementById('reportDateTo').value || fmTo;
                
                // Set inputs if empty
                if (!document.getElementById('reportDateFrom').value) {
                    document.getElementById('reportDateFrom').value = finFrom;
                    document.getElementById('reportDateTo').value = finTo;
                }

                url = `?page=reports&action=financial&from=${finFrom}&to=${finTo}`;
                const finRes = await apiRequest(url);
                if (finRes.success) {
                    renderFinancialReport(finRes.data);
                } else {
                    throw new Error(finRes.message || 'فشل تحميل التقرير');
                }
                break;

        }
    } catch (error) {
        console.error('Report Error:', error);
        content.innerHTML = `
            <div class="empty-state">
                <div class="icon">${ICONS.error}</div>
                <p style="color:#ef4444; font-weight:bold;">حدث خطأ أثناء تحميل التقرير</p>
                <p class="text-muted">${error.message || 'حاول مرة أخرى'}</p>
            </div>
        `;
    }
}

function renderDailyReport(data) {
    const content = document.getElementById('reportContent');
    const s = data.summary;
    content.innerHTML = `
        <div class="card-header"><h3>${ICONS.calendar} تقرير يومي - ${data.date}</h3></div>
        <div class="stats-grid" style="margin-bottom:16px;">
            <div class="stat-card"><div class="stat-icon green">${ICONS.cash}</div><div class="stat-info"><h4>${parseFloat(s.total).toFixed(2)}</h4><p>إجمالي المبيعات</p></div></div>
            <div class="stat-card"><div class="stat-icon blue">${ICONS.receipt}</div><div class="stat-info"><h4>${s.count}</h4><p>عدد الفواتير</p></div></div>
            <div class="stat-card"><div class="stat-icon orange">${ICONS.tag}</div><div class="stat-info"><h4>${parseFloat(s.discount || 0).toFixed(2)}</h4><p>إجمالي الخصومات</p></div></div>
        </div>
        ${data.sales.length ? `
        <div class="table-wrapper">
            <table>
                <thead><tr><th>#</th><th>الوقت</th><th>عدد الأصناف</th><th>الدفع</th><th>الإجمالي</th></tr></thead>
                <tbody>
                    ${data.sales.map(s => `
                        <tr>
                            <td>#${s.sale_number || s.id}</td>
                            <td class="fs-sm">${s.datetime}</td>
                            <td>${s.item_count}</td>
                            <td><span class="badge badge-success">${s.payment_method === 'cash' ? 'نقدي' : s.payment_method}</span></td>
                            <td class="fw-bold text-accent">${parseFloat(s.total).toFixed(2)}</td>
                        </tr>`).join('')}
                </tbody>
            </table>
        </div>` : '<div class="empty-state"><p>لا توجد مبيعات في هذا اليوم</p></div>'}
    `;
}

function renderRangeReport(data, title) {
    const content = document.getElementById('reportContent');
    const t = data.totals;
    content.innerHTML = `
        <div class="card-header"><h3>${title}</h3></div>
        <div class="stats-grid" style="margin-bottom:16px;">
            <div class="stat-card"><div class="stat-icon green">${ICONS.cash}</div><div class="stat-info"><h4>${parseFloat(t.total).toFixed(2)}</h4><p>إجمالي المبيعات</p></div></div>
            <div class="stat-card"><div class="stat-icon blue">${ICONS.receipt}</div><div class="stat-info"><h4>${t.count}</h4><p>عدد الفواتير</p></div></div>
        </div>
        ${data.daily.length ? `
        <div class="table-wrapper">
            <table>
                <thead><tr><th>التاريخ</th><th>عدد الفواتير</th><th>الإجمالي</th></tr></thead>
                <tbody>
                    ${data.daily.map(d => `
                        <tr>
                            <td class="fw-bold">${d.sale_date}</td>
                            <td>${d.count}</td>
                            <td class="fw-bold text-accent">${parseFloat(d.total).toFixed(2)}</td>
                        </tr>`).join('')}
                </tbody>
            </table>
        </div>` : '<div class="empty-state"><p>لا توجد بيانات</p></div>'}
    `;
}

function renderProductReport(data, title) {
    const content = document.getElementById('reportContent');
    content.innerHTML = `
        <div class="card-header"><h3>${title}</h3></div>
        ${data.length ? `
        <div class="table-wrapper">
            <table>
                <thead><tr><th>#</th><th>المنتج</th><th>الكمية المباعة</th><th>عدد الفواتير</th><th>إجمالي الإيرادات</th></tr></thead>
                <tbody>
                    ${data.map((p, i) => `
                        <tr>
                            <td>${i + 1}</td>
                            <td class="fw-bold">${p.product_name}</td>
                            <td>${parseFloat(p.total_qty).toFixed(2)}</td>
                            <td>${p.sale_count}</td>
                            <td class="fw-bold text-accent">${parseFloat(p.total_revenue).toFixed(2)}</td>
                        </tr>`).join('')}
                </tbody>
            </table>
        </div>` : '<div class="empty-state"><p>لا توجد بيانات</p></div>'}
    `;
}

function renderLeastReport(data) {
    const content = document.getElementById('reportContent');
    content.innerHTML = `
        <div class="card-header"><h3>${ICONS.trendingDown} الأقل مبيعاً</h3></div>
        ${data.length ? `
        <div class="table-wrapper">
            <table>
                <thead><tr><th>#</th><th>المنتج</th><th>المخزون</th><th>إجمالي المبيعات</th></tr></thead>
                <tbody>
                    ${data.map((p, i) => `
                        <tr>
                            <td>${i + 1}</td>
                            <td class="fw-bold">${p.name}</td>
                            <td>${parseFloat(p.stock_quantity).toFixed(2)}</td>
                            <td class="text-warning">${parseFloat(p.total_sold).toFixed(2)}</td>
                        </tr>`).join('')}
                </tbody>
            </table>
        </div>` : '<div class="empty-state"><p>لا توجد بيانات</p></div>'}
    `;
}

function renderLowStockReport(data) {
    const content = document.getElementById('reportContent');
    content.innerHTML = `
        <div class="card-header"><h3>${ICONS.alert} المخزون المنخفض (${data.length})</h3></div>
        ${data.length ? `
        <div class="table-wrapper">
            <table>
                <thead><tr><th>المنتج</th><th>النوع</th><th>المخزون</th><th>الحد الأدنى</th><th>القسم</th></tr></thead>
                <tbody>
                    ${data.map(p => `
                        <tr>
                            <td class="fw-bold">${p.name}</td>
                            <td><span class="badge badge-info">${p.type}</span></td>
                            <td><span class="badge badge-danger">${p.stock_quantity}</span></td>
                            <td>${p.min_stock}</td>
                            <td class="text-muted">${p.category || '—'}</td>
                        </tr>`).join('')}
                </tbody>
            </table>
        </div>` : '<div class="empty-state"><p>لا توجد بيانات</p></div>'}
    `;
}

function renderSupplierReport(data) {
    const content = document.getElementById('reportContent');
    content.innerHTML = `
        <div class="card-header"><h3>${ICONS.factory} المشتريات حسب المورد</h3></div>
        ${data.length ? `
        <div class="table-wrapper">
            <table>
                <thead><tr><th>المورد</th><th>عدد الفواتير</th><th>إجمالي المشتريات</th></tr></thead>
                <tbody>
                    ${data.map(s => `
                        <tr>
                            <td class="fw-bold">${s.name}</td>
                            <td>${s.invoice_count}</td>
                            <td class="fw-bold text-accent">${parseFloat(s.total).toFixed(2)}</td>
                        </tr>`).join('')}
                </tbody>
            </table>
        </div>` : '<div class="empty-state"><p>لا توجد بيانات</p></div>'}
    `;
}


// Load daily report by default


function renderFinancialReport(data) {
    const content = document.getElementById('reportContent');
    const t = data.totals;
    const b = t.breakdown;
    const profitClass = t.simple_profit >= 0 ? 'text-success' : 'text-danger';
    
    content.innerHTML = `
        <div class="card-header"><h3>${ICONS.vault} تقرير الأرباح وحركة الخزنة (مبسط)</h3></div>
        
        <h4 style="margin-top:20px; color:#2c3e50; border-bottom:2px solid #eee; padding-bottom:10px;">القسم الأول: التجارة والربح</h4>
        <div class="stats-grid" style="margin-bottom:16px; grid-template-columns: repeat(4, 1fr);">
            <div class="stat-card">
                <div class="stat-icon blue">${ICONS.cart}</div>
                <div class="stat-info">
                    <h4 class="text-primary" style="direction:ltr">${parseFloat(t.total_sales).toFixed(2)}</h4>
                    <p>إجمالي المبيعات</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">${ICONS.box}</div>
                <div class="stat-info">
                    <h4 class="text-danger" style="direction:ltr">${parseFloat(t.total_purchases).toFixed(2)}</h4>
                    <p>إجمالي المشتريات</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">${ICONS.expense}</div>
                <div class="stat-info">
                    <h4 class="text-warning" style="direction:ltr">${parseFloat(t.expenses_for_profit).toFixed(2)}</h4>
                    <p>المصروفات والرواتب</p>
                </div>
            </div>
            <div class="stat-card" style="background: ${t.simple_profit >= 0 ? '#f0fdf4' : '#fef2f2'}; border:2px solid ${t.simple_profit >= 0 ? '#16a34a' : '#dc2626'};">
                <div class="stat-icon green">${ICONS.award}</div>
                <div class="stat-info">
                    <h4 class="${profitClass}" style="direction:ltr; font-size:24px; font-weight:bold;">${parseFloat(t.simple_profit).toFixed(2)}</h4>
                    <p style="font-weight:bold; color:#16a34a;">الربح الفعلي</p>
                </div>
            </div>
        </div>
        <p style="text-align:left; font-size:13px; color:#666; margin-top:-10px; margin-bottom:30px; font-weight:bold;">معادلة الربح = المبيعات - المشتريات - (المصروفات والرواتب)</p>

        <h4 style="margin-top:20px; color:#2c3e50; border-bottom:2px solid #eee; padding-bottom:10px;">القسم الثاني: حركة الخزنة الفردية (الدرج)</h4>
        <div class="stats-grid" style="margin-bottom:16px; grid-template-columns: 1fr 1fr;">
            <div class="stat-card" style="background:#f0f9ff; border:1px solid #bae6fd;">
                <div class="stat-info">
                    <h4 class="text-primary" style="font-size:24px; direction:ltr;">${parseFloat(t.safe_cash_in).toFixed(2)}</h4>
                    <p style="color:#0369a1; font-weight:bold;">إجمالي الداخل للخزنة (إيداعات + مبيعات نقدية)</p>
                </div>
            </div>
            <div class="stat-card" style="background:#fef2f2; border:1px solid #fecaca;">
                <div class="stat-info">
                    <h4 class="text-danger" style="font-size:24px; direction:ltr;">${parseFloat(t.safe_cash_out).toFixed(2)}</h4>
                    <p style="color:#b91c1c; font-weight:bold;">إجمالي الخارج من الخزنة (مدفوعات)</p>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:20px; margin-top:20px;">
            <!-- Cash In Details -->
            <div class="card" style="padding:15px; background:#fafafa; border:1px solid #ddd;">
                <h5 style="color:#0369a1; border-bottom:1px solid #ccc; padding-bottom:8px; margin-bottom:12px;">تفاصيل الداخل</h5>
                <ul style="list-style:none; padding:0; margin:0; line-height:2.5;">
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>مبيعات تم توريدها للخزنة:</span> <strong style="direction:ltr">${parseFloat(b.sale || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>إيداع شخصي/خارجي:</span> <strong style="direction:ltr">${parseFloat(b.deposit || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>استرداد مشتريات ملغاة:</span> <strong style="direction:ltr; color:green">${parseFloat(b.purchase_refund || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>رصيد افتتاحي:</span> <strong style="direction:ltr">${parseFloat(b.opening || 0).toFixed(2)}</strong></li>
                </ul>
            </div>

            <!-- Cash Out Details -->
            <div class="card" style="padding:15px; background:#fafafa; border:1px solid #ddd;">
                <h5 style="color:#b91c1c; border-bottom:1px solid #ccc; padding-bottom:8px; margin-bottom:12px;">تفاصيل الخارج</h5>
                <ul style="list-style:none; padding:0; margin:0; line-height:2.5;">
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>مشتريات مسددة من الخزنة:</span> <strong class="text-danger" style="direction:ltr">${parseFloat(b.purchase || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>مصروفات عامة:</span> <strong class="text-danger" style="direction:ltr">${parseFloat(b.expense || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>رواتب الموظفين:</span> <strong class="text-danger" style="direction:ltr">${parseFloat(b.salary || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>سلف الموظفين:</span> <strong class="text-danger" style="direction:ltr">${parseFloat(b.advance || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>مسحوبات شخصية:</span> <strong style="color:#e74c3c; direction:ltr;">${parseFloat(b.withdrawal || 0).toFixed(2)}</strong></li>
                    <li style="display:flex; justify-content:space-between; border-bottom:1px dashed #eee;"><span>استرداد مبيعات ملغاة/مرتجعة:</span> <strong style="color:#e74c3c; direction:ltr;">${parseFloat(b.refund || 0).toFixed(2)}</strong></li>
                </ul>
            </div>
        </div>
    `;
}

// Load daily report by default - executed immediately at end of body
try {
    loadReport('daily');
} catch(e) {
    console.error('Global Script Error:', e);
    document.getElementById('reportContent').innerHTML = '<div style="color:red; padding:20px; text-align:center;">حدث خطأ غير متوقع: ' + e.message + '</div>';
}
</script>
