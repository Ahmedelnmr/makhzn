<!-- Customers List View -->
<div class="page-header">
    <div>
        <h1><?= Icon::get('customers', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) ?> العملاء</h1>
        <p class="subtitle">إجمالي العملاء: <?= count($customers) ?></p>
    </div>
    <a href="?page=customers&action=create" class="btn btn-primary"><?= Icon::get('plus', ['size' => 16, 'strokeWidth' => '2.5']) ?> إضافة عميل</a>
</div>

<?php if (!empty($_GET['error'])): ?>
<div class="alert alert-danger" style="padding:12px 16px; background:#fee2e2; color:#991b1b; margin:12px 0; border-radius:8px; display:flex; align-items:center; gap:8px; border:1px solid #fecaca;">
    <?= Icon::get('alert', ['size' => 18, 'strokeWidth' => '2']) ?> <?= htmlspecialchars($_GET['error']) ?>
</div>
<?php endif; ?>

<?php if (!empty($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
<div class="alert alert-success" style="padding:12px 16px; background:#dcfce7; color:#166534; margin:12px 0; border-radius:8px; display:flex; align-items:center; gap:8px; border:1px solid #bbf7d0;">
    <?= Icon::get('check-circle', ['size' => 18, 'strokeWidth' => '2']) ?> تم حذف العميل بنجاح.
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card" style="padding:14px 20px;">
    <form class="d-flex align-center gap-2" method="GET" style="flex-wrap:wrap; gap:8px;">
        <input type="hidden" name="page" value="customers">
        <div class="search-box" style="flex:1; min-width:200px;">
            <input type="text" name="search" class="form-control" placeholder="بحث بالاسم..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        </div>
        <label style="display:flex; align-items:center; gap:6px; cursor:pointer; padding:7px 12px; border:1px solid var(--border-color); border-radius:6px; background: <?= !empty($_GET['has_debt']) ? '#fee2e2' : '#fff' ?>; white-space:nowrap;">
            <input type="checkbox" name="has_debt" value="1" <?= !empty($_GET['has_debt']) ? 'checked' : '' ?> onchange="this.form.submit()">
            <span><?= Icon::get('wallet', ['size' => 14, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:4px;']) ?> عليهم مديونية فقط</span>
        </label>
        <button type="submit" class="btn btn-outline">بحث</button>
        <a href="?page=customers" class="btn btn-ghost">× إعادة تعيين</a>
    </form>
</div>

<!-- Customers Table -->
<div class="card">
    <?php if (!empty($customers)): ?>
    <div class="table-wrapper">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>الاسم</th>
                    <th>الهاتف</th>
                    <th>عدد الفواتير</th>
                    <th>الرصيد المستحق</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                <tr>
                    <td data-label="#"><?= $c['id'] ?></td>
                    <td data-label="الاسم" class="fw-bold"><?= htmlspecialchars($c['name']) ?></td>
                    <td data-label="الهاتف" class="text-muted"><?= $c['phone'] ?: '—' ?></td>
                    <td data-label="عدد الفواتير">
                        <span class="badge badge-info"><?= $c['invoice_count'] ?? 0 ?></span>
                    </td>
                    <td data-label="المستحق">
                        <?php $bal = floatval($c['balance'] ?? 0); ?>
                        <?php if ($bal > 0): ?>
                            <span class="badge badge-danger"><?= number_format($bal, 2) ?> ج.م</span>
                        <?php else: ?>
                            <span class="badge badge-success">لا مديونية</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="إجراءات">
                        <div class="btn-group">
                            <a href="?page=customers&action=profile&id=<?= $c['id'] ?>" class="btn btn-sm btn-primary"><?= Icon::get('file-text', ['size' => 14, 'strokeWidth' => '2']) ?> كشف حساب</a>
                            <a href="?page=customers&action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline" title="تعديل"><?= Icon::get('edit', ['size' => 14, 'strokeWidth' => '2']) ?></a>
                            <?php if ($bal > 0): ?>
                                <button class="btn btn-sm btn-ghost" style="color:#94a3b8; cursor:not-allowed;" disabled title="لا يمكن حذف عميل عليه مديونية (<?= number_format($bal, 2) ?> ج.م)"><?= Icon::get('lock', ['size' => 14, 'strokeWidth' => '2']) ?></button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-ghost text-danger" onclick="deleteItem('?page=customers&action=delete&id=<?= $c['id'] ?>', 'حذف <?= htmlspecialchars($c['name']) ?>؟')" title="حذف"><?= Icon::get('trash', ['size' => 14, 'strokeWidth' => '2']) ?></button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon"><?= Icon::get('customers', ['size' => 32, 'strokeWidth' => '1.5']) ?></div>
        <p>لا يوجد عملاء بعد</p>
        <a href="?page=customers&action=create" class="btn btn-primary mt-2"><?= Icon::get('plus', ['size' => 16, 'strokeWidth' => '2.5']) ?> إضافة عميل</a>
    </div>
    <?php endif; ?>
</div>
