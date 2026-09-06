<!-- Products List View — Mukhtar Vet -->
<div class="page-header">
    <div>
        <h1><?= Icon::get('products', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) ?> الأدوية والمستلزمات البيطرية</h1>
        <p class="subtitle">إجمالي المنتجات: <?= count($products) ?></p>
    </div>
    <a href="?page=products&action=create" class="btn btn-primary"><?= Icon::get('plus', ['size' => 16, 'strokeWidth' => '2.5']) ?> إضافة دواء / مستلزم</a>
</div>

<!-- Filters -->
<div class="card" style="padding:14px 20px;">
    <form class="d-flex align-center gap-2" method="GET" style="flex-wrap:wrap; gap:8px;">
        <input type="hidden" name="page" value="products">
        <div class="search-box" style="flex:1; min-width:180px;">
            <input type="text" name="search" class="form-control" placeholder="بحث بالاسم أو الباركود..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        </div>
        <select name="category" class="form-control" style="width:180px;">
            <option value="">كل الأقسام</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= ($_GET['category'] ?? '') === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="form-control" style="width:160px;">
            <option value="">كل أنواع التعبئة</option>
            <option value="pack" <?= ($_GET['type'] ?? '') === 'pack' ? 'selected' : '' ?>>عبوات جماعية (كرتونة/شوال)</option>
            <option value="unit" <?= ($_GET['type'] ?? '') === 'unit' ? 'selected' : '' ?>>قطع مفردة</option>
        </select>
        <!-- فلتر قرب انتهاء الصلاحية -->
        <label style="display:flex; align-items:center; gap:6px; cursor:pointer; padding:7px 12px; border:1px solid #ddd; border-radius:6px; background: <?= !empty($_GET['near_expiry']) ? '#fff3cd' : '#fff' ?>; white-space:nowrap;">
            <input type="checkbox" name="near_expiry" value="1" <?= !empty($_GET['near_expiry']) ? 'checked' : '' ?> onchange="this.form.submit()">
            <span><?= Icon::get('alert-triangle', ['size' => 14, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:4px; color:#d97706;']) ?> أوشك على الانتهاء (≤ 90 يوم)</span>
        </label>
        <button type="submit" class="btn btn-outline">بحث</button>
        <a href="?page=products" class="btn btn-ghost">× إعادة تعيين</a>
    </form>
</div>

<?php
// PHP date helpers for expiry coloring
function getExpiryBadge($expiryDate) {
    if (empty($expiryDate)) return '';
    $today = new DateTime();
    $expiry = new DateTime($expiryDate);
    $diff = $today->diff($expiry)->days;
    $isPast = ($expiry < $today);
    $arabicDate = date('Y/m/d', strtotime($expiryDate));

    if ($isPast) {
        return '<span class="badge badge-danger" title="منتهية الصلاحية">' . $arabicDate . '</span>';
    } elseif ($diff <= 30) {
        return '<span class="badge" style="background:#ea580c; color:#fff;" title="أقل من 30 يوم">' . $arabicDate . '</span>';
    } elseif ($diff <= 90) {
        return '<span class="badge badge-warning" title="أقل من 90 يوم">' . $arabicDate . '</span>';
    } else {
        return '<span class="badge badge-success">' . $arabicDate . '</span>';
    }
}
?>

<!-- Products Table -->
<div class="card">
    <?php if (!empty($products)): ?>
    <div class="table-wrapper">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>الاسم والدواء</th>
                    <th>الباركود</th>
                    <th>التعبئة</th>
                    <th>سعر الشراء</th>
                    <th>سعر البيع</th>
                    <th>المخزون المتوفر</th>
                    <th>الصلاحية</th>
                    <th>القسم</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <?php
                    // Row row highlight if expired/near-expiry
                    $rowStyle = '';
                    if (!empty($p['expiry_date'])) {
                        $expiry = new DateTime($p['expiry_date']);
                        $today  = new DateTime();
                        $diff   = $today->diff($expiry)->days;
                        $isPast = ($expiry < $today);
                        if ($isPast) $rowStyle = 'background:#fff5f5;';
                        elseif ($diff <= 30) $rowStyle = 'background:#fff8f0;';
                    }
                ?>
                <tr style="<?= $rowStyle ?>">
                    <td data-label="#" class="text-muted"><?= $p['id'] ?></td>
                    <td data-label="الاسم" class="fw-bold"><?= htmlspecialchars($p['name']) ?></td>
                    <td data-label="الباركود" class="text-muted fs-sm"><?= $p['barcode'] ?: '—' ?></td>
                    <td data-label="التعبئة">
                        <?php if ($p['type'] === 'pack'): ?>
                            <span class="badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">
                                <?= htmlspecialchars($p['pack_type'] ?: 'عبوة') ?> (<?= $p['pack_unit_quantity'] ?: 1 ?> ق)
                            </span>
                        <?php else: ?>
                            <span class="badge badge-info">قطعة مفردة</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="سعر الشراء">
                        <?php if ($p['type'] === 'pack' && !empty($p['pack_purchase_price'])): ?>
                            <div class="fw-bold"><?= number_format($p['pack_purchase_price'], 2) ?> <small class="text-muted">/<?= htmlspecialchars($p['pack_type'] ?: 'عبوة') ?></small></div>
                            <small class="text-muted"><?= number_format($p['purchase_price'], 2) ?> /ق</small>
                        <?php else: ?>
                            <?= number_format($p['purchase_price'], 2) ?>
                        <?php endif; ?>
                    </td>
                    <td data-label="سعر البيع" class="fw-bold text-accent">
                        <?php if ($p['type'] === 'pack' && !empty($p['pack_sale_price'])): ?>
                            <div><?= number_format($p['pack_sale_price'], 2) ?> <small class="text-muted">/<?= htmlspecialchars($p['pack_type'] ?: 'عبوة') ?></small></div>
                            <small style="color:#059669;"><?= number_format($p['sale_price_unit'], 2) ?> /ق</small>
                        <?php else: ?>
                            <?= number_format($p['sale_price_unit'], 2) ?>
                        <?php endif; ?>
                    </td>
                    <td data-label="المخزون">
                        <?php
                        $stockQty = $p['stock_quantity'];
                        $packQty = ($p['type'] === 'pack' && !empty($p['pack_unit_quantity']) && $p['pack_unit_quantity'] > 1) ? $p['pack_unit_quantity'] : 1;
                        $badgeClass = ($p['min_stock'] > 0 && $stockQty <= $p['min_stock']) ? 'badge-danger' : 'badge-success';

                        if ($p['type'] === 'pack' && $packQty > 1) {
                            $packs = floor($stockQty / $packQty);
                            $units = fmod($stockQty, $packQty);
                            $packName = $p['pack_type'] ?: 'عبوة';
                            $disp = "<strong>{$packs}</strong> {$packName}";
                            if ($units > 0) {
                                $disp .= " + <strong>" . round($units) . "</strong> ق";
                            }
                        } else {
                            $disp = "<strong>{$stockQty}</strong> قطعة";
                        }
                        ?>
                        <span class="badge <?= $badgeClass ?>"><?= $disp ?></span>
                    </td>
                    <td data-label="الصلاحية">
                        <?= getExpiryBadge($p['expiry_date']) ?: '<span class="text-muted">—</span>' ?>
                    </td>
                    <td data-label="القسم" class="text-muted fs-sm"><?= $p['category'] ?: '—' ?></td>
                    <td data-label="إجراءات">
                        <div class="btn-group">
                            <a href="?page=products&action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline" title="تعديل"><?= Icon::get('edit', ['size' => 14, 'strokeWidth' => '2']) ?></a>
                            <button class="btn btn-sm btn-ghost text-danger" onclick="deleteItem('?page=products&action=delete&id=<?= $p['id'] ?>', 'حذف <?= htmlspecialchars($p['name']) ?>؟')" title="حذف"><?= Icon::get('trash', ['size' => 14, 'strokeWidth' => '2']) ?></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon"><?= Icon::get('products', ['size' => 32, 'strokeWidth' => '1.5']) ?></div>
        <p>لا توجد منتجات<?= !empty($_GET['near_expiry']) ? ' أوشكت على الانتهاء' : ' بعد' ?></p>
        <?php if (empty($_GET['near_expiry'])): ?>
        <a href="?page=products&action=create" class="btn btn-primary mt-2"><?= Icon::get('plus', ['size' => 16, 'strokeWidth' => '2.5']) ?> إضافة دواء / مستلزم</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
