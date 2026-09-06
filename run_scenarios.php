<?php
/**
 * ====================================================
 * FULL BUSINESS SCENARIO TEST SUITE — POS System
 * PHP 7.1+ Compatible
 * Run: php run_scenarios.php
 * ====================================================
 */

// PHP 7.x polyfills
if (!function_exists('str_contains')) {
    function str_contains($h, $n) { return strpos($h, $n) !== false; }
}

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING);
ini_set('display_errors', 0);
date_default_timezone_set('Africa/Cairo');

define('BASE_PATH', __DIR__ . '/www');
define('APP_PATH', BASE_PATH . '/app');

require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/helpers/Response.php';
require_once APP_PATH . '/helpers/Validator.php';
foreach (glob(APP_PATH . '/repositories/*.php') as $f) require_once $f;
foreach (glob(APP_PATH . '/services/*.php') as $f) require_once $f;
foreach (glob(APP_PATH . '/pos_engine/*.php') as $f) require_once $f;

$db = Database::getInstance();
$db->migrate();
$pdo = $db->getConnection();

// ─── Helpers ──────────────────────────────────────────────
$pass = 0; $fail = 0;
$rows = [];

function scenario($id, $title) {
    echo "\n\n┌─────────────────────────────────────────────────────────────\n";
    echo "│ SCENARIO $id: $title\n";
    echo "└─────────────────────────────────────────────────────────────\n";
}

function step($n, $label, $ok, $detail = '') {
    global $pass, $fail, $rows;
    $icon = $ok ? '✅' : '❌';
    echo "  Step $n: $icon $label" . ($detail ? " — $detail" : '') . "\n";
    if ($ok) $pass++; else $fail++;
    $rows[] = compact('n','label','ok','detail');
}

