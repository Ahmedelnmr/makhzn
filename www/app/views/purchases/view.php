<!-- Purchase Invoice Detail View -->
<div class="page-header">
    <div>
        <h1><?= Icon::get('receipt', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) ?> فاتورة شراء #<?= $invoice['id'] ?></h1>
    </div>
    <a href="?page=purchases" class="btn btn-outline">← العودة</a>
</div>

<div style="display:grid;grid-template-columns:300px 1fr;gap:16px;">
    <div class="card">
        <div class="card-header"><h3>بيانات الفاتورة</h3></div>
        <table>
            <tr><td class="text-muted">رقم الفاتورة</td><td class="fw-bold"><?= $invoice['invoice_number'] ?: $invoice['id'] ?></td></tr>
            <tr><td class="text-muted">المورد</td><td class="fw-bold"><?= htmlspecialchars($invoice['supplier_name']) ?></td></tr>
            <tr><td class="text-muted">التاريخ</td><td><?= $invoice['date'] ?></td></tr>
            <tr><td class="text-muted">الإجمالي</td><td class="fw-bold text-accent fs-lg"><?= number_format($invoice['total'], 2) ?></td></tr>
            <tr>
                <td class="text-muted">المدفوعات</td>
                <td>
                    <?php $pStatus = $invoice['payment_status'] ?? 'paid'; ?>
                    <?php if ($pStatus === 'credit'): ?>
                        <span class="badge badge-danger">شراء آجل (الدفع لاحقاً)</span>
                    <?php elseif ($pStatus === 'partial'): ?>
                        <span class="badge badge-warning">دفع جزئي</span>
                        <div style="font-size:12px; margin-top:5px; background:#f8f9fa; padding:5px; border-radius:4px;">
                            <div>مدفوع: <strong><?= number_format($invoice['paid_amount'] ?? 0, 2) ?></strong></div>
                            <?php $remaining = $invoice['total'] - ($invoice['paid_amount'] ?? 0); ?>
                            <div class="text-danger mt-1">المتبقي: <strong><?= number_format($remaining, 2) ?></strong></div>
                        </div>
                    <?php else: ?>
                        <span class="badge badge-success">مدفوعة بالكامل</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php if ($invoice['notes']): ?>
            <tr><td class="text-muted">ملاحظات</td><td><?= htmlspecialchars($invoice['notes']) ?></td></tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="card">
        <div class="card-header"><h3><?= Icon::get('boxes', ['size' => 18, 'strokeWidth' => '2', 'style' => 'vertical-align:middle; margin-left:6px; color:#2563eb;']) ?> الأصناف</h3></div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>المنتج</th>
                        <th>الكمية</th>
                        <th>سعر الشراء</th>
                        <th>المجموع</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoice['items'] as $i => $item): ?>
                    <?php $isReturn = $item['subtotal'] < 0; ?>
                    <tr style="<?= $isReturn ? 'background-color:#ffebee; border-left:4px solid #e74c3c;' : '' ?>">
                        <td><?= $i + 1 ?></td>
                        <td class="fw-bold">
                            <?= htmlspecialchars($item['product_name']) ?>
                            <?php if ($isReturn): ?>
                                <span class="badge badge-danger" style="font-size:10px; margin-right:5px;">مرتجع</span>
                            <?php elseif ($item['subtotal'] == 0): ?>
                                <span class="badge badge-success" style="font-size:10px; margin-right:5px;">بونص / هدية</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= number_format($item['purchase_price'], 2) ?></td>
                        <td class="fw-bold" style="<?= $isReturn ? 'color:#e74c3c;' : '' ?>"><?= number_format($item['subtotal'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
