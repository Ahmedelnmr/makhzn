<!-- Customer Profile — كشف حساب العميل -->
<div class="page-header">
    <div>
        <h1><?= Icon::get('file-text', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) ?> كشف حساب: <?= htmlspecialchars($customer['name']) ?></h1>
        <p class="subtitle">هاتف: <?= $customer['phone'] ?: 'غير محدد' ?></p>
    </div>
    <div class="btn-group">
        <button class="btn btn-primary" onclick="openPaymentModal()"><?= Icon::get('wallet', ['size' => 16, 'strokeWidth' => '2']) ?> تسجيل دفعة</button>
        <a href="?page=customers" class="btn btn-outline">← العودة</a>
    </div>
</div>

<!-- Balance Card -->
<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
    <div class="stat-card">
        <div class="stat-icon red"><?= Icon::get('wallet', ['size' => 22, 'strokeWidth' => '2']) ?></div>
        <div class="stat-info">
            <h4><?= number_format($balance, 2) ?></h4>
            <p>المستحق (الرصيد المتبقي)</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><?= Icon::get('receipt', ['size' => 22, 'strokeWidth' => '2']) ?></div>
        <div class="stat-info">
            <h4><?= count($invoices) ?></h4>
            <p>إجمالي الفواتير</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><?= Icon::get('wallet', ['size' => 22, 'strokeWidth' => '2']) ?></div>
        <div class="stat-info">
            <h4><?= count($payments) ?></h4>
            <p>عدد الدفعات</p>
        </div>
    </div>
</div>

<!-- Invoices Table -->
<div class="card">
    <div class="card-header">
        <h3><?= Icon::get('receipt', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;']) ?> الفواتير</h3>
    </div>
    <?php if (!empty($invoices)): ?>
    <div class="table-wrapper">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>التاريخ</th>
                    <th>الإجمالي</th>
                    <th>المدفوع وقت البيع</th>
                    <th>مدفوعات لاحقة</th>
                    <th>المتبقي</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $inv): ?>
                <?php
                    $total = floatval($inv['total']);
                    $initialPaid = floatval($inv['initial_paid']);
                    $laterPaid = floatval($inv['later_paid']);
                    $totalPaid = $initialPaid + $laterPaid;
                    $remaining = max(0, $total - $totalPaid);
                    $status = $inv['payment_status'] ?? 'paid';
                ?>
                <tr>
                    <td data-label="رقم">#<?= $inv['sale_number'] ?? $inv['id'] ?></td>
                    <td data-label="التاريخ"><?= $inv['datetime'] ?></td>
                    <td data-label="الإجمالي" class="fw-bold"><?= number_format($total, 2) ?></td>
                    <td data-label="المدفوع"><?= number_format($initialPaid, 2) ?></td>
                    <td data-label="مدفوعات لاحقة"><?= $laterPaid > 0 ? number_format($laterPaid, 2) : '—' ?></td>
                    <td data-label="المتبقي">
                        <?php if ($remaining > 0): ?>
                            <span class="badge badge-danger"><?= number_format($remaining, 2) ?></span>
                        <?php else: ?>
                            <span class="badge badge-success">مسددة</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="الحالة">
                        <?php if ($remaining <= 0): ?>
                            <span class="badge badge-success">مدفوعة</span>
                        <?php elseif ($totalPaid > 0): ?>
                            <span class="badge badge-warning">جزئي</span>
                        <?php else: ?>
                            <span class="badge badge-danger">شِكّ (آجل)</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="إجراءات">
                        <a href="?page=sales&action=view&id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline" style="padding: 4px 8px; font-size: 12px;"><?= Icon::get('eye', ['size' => 13, 'strokeWidth' => '2']) ?> عرض الفاتورة</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><p>لا توجد فواتير لهذا العميل</p></div>
    <?php endif; ?>
</div>

<!-- Payments Table -->
<div class="card">
    <div class="card-header">
        <h3><?= Icon::get('wallet', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;']) ?> سجل المدفوعات</h3>
    </div>
    <?php if (!empty($payments)): ?>
    <div class="table-wrapper">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>التاريخ</th>
                    <th>المبلغ</th>
                    <th>فاتورة مرتبطة</th>
                    <th>ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><?= $p['date'] ?></td>
                    <td class="fw-bold text-accent"><?= number_format($p['amount'], 2) ?> ج.م</td>
                    <td><?= $p['sale_number'] ? "فاتورة #{$p['sale_number']}" : 'دفعة عامة' ?></td>
                    <td class="text-muted"><?= htmlspecialchars($p['notes'] ?? '') ?: '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><p>لا توجد مدفوعات مسجلة</p></div>
    <?php endif; ?>
</div>

<!-- Payment Modal -->
<div class="modal-overlay" id="paymentModal">
    <div class="modal" style="max-width:450px;">
        <div class="modal-header">
            <h3><?= Icon::get('wallet', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;']) ?> تسجيل دفعة من العميل</h3>
            <button class="modal-close" onclick="closePaymentModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>المبلغ *</label>
                <input type="number" class="form-control" id="paymentAmount" step="0.01" min="0.01" placeholder="أدخل المبلغ">
            </div>
            <!-- تمت إزالة اختيار الفاتورة المرتبطة لأن الدفعات أصبحت عامة دائماً -->
            <input type="hidden" id="paymentSaleId" value="">
            <div class="form-group">
                <label>ملاحظات</label>
                <input type="text" class="form-control" id="paymentNotes" placeholder="اختياري">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closePaymentModal()">إلغاء</button>
            <button class="btn btn-primary" onclick="submitPayment()"><?= Icon::get('check', ['size' => 16, 'strokeWidth' => '2.5']) ?> تسجيل الدفعة</button>
        </div>
    </div>
</div>

<script>
function openPaymentModal() {
    document.getElementById('paymentModal').classList.add('active');
    document.getElementById('paymentAmount').focus();
}
function closePaymentModal() {
    document.getElementById('paymentModal').classList.remove('active');
}

async function submitPayment() {
    var amount = parseFloat(document.getElementById('paymentAmount').value);
    if (!amount || amount <= 0) {
        alert('أدخل مبلغ صحيح');
        return;
    }

    var payload = {
        customer_id: <?= $customer['id'] ?>,
        sale_id: document.getElementById('paymentSaleId').value || null,
        amount: amount,
        date: (function(){ let d = new Date(); return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); })(),
        notes: document.getElementById('paymentNotes').value || null
    };

    try {
        var res = await fetch('?page=customers&action=addPayment', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            body: JSON.stringify(payload)
        });
        var data = await res.json();
        if (data.success) {
            alert('تم تسجيل الدفعة بنجاح');
            location.reload();
        } else {
            alert(data.message || 'حدث خطأ');
        }
    } catch (e) {
        alert('خطأ في الاتصال');
    }
}
</script>