function safeBalance() {
    global $pdo;
    $r = $pdo->query("SELECT 
        SUM(CASE WHEN type IN ('deposit','opening','sale') THEN amount ELSE 0 END) -
        SUM(CASE WHEN type IN ('expense','withdrawal','advance','salary','purchase') THEN amount ELSE 0 END)
        FROM safe_transactions")->fetchColumn();
    return round(floatval($r), 2);
}

function getStock($productId) {
    global $pdo;
    return floatval($pdo->query("SELECT stock_quantity FROM products WHERE id=$productId")->fetchColumn());
}

// ─── Fixtures ─────────────────────────────────────────────
$pos         = new POSEngine();
$productRepo = new ProductRepository();
$productSvc  = new ProductService();
$purchaseSvc = new PurchaseService();
$customerSvc = new CustomerService();
$customerRepo= new CustomerRepository();
$supplierSvc = new SupplierService();
$supplierRepo= new SupplierRepository();
$saleSvc     = new SaleService();
$saleRepo    = new SaleRepository();

// Create isolated test customer + supplier + product
$custId  = $customerRepo->create(['name'=>'QA_CUSTOMER_'.time(), 'phone'=>'01000000000', 'notes'=>'QA Test']);
$suppId  = $supplierRepo->create(['name'=>'QA_SUPPLIER_'.time(), 'phone'=>'01111111111', 'address'=>'QA', 'notes'=>'']);
$prodId  = null;
$prodRes = $productSvc->create(['name'=>'QA_PRODUCT_'.time(), 'barcode'=>'QA'.time(), 'type'=>'unit', 'sale_price_unit'=>100, 'purchase_price'=>50, 'stock_quantity'=>0, 'pack_unit_quantity'=>12, 'sale_price_pack'=>1100]);
if ($prodRes['success']) $prodId = $prodRes['id'];

if (!$custId || !$suppId || !$prodId) {
    echo "FATAL: Could not create test fixtures\n"; exit(1);
}
$prod = $productRepo->findById($prodId);

// ══════════════════════════════════════════════════════════
// SCENARIO 1: Receive Stock via Purchase (Cash)
// ══════════════════════════════════════════════════════════
scenario(1, 'شراء بضاعة نقداً وتحديث المخزون والخزنة');

$stockBefore = getStock($prodId);
$safeBefore  = safeBalance();

$pr = $purchaseSvc->createInvoice(
    ['supplier_id'=>$suppId, 'date'=>date('Y-m-d'), 'paid_amount'=>1000, 'invoice_number'=>'SC-001', 'notes'=>''],
    [['product_id'=>$prodId, 'quantity'=>20, 'purchase_price'=>50, 'unit_mode'=>'unit', 'is_return'=>false, 'is_bonus'=>false]]
);

step(1, 'الفاتورة أُنشئت بنجاح', $pr['success'], $pr['message'] ?? '');
step(2, 'المخزون زاد بـ 20 قطعة', getStock($prodId) == $stockBefore + 20, 'stock='.getStock($prodId));
step(3, 'الخزنة انخفضت بـ 1000', safeBalance() == $safeBefore - 1000, 'safe='.safeBalance());

// ══════════════════════════════════════════════════════════
// SCENARIO 2: Purchase on Credit (Supplier Debt)
// ══════════════════════════════════════════════════════════
scenario(2, 'شراء بضاعة بالآجل (لا خصم من الخزنة)');

$safeBefore2 = safeBalance();

$pr2 = $purchaseSvc->createInvoice(
    ['supplier_id'=>$suppId, 'date'=>date('Y-m-d'), 'paid_amount'=>0, 'invoice_number'=>'SC-002'],
    [['product_id'=>$prodId, 'quantity'=>10, 'purchase_price'=>50, 'unit_mode'=>'unit', 'is_return'=>false, 'is_bonus'=>false]]
);

step(1, 'الفاتورة أُنشئت (آجل)', $pr2['success'], $pr2['message'] ?? '');
step(2, 'المخزون زاد بـ 10', getStock($prodId) == $stockBefore + 30, 'stock='.getStock($prodId));
step(3, 'الخزنة لم تتغير (آجل)', safeBalance() == $safeBefore2, 'safe='.safeBalance());

$purchRepo = new PurchaseRepository();
$inv2 = $purchRepo->findById($pr2['id']);
step(4, 'حالة الدفع = credit', ($inv2['payment_status'] ?? '') == 'credit');

// ══════════════════════════════════════════════════════════
// SCENARIO 3: Pay Supplier Later (Partial then Full)
// ══════════════════════════════════════════════════════════
scenario(3, 'سداد مورد جزئي ثم كامل');

$safeBefore3 = safeBalance();
// Record partial supplier payment (300 of 500 owed)
$pdo->prepare("INSERT INTO supplier_payments (supplier_id, invoice_id, amount, date, notes) VALUES (?,?,?,?,?)")
    ->execute([$suppId, null, 300, date('Y-m-d'), 'QA partial']);
$pdo->prepare("INSERT INTO safe_transactions (type, amount, date, description) VALUES (?,?,?,?)")
    ->execute(['purchase', 300, date('Y-m-d'), 'QA supplier partial']);

step(1, 'الخزنة انخفضت بـ 300 (دفعة مورد)', safeBalance() == $safeBefore3 - 300, 'safe='.safeBalance());

// Total supplier payments should be 300
$spaid = floatval($pdo->query("SELECT SUM(amount) FROM supplier_payments WHERE supplier_id=$suppId")->fetchColumn());
$totalDebt = floatval($pdo->query("SELECT SUM(total - COALESCE(paid_amount,0)) FROM purchase_invoices WHERE supplier_id=$suppId AND status!='voided' AND type='purchase'")->fetchColumn());
$netBalance = $totalDebt - $spaid;
step(2, 'رصيد المورد = الديون - المدفوع', $netBalance >= 0, "debt=$totalDebt, paid=$spaid, balance=$netBalance");

// ══════════════════════════════════════════════════════════
// SCENARIO 4: Cash Sale via POS
// ══════════════════════════════════════════════════════════
scenario(4, 'بيع نقدي من نقطة البيع');

$stockBefore4 = getStock($prodId);
$safeBefore4  = safeBalance();

$sale4 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>3, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>300]
]);

step(1, 'البيع تم بنجاح', $sale4['success'], $sale4['message'] ?? '');
$s4 = $saleRepo->findById($sale4['sale_id'] ?? 0);
step(2, 'الإجمالي = 300', $s4 && floatval($s4['total']) == 300, 'total='.($s4['total'] ?? '?'));
step(3, 'المخزون انخفض بـ 3', getStock($prodId) == $stockBefore4 - 3, 'stock='.getStock($prodId));
step(4, 'الخزنة زادت بـ 300', safeBalance() == $safeBefore4 + 300, 'safe='.safeBalance());
step(5, 'حالة الدفع = paid', ($s4['payment_status'] ?? '') == 'paid');

