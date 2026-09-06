<?php require_once 'app/views/layout/header.php'; ?>

<div class="page-header">
    <h1 style="display:flex; align-items:center; gap:10px;"><?= Icon::get('vault', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> الخزنة (المالية)</h1>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="?page=safe&action=lock" class="btn btn-danger" style="text-decoration:none;"><?= Icon::get('vault', ['size' => 15]) ?> قفل الخزنة</a>
        <button class="btn btn-outline" onclick="openReport()"><?= Icon::get('reports', ['size' => 15]) ?> تقرير حركة</button>
        <button class="btn btn-warning" onclick="openChangePasswordModal()"><?= Icon::get('vault', ['size' => 15]) ?> تغيير كلمة المرور</button>
        <button class="btn btn-primary" onclick="openTransactionModal()"><?= Icon::get('plus', ['size' => 15]) ?> إضافة عملية</button>
    </div>
</div>

<!-- Balance Card -->
<div class="row">
    <div class="col-md-4">
        <div class="card bg-dark text-white text-center p-4">
            <h3>الرصيد الحالي</h3>
            <h1 class="display-4 text-success"><?= number_format($balance, 2) ?></h1>
            <small>جنية مصري</small>
        </div>
    </div>
</div>

<br>

<!-- Transactions Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3>حركة الخزينة لشهر <?= date('F Y', strtotime($month)) ?></h3>
        <div>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="page" value="safe">
                <input type="month" name="month" class="form-control" value="<?= $month ?>" onchange="this.form.submit()">
                <select name="type" class="form-control" onchange="this.form.submit()">
                    <option value="">الكل</option>
                    <option value="expense" <?= $type == 'expense' ? 'selected' : '' ?>>مصروفات</option>
                    <option value="withdrawal" <?= $type == 'withdrawal' ? 'selected' : '' ?>>سحب شخصي</option>
                    <option value="advance" <?= $type == 'advance' ? 'selected' : '' ?>>سلف موظفين</option>
                    <option value="deposit" <?= $type == 'deposit' ? 'selected' : '' ?>>إيداع</option>
                    <option value="sale" <?= $type == 'sale' ? 'selected' : '' ?>>مبيعات</option>
                    <option value="refund" <?= $type == 'refund' ? 'selected' : '' ?>>استرداد مبيعات</option>
                    <option value="purchase" <?= $type == 'purchase' ? 'selected' : '' ?>>مشتريات</option>
                    <option value="purchase_refund" <?= $type == 'purchase_refund' ? 'selected' : '' ?>>استرداد مشتريات</option>
                </select>
            </form>
        </div>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>التاريخ</th>
                <th>النوع</th>
                <th>المبلغ</th>
                <th>الوصف / الملاحظات</th>
                <th>الموظف / الطرف المعني</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($transactions as $t): ?>
            <tr>
                <td><?= $t['id'] ?></td>
                <td><?= date('d/m/Y', strtotime($t['date'])) ?></td>
                <td>
                    <?php
                        switch($t['type']) {
                            case 'expense': echo '<span class="badge badge-warning">مصروف</span>'; break;
                            case 'withdrawal': echo '<span class="badge badge-danger">سحب شخصي</span>'; break;
                            case 'advance': echo '<span class="badge badge-info">سلفة موظف</span>'; break;
                            case 'advance_repay': echo '<span class="badge badge-primary">تسوية سلفة</span>'; break;
                            case 'customer_settlement': echo '<span class="badge badge-primary">تسوية عميل</span>'; break;
                            case 'salary': echo '<span class="badge badge-success">راتب</span>'; break;
                            case 'deposit': echo '<span class="badge badge-primary">إيداع</span>'; break;
                            case 'sale': echo '<span class="badge badge-success" style="background:#27ae60">مبيعات</span>'; break;
                            case 'refund': echo '<span class="badge badge-danger" style="background:#c0392b">استرداد مبيعات</span>'; break;
                            case 'purchase': echo '<span class="badge badge-warning" style="background:#d35400">مشتريات</span>'; break;
                            case 'purchase_refund': echo '<span class="badge badge-info" style="background:#2980b9">استرداد مشتريات</span>'; break;
                            default: echo $t['type'];
                        }
                    ?>
                </td>
                <td style="font-weight:bold; <?= in_array($t['type'], ['deposit', 'opening', 'sale', 'purchase_refund', 'customer_settlement', 'advance_repay']) ? 'color:green' : 'color:red' ?>">
                    <?= number_format($t['amount'], 2) ?> ج.م
                </td>
                <td><?= htmlspecialchars($t['description']) ?></td>
                <td><?= htmlspecialchars($t['employee_name'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Transaction Modal -->
<div class="modal-overlay" id="transactionModal">
    <div class="modal">
        <div class="modal-header">
            <h3>إضافة عملية مالية بالخزينة</h3>
            <button class="modal-close" onclick="closeModal('transactionModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="transactionForm">
                <div class="form-group">
                    <label>نوع العملية *</label>
                    <select class="form-control" id="transType" onchange="toggleSelects()" required>
                        <option value="expense">مصروفات تشغيل (كهرباء، نقل، صيانة...)</option>
                        <option value="withdrawal">سحب شخصي (للمالك)</option>
                        <option value="customer_settlement">تسوية مديونية عميل (توريد نقدي للخزينة)</option>
                        <option value="advance">صرف سلفة لموظف (خروج نقدية)</option>
                        <option value="advance_repay">سداد / تسوية سلفة موظف (توريد نقدي للخزينة)</option>
                        <option value="salary">سداد راتب شهري لموظف</option>
                        <option value="deposit">إيداع عام في الخزنة</option>
                    </select>
                </div>
                
                <div class="form-group" id="customerSelectGroup" style="display:none;">
                    <label>اختر العميل المعني *</label>
                    <select class="form-control" id="transCustomer">
                        <option value="">-- اختر العميل --</option>
                        <?php if (!empty($customers)): ?>
                            <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= $c['phone'] ?: 'بدون هاتف' ?>)</option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group" id="employeeSelectGroup" style="display:none;">
                    <label>الموظف المعني *</label>
                    <select class="form-control" id="transEmployee">
                        <option value="">-- اختر الموظف --</option>
                        <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>المبلغ (ج.م) *</label>
                    <input type="number" class="form-control" id="transAmount" step="0.01" min="0.01" required placeholder="0.00">
                </div>
                
                <div class="form-group">
                    <label>التاريخ</label>
                    <input type="date" class="form-control" id="transDate" value="<?= date('Y-m-d') ?>">
                </div>

                <div class="form-group">
                    <label>الوصف / ملاحظات</label>
                    <textarea class="form-control" id="transDesc" rows="2" placeholder="تفاصيل العملية..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('transactionModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="saveTransaction()">حفظ العملية</button>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal-overlay" id="passwordModal">
    <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
            <h3>تغيير كلمة المرور</h3>
            <button class="modal-close" onclick="closeModal('passwordModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>كلمة المرور الجديدة</label>
                <input type="password" id="newPassword" class="form-control" required>
            </div>
            <div class="form-group">
                <label>تأكيد كلمة المرور</label>
                <input type="password" id="confirmPassword" class="form-control" required>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('passwordModal')">إلغاء</button>
            <button class="btn btn-primary" onclick="changeSafePassword()">تحديث</button>
        </div>
    </div>
</div>

<script>
function openTransactionModal() {
    document.getElementById('transactionForm').reset();
    toggleSelects();
    openModal('transactionModal');
}

function toggleSelects() {
    const type = document.getElementById('transType').value;
    const empGroup = document.getElementById('employeeSelectGroup');
    const custGroup = document.getElementById('customerSelectGroup');
    
    empGroup.style.display = (type === 'advance' || type === 'salary' || type === 'advance_repay') ? 'block' : 'none';
    custGroup.style.display = (type === 'customer_settlement') ? 'block' : 'none';
}

function saveTransaction() {
    const type = document.getElementById('transType').value;
    const amount = document.getElementById('transAmount').value;
    const date = document.getElementById('transDate').value;
    const desc = document.getElementById('transDesc').value;
    const empId = document.getElementById('transEmployee').value;
    const custId = document.getElementById('transCustomer') ? document.getElementById('transCustomer').value : '';
    
    if (!amount || parseFloat(amount) <= 0) {
        showToast('أدخل مبلغاً صحيحاً أكبر من صفر', 'error');
        return;
    }
    
    if (type === 'customer_settlement' && !custId) {
        showToast('يجب اختيار العميل لتسوية المديونية', 'error');
        return;
    }

    if ((type === 'advance' || type === 'salary' || type === 'advance_repay') && !empId) {
        showToast('يجب اختيار الموظف المعني', 'error');
        return;
    }
    
    apiRequest('?page=safe&action=store', {
        method: 'POST',
        body: { type: type, amount: amount, date: date, description: desc, employee_id: empId, customer_id: custId }
    }).then(res => {
        if(res.success) {
            showToast(res.message);
            closeModal('transactionModal');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function openChangePasswordModal() {
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    openModal('passwordModal');
}

function changeSafePassword() {
    const p1 = document.getElementById('newPassword').value;
    const p2 = document.getElementById('confirmPassword').value;
    if (!p1) {
        showToast('يرجى إدخال كلمة المرور الجديدة', 'error');
        return;
    }
    if (p1 !== p2) {
        showToast('كلمتا المرور غير متطابقتين', 'error');
        return;
    }
    apiRequest('?page=safe&action=changePassword', {
        method: 'POST',
        body: { new_password: p1 }
    }).then(res => {
        if(res.success) {
            showToast(res.message);
            closeModal('passwordModal');
        } else {
            showToast(res.message, 'error');
        }
    });
}
</script>

<?php require_once 'app/views/layout/footer.php'; ?>
