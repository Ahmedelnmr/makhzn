<!-- Sales List View — Clinical Wholesale ERP -->
<div class="page-header">
    <div>
        <h1 style="display:flex; align-items:center; gap:10px;">
            <?= Icon::get('receipt', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> سجل فواتير المبيعات
        </h1>
        <p class="subtitle" style="color:#64748b; margin-top:4px;">
            مبيعات اليوم: <strong><?= $todaySummary['count'] ?? 0 ?></strong> فاتورة | الصافي المحصل: <strong><?= number_format($todaySummary['total'] ?? 0, 2) ?> ج.م</strong>
        </p>
    </div>
    
    <div style="display:flex; gap:10px;">
        <a href="?page=pos" class="btn btn-primary"><?= Icon::get('plus', ['size' => 15, 'strokeWidth' => '2.5']) ?> نقطة بيع جديدة</a>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'returned'): ?>
<div class="alert alert-success" style="padding:12px 16px; background:#dcfce7; color:#166534; margin:12px 0; border-radius:8px; display:flex; align-items:center; gap:8px; border:1px solid #bbf7d0;">
    <?= Icon::get('check-circle', ['size' => 18, 'strokeWidth' => '2']) ?> تم تسجيل المرتجع بنجاح، وإرجاع الكميات للمستودع وتسوية المبلغ في الخزينة.
</div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger" style="padding:12px 16px; background:#fee2e2; color:#991b1b; margin:12px 0; border-radius:8px; display:flex; align-items:center; gap:8px; border:1px solid #fecaca;">
    <?= Icon::get('alert', ['size' => 18, 'strokeWidth' => '2']) ?> <?= htmlspecialchars($_GET['error']) ?>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card" style="padding:16px 20px; background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; margin-bottom:16px;">
    <form class="d-flex align-center gap-2" method="GET" style="flex-wrap:wrap;">
        <input type="hidden" name="page" value="sales">
        <label style="font-weight:600; color:#475569;">من تاريخ:</label>
        <input type="date" name="date_from" class="form-control" style="width:160px;" value="<?= htmlspecialchars($dateFrom) ?>">
        <label style="font-weight:600; color:#475569;">إلى تاريخ:</label>
        <input type="date" name="date_to" class="form-control" style="width:160px;" value="<?= htmlspecialchars($dateTo) ?>">
        <button type="submit" class="btn btn-outline"><?= Icon::get('search', ['size' => 14]) ?> تصفية</button>
        <a href="?page=sales" class="btn btn-ghost">مبيعات اليوم</a>
    </form>
</div>

<div class="card" style="background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; overflow:hidden;">
    <?php if (!empty($sales)): ?>
    <div class="table-wrapper">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>رقم الفاتورة</th>
                    <th>التاريخ والوقت</th>
                    <th>النوع</th>
                    <th>الخصم</th>
                    <th>الإجمالي</th>
                    <th>طريقة الدفع</th>
                    <th>حالة الفاتورة</th>
                    <th style="text-align:center;">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $s): ?>
                <?php 
                    $isReturn = ($s['type'] ?? '') === 'return' || ($s['total'] < 0); 
                ?>
                <tr style="<?= $isReturn ? 'background:#fff5f5;' : '' ?>">
                    <td class="text-muted"><?= $s['id'] ?></td>
                    <td class="fw-bold" style="color:#1e293b;">#<?= $s['sale_number'] ?? $s['id'] ?></td>
                    <td class="fs-sm" style="color:#64748b;"><?= $s['datetime'] ?></td>
                    <td>
                        <?php if ($isReturn): ?>
                            <span class="badge badge-danger" style="display:inline-flex; align-items:center; gap:4px;">
                                <?= Icon::get('rotate-ccw', ['size' => 12]) ?> مرتجع مبيعات
                            </span>
                        <?php else: ?>
                            <span class="badge" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe;">
                                فاتورة بيع
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><?= $s['discount'] > 0 ? number_format($s['discount'], 2) . ' ج.م' : '—' ?></td>
                    <td class="fw-bold <?= $isReturn ? 'text-danger' : 'text-accent' ?>" style="font-size:15px;">
                        <?= number_format($s['total'], 2) ?> ج.م
                    </td>
                    <td>
                        <span class="badge badge-info">
                            <?= $s['payment_method'] === 'cash' ? 'نقدي' : ($s['payment_method'] === 'credit' ? 'آجل' : $s['payment_method']) ?>
                        </span>
                    </td>
                    <td>
                        <?php 
                        $status = $s['status'] ?? 'completed';
                        if ($status === 'voided') {
                            echo '<span class="badge badge-danger">ملغاة</span>';
                        } elseif ($isReturn) {
                            echo '<span class="badge badge-warning">مرتجع معتمد</span>';
                        } else {
                            echo '<span class="badge badge-success">معتمدة ومكتملة</span>';
                        }
                        ?>
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex; justify-content:center; gap:6px;">
                            <a href="?page=sales&action=view&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline" title="عرض وطباعة الإيصال">
                                <?= Icon::get('file-text', ['size' => 14, 'strokeWidth' => '2']) ?> عرض
                            </a>
                            <?php if (!$isReturn && $status !== 'voided'): ?>
                            <a href="?page=sales&action=return_form&id=<?= $s['id'] ?>" class="btn btn-sm" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a;" title="إجراء مرتجع جزئي أو كلي">
                                <?= Icon::get('rotate-ccw', ['size' => 14, 'strokeWidth' => '2']) ?> مرتجع
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state" style="padding:40px; text-align:center;">
        <div class="icon" style="color:#2563eb; margin-bottom:12px;"><?= Icon::get('receipt', ['size' => 48, 'strokeWidth' => '1.5']) ?></div>
        <p style="color:#64748b; font-size:16px;">لا توجد فواتير مبيعات في هذه الفترة</p>
    </div>
    <?php endif; ?>
</div>