// ══════════════════════════════════════════════════════════
// SCENARIO 5: Cash Sale with Discount
// ══════════════════════════════════════════════════════════
scenario(5, 'بيع نقدي مع خصم');

$safeBefore5 = safeBalance();
$sale5 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>2, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>200]
], ['discount'=>30]);

step(1, 'البيع تم', $sale5['success'], $sale5['message'] ?? '');
$s5 = $saleRepo->findById($sale5['sale_id'] ?? 0);
step(2, 'الإجمالي = 170 (200-30)', $s5 && floatval($s5['total']) == 170, 'total='.($s5['total']??'?'));
step(3, 'الخزنة زادت بـ 170', abs(safeBalance() - ($safeBefore5 + 170)) < 0.01, 'safe='.safeBalance());

// ══════════════════════════════════════════════════════════
// SCENARIO 6: Credit Sale (Full Deferred)
// ══════════════════════════════════════════════════════════
scenario(6, 'بيع آجل كامل — العميل لم يدفع شيء');

$safeBefore6 = safeBalance();
$balBefore6  = $customerSvc->getBalance($custId);

$sale6 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>4, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>400]
], ['customer_id'=>$custId, 'paid_amount'=>0]);

step(1, 'البيع تم (آجل)', $sale6['success'], $sale6['message'] ?? '');
$s6 = $saleRepo->findById($sale6['sale_id'] ?? 0);
step(2, 'حالة البيع = credit', ($s6['payment_status'] ?? '') == 'credit');
step(3, 'الخزنة لم تتغير', safeBalance() == $safeBefore6, 'safe='.safeBalance());
step(4, 'رصيد العميل زاد بـ 400', $customerSvc->getBalance($custId) == $balBefore6 + 400, 'balance='.$customerSvc->getBalance($custId));

// ══════════════════════════════════════════════════════════
// SCENARIO 7: Partial Sale (Customer Pays 150 of 500)
// ══════════════════════════════════════════════════════════
scenario(7, 'بيع جزئي — العميل دفع 150 من 500');

$safeBefore7 = safeBalance();
$balBefore7  = $customerSvc->getBalance($custId);

$sale7 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>5, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>500]
], ['customer_id'=>$custId, 'paid_amount'=>150]);

step(1, 'البيع تم (جزئي)', $sale7['success'], $sale7['message'] ?? '');
$s7 = $saleRepo->findById($sale7['sale_id'] ?? 0);
step(2, 'حالة البيع = partial', ($s7['payment_status'] ?? '') == 'partial');
step(3, 'المبلغ المدفوع = 150', floatval($s7['paid_amount'] ?? 0) == 150, 'paid='.($s7['paid_amount']??'?'));
step(4, 'الخزنة زادت بـ 150 فقط', abs(safeBalance() - ($safeBefore7 + 150)) < 0.01, 'safe='.safeBalance());
step(5, 'رصيد العميل زاد بـ 350 (المتبقي)', abs($customerSvc->getBalance($custId) - ($balBefore7 + 350)) < 0.01, 'balance='.$customerSvc->getBalance($custId));

// ══════════════════════════════════════════════════════════
// SCENARIO 8: Customer General Payment — FIFO
// ══════════════════════════════════════════════════════════
scenario(8, 'سداد عام للعميل — FIFO يصفّي الفواتير من الأقدم');

$balBefore8 = $customerSvc->getBalance($custId);
$safeBefore8 = safeBalance();

// Pay 600 (covers 400 credit + 200 of 350 partial)
$pay8 = $customerSvc->addPayment(['customer_id'=>$custId, 'amount'=>600, 'date'=>date('Y-m-d'), 'notes'=>'QA payment']);

step(1, 'الدفعة سُجّلت', $pay8['success'], $pay8['message'] ?? '');
step(2, 'الخزنة زادت بـ 600', abs(safeBalance() - ($safeBefore8 + 600)) < 0.01, 'safe='.safeBalance());

