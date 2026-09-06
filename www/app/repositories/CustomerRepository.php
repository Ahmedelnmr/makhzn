<?php
/**
 * Customer Repository - Data Access Layer
 */

class CustomerRepository {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all customers with optional filters
     */
    public function getAll($search = '', $hasDebt = false) {
        $sql = "SELECT c.*, 
                COALESCE(
                    (SELECT SUM(s.total - COALESCE(s.paid_amount, 0)) FROM sales s WHERE s.customer_id = c.id AND s.status != 'voided'), 0
                ) -
                COALESCE(
                    (SELECT SUM(cp.amount) FROM customer_payments cp WHERE cp.customer_id = c.id), 0
                ) as balance,
                (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.id AND s.status != 'voided') as invoice_count
                FROM customers c WHERE c.is_active = 1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND c.name LIKE :search";
            $params[':search'] = "%$search%";
        }

        if ($hasDebt) {
            $sql .= " HAVING balance > 0";
        }

        $sql .= " ORDER BY c.name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Find customer by ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Get customer balance (outstanding debt)
     */
    public function getBalance($customerId) {
        // Total unpaid from sales at the time of purchase
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(total - COALESCE(paid_amount, 0)), 0) as total_debt
             FROM sales WHERE customer_id = :id AND status != 'voided'"
        );
        $stmt->execute([':id' => $customerId]);
        $debt = floatval($stmt->fetchColumn());

        // Total later payments
        $stmt2 = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM customer_payments WHERE customer_id = :id"
        );
        $stmt2->execute([':id' => $customerId]);
        $payments = floatval($stmt2->fetchColumn());

        // Negative balance means customer has credit (paid more than owed)
        return $debt - $payments;
    }

    /**
     * Get customer invoices (sales)
     */
    public function getInvoices($customerId) {
        $stmt = $this->db->prepare(
            "SELECT s.*, 
                    COALESCE(s.paid_amount, 0) as initial_paid
             FROM sales s 
             WHERE s.customer_id = :id AND s.status != 'voided'
             ORDER BY s.datetime ASC"
        );
        $stmt->execute([':id' => $customerId]);
        return $stmt->fetchAll();
    }

    /**
     * Get customer payments
     */
    public function getPayments($customerId) {
        $stmt = $this->db->prepare(
            "SELECT cp.*, s.sale_number 
             FROM customer_payments cp
             LEFT JOIN sales s ON cp.sale_id = s.id
             WHERE cp.customer_id = :id
             ORDER BY cp.created_at DESC"
        );
        $stmt->execute([':id' => $customerId]);
        return $stmt->fetchAll();
    }

    /**
     * Create customer
     */
    public function create($data) {
        $stmt = $this->db->prepare(
            "INSERT INTO customers (name, phone, notes) VALUES (:name, :phone, :notes)"
        );
        $stmt->execute([
            ':name' => $data['name'],
            ':phone' => $data['phone'] ?? null,
            ':notes' => $data['notes'] ?? null,
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Update customer
     */
    public function update($id, $data) {
        $stmt = $this->db->prepare(
            "UPDATE customers SET name = :name, phone = :phone, notes = :notes, updated_at = datetime('now','localtime') WHERE id = :id"
        );
        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':phone' => $data['phone'] ?? null,
            ':notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Soft delete
     */
    public function delete($id) {
        $stmt = $this->db->prepare("UPDATE customers SET is_active = 0, updated_at = datetime('now','localtime') WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Add a payment
     */
    public function addPayment($data) {
        $stmt = $this->db->prepare(
            "INSERT INTO customer_payments (customer_id, sale_id, amount, date, notes) 
             VALUES (:customer_id, :sale_id, :amount, :date, :notes)"
        );
        $stmt->execute([
            ':customer_id' => $data['customer_id'],
            ':sale_id' => !empty($data['sale_id']) ? $data['sale_id'] : null,
            ':amount' => $data['amount'],
            ':date' => $data['date'] ?? date('Y-m-d'),
            ':notes' => $data['notes'] ?? null,
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Search customers (for POS autocomplete)
     */
    public function search($query, $limit = 10) {
        $stmt = $this->db->prepare(
            "SELECT id, name, phone FROM customers WHERE is_active = 1 AND name LIKE :q ORDER BY name ASC LIMIT :limit"
        );
        $stmt->bindValue(':q', "%$query%", PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count active customers
     */
    public function count() {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM customers WHERE is_active = 1");
        $stmt->execute();
        return $stmt->fetchColumn();
    }
}
