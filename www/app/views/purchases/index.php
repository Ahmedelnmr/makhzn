<!-- Purchases List View — Clinical Wholesale ERP -->
<div class="page-header">
    <div>
        <h1 style="display:flex; align-items:center; gap:10px;">
            <?= Icon::get('truck', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> فواتير الشراء والوارد
        </h1>
        <p class="subtitle" style="color:#64748b; margin-top:4px;">إجمالي الفواتير: <?= count($invoices) ?> فاتورة</p>
    </div>
    <a href="?page=purchases&action=create" class="btn btn-primary"><?= Icon::get('plus', ['size' => 15, 'strokeWidth' => '2.5']) ?> فاتورة شراء جديدة</a>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'returned'): ?>
<div class="alert alert-success" style="padding:12px 16px; background:#dcfce7; color:#166534; margin:12px 0; border-radius:8px; display:flex; align-items:center; gap:8px; border:1px solid #bbf7d0;">
    <?= Icon::get('check-circle', ['size' => 18, 'strokeWidth' => '2']) ?> تم تسجيل مرتجع الشراء بنجاح وخصم الكميات المرتجعة من المخزون وتحديث الحسابات.
</div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger" style="padding:12px 16px; background:#fee2e2; color:#991b1b; margin:12px 0; border-radius:8px; display:flex; align-items:center; gap:8px; border:1px solid #fecaca;">
    <?= Icon::get('alert', ['size' => 18, 'strokeWidth' => '2']) ?> <?= htmlspecialchars($_GET['error']) ?>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card" style="padding:14px 20px; background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; margin-bottom:16px;">
    <form class="d-flex align-center gap-2" method="GET" style="flex-wrap:wrap;">
        <input type="hidden" name="page" value="purchases">
        <select name="supplier_id" class="form-control" style="width:200px;">
            <option value="">كل الموردين</option>
            <?php foreach ($suppliers as $s): ?>
            <option value="<?= $s['id'] ?>" <?= ($_GET['supplier_id'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date_from" class="form-control" style="width:160px;" value="<?= $_GET['date_from'] ?? '' ?>" placeholder="من">
        <input type="date" name="date_to" class="form-control" style="width:160px;" value="<?= $_GET['date_to'] ?? '' ?>" placeholder="إلى">
        <button type="submit" class="btn btn-outline"><?= Icon::get('search', ['size' => 14]) ?> بحث</button>
        <a href="?page=purchases" class="btn btn-ghost">إعادة تعيين</a>
    </form>
</div>

<div class="card" style="background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; overflow:hidden;">
    <?php if (!empty($invoices)): ?>
    <div class="table-wrapper">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>المورد</th>
                    <th>رقم الفاتورة</th>
                    <th>التاريخ</th>
                    <th>الإجمالي</th>
                    <th>حالة الدفع</th>
                    <th>ملاحظات</th>
                    <th style="text-align:center;">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td class="text-muted"><?= $inv['id'] ?></td>
                    <td class="fw-bold" style="color:#1e293b;"><?= htmlspecialchars($inv['supplier_name']) ?></td>
                    <td><?= $inv['invoice_number'] ?: '—' ?></td>
                    <td><?= $inv['date'] ?></td>
                    <td class="fw-bold text-accent"><?= number_format($inv['total'], 2) ?> ج.م</td>
                    <td>
                        <?php $pStatus = $inv['payment_status'] ?? 'paid'; ?>
                        <?php if ($pStatus === 'credit'): ?>
                            <span class="badge badge-danger">آجل</span>
                        <?php elseif ($pStatus === 'partial'): ?>
                            <span class="badge badge-warning">جزئي</span>
                            <div style="font-size:11px; margin-top:4px;" class="fw-bold">
                                مدفوع: <?= number_format($inv['paid_amount'] ?? 0, 2) ?><br>
                                <span class="text-danger">متبقي: <?= number_format($inv['total'] - ($inv['paid_amount'] ?? 0), 2) ?></span>
                            </div>
                        <?php else: ?>
                            <span class="badge badge-success">مدفوعة</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted fs-sm"><?= $inv['notes'] ? htmlspecialchars(substr($inv['notes'], 0, 40)) : '—' ?></td>
                    <td style="text-align:center;">
                        <div style="display:flex; justify-content:center; gap:6px;">
                            <a href="?page=purchases&action=view&id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline" title="عرض تفاصيل الفاتورة"><?= Icon::get('file-text', ['size' => 14, 'strokeWidth' => '2']) ?> عرض</a>
                            <a href="?page=purchases&action=return_form&id=<?= $inv['id'] ?>" class="btn btn-sm" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a;" title="إرجاع أصناف للمورد"><?= Icon::get('rotate-ccw', ['size' => 14, 'strokeWidth' => '2']) ?> إرجاع للمورد</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state" style="padding:40px; text-align:center;">
        <div class="icon" style="color:#2563eb; margin-bottom:12px;"><?= Icon::get('truck', ['size' => 48, 'strokeWidth' => '1.5']) ?></div>
        <p style="color:#64748b; font-size:16px;">لا توجد فواتير شراء مسجلة</p>
    </div>
    <?php endif; ?>
</div>