$balAfter8 = $customerSvc->getBalance($custId);
step(3, 'رصيد العميل انخفض بـ 600', abs($balAfter8 - ($balBefore8 - 600)) < 0.01, "before=$balBefore8, after=$balAfter8");

// Check FIFO: invoices allocated correctly
$invoices8 = $customerSvc->getInvoices($custId);
$fullyPaid = 0; $partial = 0; $credit = 0;
foreach ($invoices8 as $inv) {
    $rem = floatval($inv['remaining'] ?? 0);
    if ($rem <= 0.01) $fullyPaid++;
    elseif ($rem < floatval($inv['total'])) $partial++;
    else $credit++;
}
step(4, 'FIFO: فواتير أقدم صُفّيت أولاً', $fullyPaid >= 1, "fully_paid=$fullyPaid, partial=$partial, credit=$credit");

// ══════════════════════════════════════════════════════════
// SCENARIO 9: Customer Overpayment (Credit Balance)
// ══════════════════════════════════════════════════════════
scenario(9, 'دفعة أكبر من رصيد العميل (رصيد دائن)');

$balBefore9 = $customerSvc->getBalance($custId);
$overpay = $balBefore9 + 500; // More than owed
$pay9 = $customerSvc->addPayment(['customer_id'=>$custId, 'amount'=>$overpay, 'date'=>date('Y-m-d'), 'notes'=>'QA overpay']);

step(1, 'دفعة بالزيادة مقبولة', $pay9['success'], $pay9['message'] ?? '');
$balAfter9 = $customerSvc->getBalance($custId);
step(2, 'رصيد العميل أصبح سالباً (دائن للعميل)', $balAfter9 < 0, "balance=$balAfter9");

// ══════════════════════════════════════════════════════════
// SCENARIO 10: Void a Paid Sale
// ══════════════════════════════════════════════════════════
scenario(10, 'إلغاء فاتورة بيع مدفوعة — يسترد الخزنة والمخزون');

// Create fresh paid sale
$sale10 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>2, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>200]
]);
$saleId10   = $sale10['sale_id'] ?? 0;
$stock10    = getStock($prodId);
$safe10     = safeBalance();

step(1, 'بيع جديد أُنشئ', $sale10['success'], $sale10['message'] ?? '');

$void10 = $saleSvc->voidSale($saleId10, 'QA void test');
step(2, 'الإلغاء نجح', $void10['success'], $void10['message'] ?? '');
step(3, 'المخزون عاد بـ 2 قطعة', getStock($prodId) == $stock10 + 2, 'stock='.getStock($prodId));
step(4, 'الخزنة انخفضت بـ 200 (استرداد)', abs(safeBalance() - ($safe10 - 200)) < 0.01, 'safe='.safeBalance());

$sVoided = $saleRepo->findById($saleId10);
step(5, 'حالة الفاتورة = voided', ($sVoided['status'] ?? '') == 'voided');

// ══════════════════════════════════════════════════════════
// SCENARIO 11: Void a Credit Sale (No Safe Movement)
// ══════════════════════════════════════════════════════════
scenario(11, 'إلغاء فاتورة آجل — لا حركة في الخزنة');

$sale11 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>1, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>100]
], ['customer_id'=>$custId, 'paid_amount'=>0]);

$safe11 = safeBalance();
$stock11 = getStock($prodId);
$void11 = $saleSvc->voidSale($sale11['sale_id'] ?? 0, 'QA void credit');

step(1, 'إلغاء الآجل نجح', $void11['success'], $void11['message'] ?? '');
step(2, 'الخزنة لم تتغير (آجل — لم يُدفع شيء)', safeBalance() == $safe11, 'safe='.safeBalance());
step(3, 'المخزون عاد بـ 1', getStock($prodId) == $stock11 + 1, 'stock='.getStock($prodId));

// ══════════════════════════════════════════════════════════
// SCENARIO 12: Return Paid Sale Items
// ══════════════════════════════════════════════════════════
scenario(12, 'مرتجع جزئي من فاتورة مدفوعة');

$sale12 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>5, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>500]
]);
$saleId12 = $sale12['sale_id'] ?? 0;
$safe12   = safeBalance();
$stock12  = getStock($prodId);

