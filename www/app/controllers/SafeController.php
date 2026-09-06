<?php


class SafeController {
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Check Authentication
    private function checkAuth() {
        // index.php already populates $_SESSION, so we just read it.
        return isset($_SESSION['safe_unlocked']) && $_SESSION['safe_unlocked'] === true;
    }

    public function unlock() {
        @session_start();
        $pwd = $_POST['password'] ?? '';
        $configFile = APP_PATH . '/config/safe_password.json';
        $config = file_exists($configFile) ? json_decode(file_get_contents($configFile), true) : ['password' => '123'];
        
        if ($pwd === $config['password']) {
            $_SESSION['safe_unlocked'] = true;
            session_write_close();
            header('Location: ?page=safe');
        } else {
            session_write_close();
            header('Location: ?page=safe&error=1');
        }
        exit;
    }

    public function lock() {
        @session_start();
        unset($_SESSION['safe_unlocked']);
        session_write_close();
        header('Location: ?page=safe');
        exit;
    }

    public function changePassword() {
        header('Content-Type: application/json');
        if (!$this->checkAuth()) {
            echo json_encode(['success' => false, 'message' => 'غير مصرح لك']);
            return;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $newPwd = $data['new_password'] ?? '';
        if (empty($newPwd)) {
            echo json_encode(['success' => false, 'message' => 'كلمة المرور فارغة']);
            return;
        }
        $configFile = APP_PATH . '/config/safe_password.json';
        file_put_contents($configFile, json_encode(['password' => $newPwd]));
        echo json_encode(['success' => true, 'message' => 'تم تغيير كلمة المرور بنجاح']);
    }

    // Dashboard & Transactions List
    public function index() {
        if (!$this->checkAuth()) {
            require APP_PATH . '/views/layout/header.php';
            require APP_PATH . '/views/safe/auth.php';
            require APP_PATH . '/views/layout/footer.php';
            return;
        }

        // Handle filter
        $month = $_GET['month'] ?? date('Y-m');
        $type = $_GET['type'] ?? '';
        
        $sql = "SELECT t.*, e.name as employee_name 
                FROM safe_transactions t 
                LEFT JOIN employees e ON t.employee_id = e.id 
                WHERE strftime('%Y-%m', t.date) = :month ";
                
        $params = [':month' => $month];
        
        if (!empty($type)) {
            $sql .= " AND t.type = :type";
            $params[':type'] = $type;
        }
        
        $sql .= " ORDER BY t.date DESC, t.id DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate Balance (Total)
        $balance = $this->calculateCurrentBalance();
        
        // Employees for dropdown
        $empStmt = $this->db->query("SELECT * FROM employees WHERE is_active = 1 ORDER BY name ASC");
        $employees = $empStmt->fetchAll(PDO::FETCH_ASSOC);

        // Customers for dropdown
        $custStmt = $this->db->query("SELECT id, name, phone FROM customers WHERE is_active = 1 ORDER BY name ASC");
        $customers = $custStmt->fetchAll(PDO::FETCH_ASSOC);
        
        require APP_PATH . '/views/layout/header.php';
        require APP_PATH . '/views/safe/index.php';
        require APP_PATH . '/views/layout/footer.php';
    }
    
    // Get Current Balance
    private function calculateCurrentBalance() {
        // Sum deposits - Sum withdrawals
        $sql = "SELECT 
                    SUM(CASE WHEN type IN ('deposit', 'opening', 'sale', 'purchase_refund') THEN amount ELSE 0 END) as total_in,
                    SUM(CASE WHEN type IN ('expense', 'withdrawal', 'advance', 'salary', 'purchase', 'refund') THEN amount ELSE 0 END) as total_out
                FROM safe_transactions";
                
        $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
        return ($row['total_in'] ?? 0) - ($row['total_out'] ?? 0);
    }
    
    // Add Transaction
    public function store() {
        header('Content-Type: application/json');
        
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            
            // Validation
            if (empty($data['amount']) || empty($data['type'])) {
                echo json_encode(['success' => false, 'message' => 'البيانات غير مكتملة']);
                return;
            }
            
            $type = $data['type'];
            $amount = floatval($data['amount']);
            $date = $data['date'] ?? date('Y-m-d');
            $desc = trim($data['description'] ?? '');
            $empId = !empty($data['employee_id']) ? $data['employee_id'] : null;
            $custId = !empty($data['customer_id']) ? $data['customer_id'] : null;

            // Whitelist allowed manual transaction types
            $allowedTypes = ['deposit', 'withdrawal', 'expense', 'advance', 'salary', 'opening', 'customer_settlement', 'advance_repay'];
            if (!in_array($type, $allowedTypes)) {
                echo json_encode(['success' => false, 'message' => 'نوع العملية غير صحيح']);
                return;
            }

            if ($amount <= 0) {
                echo json_encode(['success' => false, 'message' => 'المبلغ يجب أن يكون أكبر من صفر']);
                return;
            }

            // Customer Debt Settlement
            if ($type === 'customer_settlement') {
                if (empty($custId)) {
                    echo json_encode(['success' => false, 'message' => 'يجب اختيار العميل']);
                    return;
                }
                $cust = $this->db->query("SELECT name FROM customers WHERE id = " . intval($custId))->fetch(PDO::FETCH_ASSOC);
                $custName = $cust ? $cust['name'] : 'عميل #' . $custId;

                $this->db->beginTransaction();
                // 1. Record customer payment
                $pStmt = $this->db->prepare("INSERT INTO customer_payments (customer_id, amount, payment_date, payment_method, notes) VALUES (?, ?, ?, 'cash', ?)");
                $pStmt->execute([$custId, $amount, $date, $desc ?: 'تسوية مديونية من الخزينة']);
                
                // 2. Deposit into safe
                $safeDesc = "تسوية مديونية عميل: " . $custName . ($desc ? " ({$desc})" : "");
                $sStmt = $this->db->prepare("INSERT INTO safe_transactions (type, amount, date, description) VALUES ('deposit', ?, ?, ?)");
                $sStmt->execute([$amount, $date, $safeDesc]);
                $this->db->commit();

                echo json_encode(['success' => true, 'message' => 'تم تسجيل سداد المديونية وإيداع المبلغ بالخزينة بنجاح']);
                return;
            }

            // Employee Advance Repay (Employee returns advance cash into safe)
            if ($type === 'advance_repay') {
                if (empty($empId)) {
                    echo json_encode(['success' => false, 'message' => 'يجب اختيار الموظف']);
                    return;
                }
                $emp = $this->db->query("SELECT name FROM employees WHERE id = " . intval($empId))->fetch(PDO::FETCH_ASSOC);
                $empName = $emp ? $emp['name'] : 'موظف #' . $empId;

                $safeDesc = "سداد / تسوية سلفة موظف: " . $empName . ($desc ? " ({$desc})" : "");
                $stmt = $this->db->prepare("INSERT INTO safe_transactions (type, amount, date, description, employee_id) VALUES ('deposit', ?, ?, ?, ?)");
                $stmt->execute([$amount, $date, $safeDesc, $empId]);

                echo json_encode(['success' => true, 'message' => 'تم تسجيل سداد السلفة وإيداع المبلغ بالخزينة بنجاح']);
                return;
            }
            
            // Logic Check for Advances and Salary
            if (($type === 'advance' || $type === 'salary') && empty($empId)) {
                echo json_encode(['success' => false, 'message' => 'يجب اختيار الموظف']);
                return;
            }
            
            // Record in Safe (always positive amount)
            $stmt = $this->db->prepare("INSERT INTO safe_transactions (type, amount, date, description, employee_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$type, abs($amount), $date, $desc, $empId]);
            
            echo json_encode(['success' => true, 'message' => 'تم تسجيل العملية بنجاح']);
            
        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            echo json_encode(['success' => false, 'message' => 'خطأ: ' . $e->getMessage()]);
        }
    }
    
    // Delete Transaction - disabled
    public function delete() {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'تم إيقاف حذف حركات الخزينة لضمان سلامة التدقيق المالي ومطابقة الأرصدة.']);
    }
}
