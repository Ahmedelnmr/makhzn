<?php
/**
 * Customer Service - Business Logic Layer
 */

class CustomerService {
    private $customerRepo;

    public function __construct() {
        $this->customerRepo = new CustomerRepository();
    }

    public function getAll($search = '', $hasDebt = false) {
        return $this->customerRepo->getAll($search, $hasDebt);
    }

    public function findById($id) {
        return $this->customerRepo->findById($id);
    }

    public function getBalance($id) {
        return $this->customerRepo->getBalance($id);
    }

    public function getInvoices($id) {
        // Fetch chronological invoices
        $invoices = $this->customerRepo->getInvoices($id);
        
        // Fetch total general payments made by customer
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM customer_payments WHERE customer_id = :id");
        $stmt->execute([':id' => $id]);
        $totalPaymentsPool = floatval($stmt->fetchColumn());

        // FIFO Allocation
        foreach ($invoices as &$inv) {
            $total = floatval($inv['total']);
            $initialPaid = floatval($inv['initial_paid']);
            $owed = max(0, $total - $initialPaid);

            if ($totalPaymentsPool > 0) {
                if ($totalPaymentsPool >= $owed) {
                    // Fully paid from pool
                    $inv['later_paid'] = $owed;
                    $totalPaymentsPool -= $owed;
                } else {
                    // Partially paid from pool
                    $inv['later_paid'] = $totalPaymentsPool;
                    $totalPaymentsPool = 0;
                }
            } else {
                $inv['later_paid'] = 0;
            }
        }
        unset($inv);

        // Sort descending by date for display
        usort($invoices, function($a, $b) {
            return strtotime($b['datetime']) - strtotime($a['datetime']);
        });

        return $invoices;
    }

    public function getPayments($id) {
        return $this->customerRepo->getPayments($id);
    }

    public function search($query) {
        return $this->customerRepo->search($query);
    }

    public function create($data) {
        $validator = new Validator($data);
        $validator->required('name', 'اسم العميل');

        if (!$validator->passes()) {
            return ['success' => false, 'errors' => $validator->errors()];
        }

        $id = $this->customerRepo->create($data);
        return ['success' => true, 'id' => $id];
    }

    public function update($id, $data) {
        $validator = new Validator($data);
        $validator->required('name', 'اسم العميل');

        if (!$validator->passes()) {
            return ['success' => false, 'errors' => $validator->errors()];
        }

        $this->customerRepo->update($id, $data);
        return ['success' => true];
    }

    public function delete($id) {
        $balance = $this->getBalance($id);
        if ($balance > 0.01) {
            return [
                'success' => false, 
                'message' => 'لا يمكن حذف العميل نظراً لوجود مديونية مستحقة عليه قدرها ' . number_format($balance, 2) . ' ج.م. يجب سداد المديونية أولاً.'
            ];
        }
        $invoices = $this->customerRepo->getInvoices($id);
        if (!empty($invoices)) {
            return [
                'success' => false, 
                'message' => 'لا يمكن حذف هذا العميل لوجود فواتير مسجلة باسمه في النظام. يمكنك تعديل بياناته.'
            ];
        }
        $this->customerRepo->delete($id);
        return ['success' => true];
    }

    /**
     * Record a payment from customer → enters safe as deposit
     */
    public function addPayment($data) {
        if (empty($data['customer_id']) || empty($data['amount']) || $data['amount'] <= 0) {
            return ['success' => false, 'message' => 'بيانات الدفعة غير صحيحة'];
        }

        $db = Database::getInstance();

        try {
            $db->beginTransaction();

            // 1. Record payment as general payment (no sale_id)
            $data['sale_id'] = null; // Always general
            $paymentId = $this->customerRepo->addPayment($data);

            // 2. Add to safe (deposit)
            $customer = $this->customerRepo->findById($data['customer_id']);
            $customerName = $customer ? $customer['name'] : 'عميل';

            $stmt = $db->getConnection()->prepare(
                "INSERT INTO safe_transactions (type, amount, date, description) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([
                'deposit',
                $data['amount'],
                $data['date'] ?? date('Y-m-d'),
                "دفعة من عميل: {$customerName}"
            ]);

            $db->commit();
            return ['success' => true, 'id' => $paymentId];

        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'خطأ: ' . $e->getMessage()];
        }
    }

    public function count() {
        return $this->customerRepo->count();
    }
}