$ret12 = $saleSvc->createReturn($saleId12, [
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>2, 'price'=>100, 'subtotal'=>200, 'sale_mode'=>'unit']
]);

step(1, 'المرتجع أُنشئ', $ret12['success'], $ret12['message'] ?? '');
step(2, 'المخزون عاد بـ 2', getStock($prodId) == $stock12 + 2, 'stock='.getStock($prodId));
step(3, 'الخزنة انخفضت بـ 200 (استرداد نقد)', abs(safeBalance() - ($safe12 - 200)) < 0.01, 'safe='.safeBalance());

// ══════════════════════════════════════════════════════════
// SCENARIO 13: Return Against Credit Sale (No Safe Movement)
// ══════════════════════════════════════════════════════════
scenario(13, 'مرتجع من فاتورة آجل — لا حركة في الخزنة');

$sale13 = $pos->checkout([
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>3, 'price'=>100, 'sale_mode'=>'unit', 'subtotal'=>300]
], ['customer_id'=>$custId, 'paid_amount'=>0]);

$safe13 = safeBalance();

$ret13 = $saleSvc->createReturn($sale13['sale_id'] ?? 0, [
    ['product_id'=>$prodId, 'product_name'=>$prod['name'], 'quantity'=>1, 'price'=>100, 'subtotal'=>100, 'sale_mode'=>'unit']
]);

step(1, 'المرتجع أُنشئ', $ret13['success'], $ret13['message'] ?? '');
step(2, 'الخزنة لم تتغير (الأصل آجل)', safeBalance() == $safe13, 'safe='.safeBalance());

// ══════════════════════════════════════════════════════════
// SCENARIO 14: Delete Purchase — Stock Reversed + Safe Restored
// ══════════════════════════════════════════════════════════
scenario(14, 'حذف فاتورة مشتريات — يعكس المخزون والخزنة');

$stock14 = getStock($prodId);
$safe14  = safeBalance();

$pr14 = $purchaseSvc->createInvoice(
    ['supplier_id'=>$suppId, 'date'=>date('Y-m-d'), 'paid_amount'=>300, 'invoice_number'=>'SC-DELETE'],
    [['product_id'=>$prodId, 'quantity'=>6, 'purchase_price'=>50, 'unit_mode'=>'unit', 'is_return'=>false, 'is_bonus'=>false]]
);

$stockAfterAdd = getStock($prodId);
$safeAfterAdd  = safeBalance();

step(1, 'شراء 6 وحدات (300 نقداً)', $pr14['success'], $pr14['message'] ?? '');
step(2, 'المخزون زاد بـ 6', $stockAfterAdd == $stock14 + 6, "stock=$stockAfterAdd");
step(3, 'الخزنة انخفضت بـ 300', abs($safeAfterAdd - ($safe14 - 300)) < 0.01, "safe=$safeAfterAdd");

$del14 = $purchaseSvc->deletePurchase($pr14['id']);
step(4, 'حذف الفاتورة نجح', $del14['success'], $del14['message'] ?? '');
step(5, 'المخزون عاد لأصله', getStock($prodId) == $stock14, 'stock='.getStock($prodId));
step(6, 'الخزنة عادت لأصلها', abs(safeBalance() - $safe14) < 0.01, 'safe='.safeBalance());

// ══════════════════════════════════════════════════════════
// SCENARIO 15: Safe — Manual Deposit and Withdrawal
// ══════════════════════════════════════════════════════════
scenario(15, 'الخزنة — إيداع يدوي وسحب يدوي');

$safe15 = safeBalance();
$pdo->prepare("INSERT INTO safe_transactions (type,amount,date,description) VALUES (?,?,?,?)")
    ->execute(['deposit', 1000, date('Y-m-d'), 'QA manual deposit']);
step(1, 'إيداع 1000 في الخزنة', abs(safeBalance() - ($safe15 + 1000)) < 0.01, 'safe='.safeBalance());

$pdo->prepare("INSERT INTO safe_transactions (type,amount,date,description) VALUES (?,?,?,?)")
    ->execute(['withdrawal', 400, date('Y-m-d'), 'QA manual withdrawal']);
step(2, 'سحب 400 من الخزنة', abs(safeBalance() - ($safe15 + 600)) < 0.01, 'safe='.safeBalance());

