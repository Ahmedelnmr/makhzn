<!-- Customer Form (Create/Edit) -->
<?php $isEdit = !empty($customer); ?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? Icon::get('edit', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) . ' تعديل بيانات العميل' : Icon::get('plus', ['size' => 24, 'strokeWidth' => '2.5', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) . ' إضافة عميل جديد' ?></h1>
    </div>
    <a href="?page=customers" class="btn btn-outline">← العودة للقائمة</a>
</div>

<div class="card" style="max-width:600px;">
    <form method="POST" action="?page=customers&action=save">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $customer['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>الاسم الرباعي *</label>
            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($customer['name'] ?? '') ?>" placeholder="أدخل الاسم الرباعي للعميل">
        </div>

        <div class="form-group">
            <label>الهاتف (اختياري)</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" placeholder="رقم الهاتف">
        </div>

        <div class="form-group">
            <label>ملاحظات (اختياري)</label>
            <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($customer['notes'] ?? '') ?></textarea>
        </div>

        <div class="btn-group mt-2">
            <button type="submit" class="btn btn-primary btn-lg"><?= Icon::get('check', ['size' => 18, 'strokeWidth' => '2.5']) ?> <?= $isEdit ? 'تحديث' : 'حفظ العميل' ?></button>
            <a href="?page=customers" class="btn btn-outline btn-lg">إلغاء</a>
        </div>
    </form>
</div>
