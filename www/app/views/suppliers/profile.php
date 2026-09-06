<!-- Supplier Profile View —— Enhanced with Balance + Payments -->
<div class="page-header">
    <div>
        <h1><?= Icon::get('factory', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) ?> ملف المورد: <?= htmlspecialchars($supplier['name']) ?></h1>
    </div>
    <div class="btn-group">
        <button class="btn btn-primary" onclick="openSupplierPayModal()"><?= Icon::get('wallet', ['size' => 16, 'strokeWidth' => '2']) ?> تسجيل دفعة</button>
        <a href="?page=suppliers&action=edit&id=<?= $supplier['id'] ?>" class="btn btn-outline"><?= Icon::get('edit', ['size' => 16, 'strokeWidth' => '2']) ?> تعديل</a>
        <a href="?page=suppliers" class="btn btn-ghost">← العودة</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:300px 1fr;gap:16px;">
    <!-- Info + Balance -->
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="card">
            <div class="card-header"><h3>معلومات المورد</h3></div>
            <table>
                <tr><td class="text-muted">الاسم</td><td class="fw-bold"><?= htmlspecialchars($supplier['name']) ?></td></tr>
                <tr><td class="text-muted">الهاتف</td><td><?= $supplier['phone'] ?: '—' ?></td></tr>
                <tr><td class="text-muted">العنوان</td><td><?= $supplier['address'] ? htmlspecialchars($supplier['address']) : '—' ?></td></tr>
                <tr><td class="text-muted">ملاحظات</td><td><?= $supplier['notes'] ? htmlspecialchars($supplier['notes']) : '—' ?></td></tr>
            </table>
        </div>

        <!-- Balance Card -->
        <div class="stat-card" style="margin:0;">
            <div class="stat-icon red"><?= Icon::get('wallet', ['size' => 22, 'strokeWidth' => '2']) ?></div>
            <div class="stat-info">
                <h4><?= number_format($supplierBalance, 2) ?> ج.م</h4>
                <p>المستحق للمورد</p>
            </div>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px;">
        <!-- Purchase History -->
        <div class="card">
            <div class="card-header">
                <h3><?= Icon::get('receipt', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;']) ?> فواتير الشراء (<?= count($purchases) ?>)</h3>
                <a href="?page=purchases&action=create" class="btn btn-sm btn-primary"><?= Icon::get('plus', ['size' => 14, 'strokeWidth' => '2.5']) ?> فاتورة جديدة</a>
            </div>
            <?php if (!empty($purchases)): ?>
            <div class="table-wrapper">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>#</th><th>التاريخ</th><th>رقم الفاتورة</th><th>الإجمالي</th><th>المتبقي</th><th>حالة الدفع</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchases as $p): ?>
                        <tr>
                            <td data-label="#"><?= $p['id'] ?></td>
                            <td data-label="التاريخ"><?= $p['date'] ?></td>
                            <td data-label="رقم"><?= $p['invoice_number'] ?: '—' ?></td>
                            <td data-label="الإجمالي" class="fw-bold text-accent"><?= number_format($p['total'], 2) ?></td>
                            <td data-label="المتبقي">
                                <?php 
                                    $initialPaid = isset($p['paid_amount']) && $p['paid_amount'] !== null ? floatval($p['paid_amount']) : floatval($p['total']);
                                    $rem = max(0, floatval($p['total']) - $initialPaid - floatval($p['later_paid'] ?? 0));
                                    echo $rem > 0 ? '<span class="badge badge-danger">' . number_format($rem, 2) . '</span>' : '<span class="badge badge-success">مسددة</span>';
                                ?>
                            </td>
                            <td data-label="الحالة">
                                <?php if ($rem <= 0): ?>
                                    <span class="badge badge-success">مدفوعة</span>
                                <?php elseif ($initialPaid + floatval($p['later_paid'] ?? 0) > 0): ?>
                                    <span class="badge badge-warning">جزئي</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">آجل</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state"><p>لا توجد فواتير شراء</p></div>
            <?php endif; ?>
        </div>

        <!-- Supplier Payments -->
        <div class="card">
            <div class="card-header"><h3><?= Icon::get('wallet', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;']) ?> سجل المدفوعات</h3></div>
            <?php if (!empty($supplierPayments)): ?>
            <div class="table-wrapper">
                <table class="table-custom">
                    <thead>
                        <tr><th>#</th><th>التاريخ</th><th>المبلغ</th><th>فاتورة مرتبطة</th><th>ملاحظات</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($supplierPayments as $sp): ?>
                        <tr>
                            <td><?= $sp['id'] ?></td>
                            <td><?= $sp['date'] ?></td>
                            <td class="fw-bold text-accent"><?= number_format($sp['amount'], 2) ?> ج.م</td>
                            <td><?= $sp['invoice_number'] ? "فاتورة #{$sp['invoice_number']}" : 'دفعة عامة' ?></td>
                            <td class="text-muted"><?= htmlspecialchars($sp['notes'] ?? '') ?: '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state"><p>لا توجد مدفوعات مسجلة</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Supplier Payment Modal -->
<div class="modal-overlay" id="supplierPayModal">
    <div class="modal" style="max-width:420px;">
        <div class="modal-header">
            <h3><?= Icon::get('wallet', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px;']) ?> تسجيل دفعة للمورد</h3>
            <button class="modal-close" onclick="document.getElementById('supplierPayModal').classList.remove('active')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>المبلغ *</label>
                <input type="number" class="form-control" id="supplierPayAmount" step="0.01" min="0.01" placeholder="أدخل المبلغ">
            </div>
            <div class="form-group">
                <label>ملاحظات</label>
                <input type="text" class="form-control" id="supplierPayNotes" placeholder="اختياري">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('supplierPayModal').classList.remove('active')">إلغاء</button>
            <button class="btn btn-primary" onclick="submitSupplierPayment()"><?= Icon::get('check', ['size' => 16, 'strokeWidth' => '2.5']) ?> تسجيل</button>
        </div>
    </div>
</div>

<script>
function openSupplierPayModal() {
    document.getElementById('supplierPayModal').classList.add('active');
    document.getElementById('supplierPayAmount').focus();
}

async function submitSupplierPayment() {
    var amount = parseFloat(document.getElementById('supplierPayAmount').value);
    if (!amount || amount <= 0) { alert('أدخل مبلغ صحيح'); return; }

    try {
        var res = await fetch('?page=suppliers&action=addPayment', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            body: JSON.stringify({
                supplier_id: <?= $supplier['id'] ?>,
                amount: amount,
                date: (function(){ let d = new Date(); return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); })(),
                notes: document.getElementById('supplierPayNotes').value || null
            })
        });
        var data = await res.json();
        if (data.success) { alert('تم تسجيل الدفعة بنجاح'); location.reload(); }
        else { alert(data.message || 'حدث خطأ'); }
    } catch (e) { alert('خطأ في الاتصال'); }
}
</script>