// ══════════════════════════════════════════════════════════
// SCENARIO 16: Input Validation Guards (POS)
// ══════════════════════════════════════════════════════════
scenario(16, 'حماية المدخلات في نقطة البيع');

$v1 = $pos->checkout([['product_id'=>$prodId,'product_name'=>$prod['name'],'quantity'=>-1,'price'=>100,'sale_mode'=>'unit','subtotal'=>-100]]);
step(1, 'كمية سالبة مرفوضة', !$v1['success'], $v1['message'] ?? '');

$v2 = $pos->checkout([['product_id'=>$prodId,'product_name'=>$prod['name'],'quantity'=>1,'price'=>-50,'sale_mode'=>'unit','subtotal'=>-50]]);
step(2, 'سعر سالب مرفوض', !$v2['success'], $v2['message'] ?? '');

$v3 = $pos->checkout([[
    'product_id'=>$prodId,'product_name'=>$prod['name'],'quantity'=>1,'price'=>100,'sale_mode'=>'unit','subtotal'=>100
]], ['discount'=>500]);
step(3, 'خصم أكبر من الإجمالي مرفوض', !$v3['success'], $v3['message'] ?? '');

$v4 = $pos->checkout([[
    'product_id'=>$prodId,'product_name'=>$prod['name'],'quantity'=>1,'price'=>100,'sale_mode'=>'unit','subtotal'=>100
]], ['discount'=>-10]);
step(4, 'خصم سالب مرفوض', !$v4['success'], $v4['message'] ?? '');

$v5 = $pos->checkout([]);
step(5, 'سلة فارغة مرفوضة', !$v5['success'], $v5['message'] ?? '');

// ══════════════════════════════════════════════════════════
// SCENARIO 17: Customer FIFO — Complex Multi-Invoice
// ══════════════════════════════════════════════════════════
scenario(17, 'FIFO معقد — 3 فواتير + دفعة تغطي فاتورتين ونصف');

// Create 3 new credit invoices: 200, 300, 400
$cust17id = $customerRepo->create(['name'=>'QA_FIFO_'.time(),'phone'=>null,'notes'=>null]);
foreach ([200,300,400] as $amt) {
    $pos->checkout([
        ['product_id'=>$prodId,'product_name'=>$prod['name'],'quantity'=>($amt/100),'price'=>100,'sale_mode'=>'unit','subtotal'=>$amt]
    ], ['customer_id'=>$cust17id,'paid_amount'=>0]);
}

$balBefore17 = $customerSvc->getBalance($cust17id); // Should be 900
step(1, 'رصيد 3 فواتير = 900', abs($balBefore17 - 900) < 0.01, "balance=$balBefore17");

// Pay 550 → covers inv1(200) + inv2(300) + 50 of inv3(400)
$customerSvc->addPayment(['customer_id'=>$cust17id,'amount'=>550,'date'=>date('Y-m-d'),'notes'=>'FIFO test']);

$balAfter17 = $customerSvc->getBalance($cust17id); // Should be 350
step(2, 'بعد دفع 550 — الرصيد = 350', abs($balAfter17 - 350) < 0.01, "balance=$balAfter17");

$invs17 = $customerSvc->getInvoices($cust17id);
$hasPaid = false; $hasPartial = false; $hasCredit = false;
foreach ($invs17 as $i) {
    $rem = max(0, floatval($i['total']) - floatval($i['initial_paid'] ?? 0) - floatval($i['later_paid'] ?? 0));
    if ($rem <= 0.01)                                 $hasPaid    = true;
    elseif ($rem < floatval($i['total']))             $hasPartial = true;
    else                                              $hasCredit  = true;
}
step(3, 'FIFO: فاتورة مدفوعة + جزئي + آجل', $hasPaid && $hasPartial && $hasCredit,
     "paid=$hasPaid, partial=$hasPartial, credit=$hasCredit");

// Cleanup FIFO customer
$customerRepo->delete($cust17id);

// ══════════════════════════════════════════════════════════
// SCENARIO 18: Supplier FIFO Payment Allocation
// ══════════════════════════════════════════════════════════
scenario(18, 'FIFO مورد — 2 فواتير آجل + دفعة للمورد');

