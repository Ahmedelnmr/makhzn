<?php
/**
 * Supplier Controller
 */

class SupplierController {
    private $supplierService;

    public function __construct() {
        $this->supplierService = new SupplierService();
    }

    public function index() {
        $search = $_GET['search'] ?? '';
        $suppliers = $this->supplierService->getAll($search);

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/suppliers/index.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    public function create() {
        $supplier = null;
        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/suppliers/form.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    public function edit() {
        $id = $_GET['id'] ?? 0;
        $supplier = $this->supplierService->findById($id);
        if (!$supplier) {
            header('Location: ?page=suppliers');
            exit;
        }

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/suppliers/form.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    public function save() {
        $data = $_POST;
        $id = $data['id'] ?? '';

        if ($id) {
            $result = $this->supplierService->update($id, $data);
        } else {
            $result = $this->supplierService->create($data);
        }

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            if ($result['success']) {
                Response::success($result);
            } else {
                Response::error($result['errors'] ?? 'خطأ');
            }
        } else {
            header('Location: ?page=suppliers');
            exit;
        }
    }

    public function delete() {
        $id = $_GET['id'] ?? $_POST['id'] ?? 0;
        $this->supplierService->delete($id);

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            Response::success(null, 'تم الحذف');
        } else {
            header('Location: ?page=suppliers');
            exit;
        }
    }

    /**
     * Supplier profile with purchase history + balance
     */
    public function profile() {
        $id = $_GET['id'] ?? 0;
        $supplier = $this->supplierService->findById($id);
        if (!$supplier) {
            header('Location: ?page=suppliers');
            exit;
        }

        $purchaseService = new PurchaseService();
        $purchases = $purchaseService->getAll($id);

        // Calculate balance (total unpaid from ALL active invoices minus ALL later payments)
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "SELECT COALESCE(SUM(total - COALESCE(paid_amount, total)), 0) as debt
             FROM purchase_invoices WHERE supplier_id = :id AND status != 'voided' AND type = 'purchase'"
        );
        $stmt->execute([':id' => $id]);
        $debt = floatval($stmt->fetchColumn());

        $stmt2 = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM supplier_payments WHERE supplier_id = :id");
        $stmt2->execute([':id' => $id]);
        $paidLater = floatval($stmt2->fetchColumn());

        // Supplier balance (without max(0, ...), allowing negative balance / credit for us)
        $supplierBalance = $debt - $paidLater;

        // FIFO Allocation for $purchases
        $totalPaymentsPool = $paidLater;
        
        usort($purchases, function($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        foreach ($purchases as &$inv) {
            $total = floatval($inv['total']);
            // FIX SU-01: NULL paid_amount means unpaid (not fully paid)
            $initialPaid = isset($inv['paid_amount']) && $inv['paid_amount'] !== null ? floatval($inv['paid_amount']) : 0;
            $owed = max(0, $total - $initialPaid);

            if ($totalPaymentsPool > 0) {
                if ($totalPaymentsPool >= $owed) {
                    $inv['later_paid'] = $owed;
                    $totalPaymentsPool -= $owed;
                } else {
                    $inv['later_paid'] = $totalPaymentsPool;
                    $totalPaymentsPool = 0;
                }
            } else {
                $inv['later_paid'] = 0;
            }
        }
        unset($inv);

        // Sort descending again for display
        usort($purchases, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        // Get supplier payments
        $stmt3 = $db->prepare(
            "SELECT sp.*, pi.invoice_number FROM supplier_payments sp LEFT JOIN purchase_invoices pi ON sp.invoice_id = pi.id WHERE sp.supplier_id = :id ORDER BY sp.created_at DESC"
        );
        $stmt3->execute([':id' => $id]);
        $supplierPayments = $stmt3->fetchAll();

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/suppliers/profile.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    /**
     * AJAX: Add supplier payment (deducts from safe)
     */
    public function addPayment() {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) $data = $_POST;

        if (empty($data['supplier_id']) || empty($data['amount']) || $data['amount'] <= 0) {
            Response::error('بيانات غير صحيحة');
            return;
        }

        $db = Database::getInstance();
        try {
            $db->beginTransaction();

            // 1. Record payment
            $stmt = $db->getConnection()->prepare(
                "INSERT INTO supplier_payments (supplier_id, invoice_id, amount, date, notes) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $data['supplier_id'],
                $data['invoice_id'] ?: null,
                $data['amount'],
                $data['date'] ?? date('Y-m-d'),
                $data['notes'] ?? null,
            ]);

            // 2. Deduct from safe
            $supplier = $this->supplierService->findById($data['supplier_id']);
            $supplierName = $supplier ? $supplier['name'] : 'مورد';
            $stmt2 = $db->getConnection()->prepare(
                "INSERT INTO safe_transactions (type, amount, date, description) VALUES (?, ?, ?, ?)"
            );
            $stmt2->execute([
                'purchase',
                $data['amount'],
                $data['date'] ?? date('Y-m-d'),
                "سداد مورد: {$supplierName}"
            ]);

            $db->commit();
            Response::success(null, 'تم تسجيل الدفعة بنجاح');
        } catch (Exception $e) {
            $db->rollBack();
            Response::error('خطأ: ' . $e->getMessage());
        }
    }
}
