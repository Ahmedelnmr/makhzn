<!-- Suppliers List View -->
<div class="page-header">
    <div>
        <h1 style="display:flex; align-items:center; gap:10px;"><?= Icon::get('factory', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?> الموردين</h1>
        <p class="subtitle">إجمالي الموردين: <?= count($suppliers) ?></p>
    </div>
    <a href="?page=suppliers&action=create" class="btn btn-primary"><?= Icon::get('plus', ['size' => 15]) ?> إضافة مورد</a>
</div>

<div class="card" style="padding:14px 20px;">
    <form class="d-flex align-center gap-2" method="GET">
        <input type="hidden" name="page" value="suppliers">
        <div class="search-box" style="flex:1;">
            <input type="text" name="search" class="form-control" placeholder="بحث بالاسم أو الهاتف..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-outline">بحث</button>
    </form>
</div>

<div class="card">
    <?php if (!empty($suppliers)): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>الاسم</th>
                    <th>الهاتف</th>
                    <th>العنوان</th>
                    <th>ملاحظات</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td class="text-muted"><?= $s['id'] ?></td>
                    <td class="fw-bold"><?= htmlspecialchars($s['name']) ?></td>
                    <td><?= $s['phone'] ?: '—' ?></td>
                    <td class="text-muted fs-sm"><?= $s['address'] ? htmlspecialchars($s['address']) : '—' ?></td>
                    <td class="text-muted fs-sm"><?= $s['notes'] ? htmlspecialchars($s['notes']) : '—' ?></td>
                    <td>
                        <div class="btn-group">
                            <a href="?page=suppliers&action=profile&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline"><?= Icon::get('user', ['size' => 14]) ?> ملف</a>
                            <a href="?page=suppliers&action=edit&id=<?= $s['id'] ?>" class="btn btn-sm btn-primary"><?= Icon::get('edit', ['size' => 14]) ?></a>
                            <button class="btn btn-sm btn-danger" onclick="deleteItem('?page=suppliers&action=delete&id=<?= $s['id'] ?>', 'حذف <?= htmlspecialchars($s['name']) ?>؟')"><?= Icon::get('trash', ['size' => 14]) ?></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon" style="color:#2563eb;"><?= Icon::get('factory', ['size' => 42, 'strokeWidth' => '1.5']) ?></div>
        <p>لا يوجد موردين</p>
    </div>
    <?php endif; ?>
</div>