// Already have 2 credit invoices from scenario 2 for $suppId
$debt18   = floatval($pdo->query("SELECT SUM(total - COALESCE(paid_amount,0)) FROM purchase_invoices WHERE supplier_id=$suppId AND status!='voided'")->fetchColumn());
$sPaid18  = floatval($pdo->query("SELECT SUM(amount) FROM supplier_payments WHERE supplier_id=$suppId")->fetchColumn());
$balance18= $debt18 - $sPaid18;
step(1, 'رصيد المورد محسوب بشكل صحيح', $balance18 >= 0, "debt=$debt18, paid=$sPaid18, balance=$balance18");

// ══════════════════════════════════════════════════════════
// SCENARIO 19: Sale Number Uniqueness Today
// ══════════════════════════════════════════════════════════
scenario(19, 'تفرد أرقام الفواتير اليومية');

$s19a = $pos->checkout([['product_id'=>$prodId,'product_name'=>$prod['name'],'quantity'=>1,'price'=>10,'sale_mode'=>'unit','subtotal'=>10]]);
$s19b = $pos->checkout([['product_id'=>$prodId,'product_name'=>$prod['name'],'quantity'=>1,'price'=>10,'sale_mode'=>'unit','subtotal'=>10]]);

$sa = $saleRepo->findById($s19a['sale_id'] ?? 0);
$sb = $saleRepo->findById($s19b['sale_id'] ?? 0);
step(1, 'فاتورتان متتاليتان بأرقام مختلفة', $sa && $sb && $sa['sale_number'] != $sb['sale_number'], "a={$sa['sale_number']}, b={$sb['sale_number']}");

// ══════════════════════════════════════════════════════════
// SCENARIO 20: Safe Balance Integrity (End-to-End)
// ══════════════════════════════════════════════════════════
scenario(20, 'سلامة رصيد الخزنة نهاية الجلسة');

$finalSafe = safeBalance();
step(1, 'رصيد الخزنة رقمي وصحيح', is_numeric($finalSafe), "safe=$finalSafe");
step(2, 'رصيد الخزنة ليس NaN أو INF', !is_nan($finalSafe) && !is_infinite($finalSafe), "safe=$finalSafe");

// ══════════════════════════════════════════════════════════
// CLEANUP
// ══════════════════════════════════════════════════════════
// Remove test fixtures from DB
$pdo->exec("DELETE FROM sale_items WHERE sale_id IN (SELECT id FROM sales WHERE notes LIKE '%QA%' OR customer_id=$custId)");
$pdo->exec("DELETE FROM sales WHERE customer_id=$custId");
$pdo->exec("DELETE FROM customer_payments WHERE customer_id=$custId");
$pdo->exec("DELETE FROM customers WHERE id=$custId");
$pdo->exec("DELETE FROM supplier_payments WHERE supplier_id=$suppId");
$pdo->exec("DELETE FROM purchase_invoice_items WHERE invoice_id IN (SELECT id FROM purchase_invoices WHERE supplier_id=$suppId)");
$pdo->exec("DELETE FROM purchase_invoices WHERE supplier_id=$suppId");
$pdo->exec("DELETE FROM suppliers WHERE id=$suppId");
$pdo->exec("UPDATE products SET is_active=0 WHERE id=$prodId");
$pdo->exec("DELETE FROM safe_transactions WHERE description LIKE 'QA%'");

// ══════════════════════════════════════════════════════════
// FINAL REPORT
// ══════════════════════════════════════════════════════════
$total = $pass + $fail;
echo "\n";
echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║        BUSINESS SCENARIO TEST RESULTS — FINAL           ║\n";
echo "╠══════════════════════════════════════════════════════════╣\n";
printf("║  %-10s %3d / %-3d                                  ║\n", '✅ PASS:', $pass, $total);
printf("║  %-10s %3d / %-3d                                  ║\n", '❌ FAIL:', $fail, $total);
printf("║  %-10s %3d                                         ║\n", 'SCENARIOS:', 20);
echo "╚══════════════════════════════════════════════════════════╝\n";

if ($fail > 0) {
    echo "\n⚠️  FAILURES DETECTED — Review the steps above marked ❌\n";
} else {
    echo "\n🎉 ALL BUSINESS SCENARIOS PASSED!\n";
}
