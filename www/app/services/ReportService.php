<?php
/**
 * Report Service - Business Logic Layer
 */

class ReportService {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Daily sales report
     */
    public function dailySales($date = null) {
        $date = $date ?: date('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT s.id, s.sale_number, s.datetime, s.total, s.payment_method,
                    COUNT(si.id) as item_count
             FROM sales s
             LEFT JOIN sale_items si ON s.id = si.sale_id
             WHERE date(s.datetime) = :date AND s.status != 'voided' AND s.type IN ('sale', 'return')
             GROUP BY s.id
             ORDER BY s.datetime DESC"
        );
        $stmt->execute([':date' => $date]);
        $sales = $stmt->fetchAll();

        // Summary
        $summaryStmt = $this->db->prepare(
            "SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total,
                    COALESCE(SUM(discount), 0) as discount
             FROM sales WHERE date(datetime) = :date AND status != 'voided' AND type IN ('sale', 'return')"
        );
        $summaryStmt->execute([':date' => $date]);
        $summary = $summaryStmt->fetch();

        return ['sales' => $sales, 'summary' => $summary, 'date' => $date];
    }

    /**
     * Sales report by date range
     */
    public function salesByRange($dateFrom, $dateTo) {
        $stmt = $this->db->prepare(
            "SELECT date(datetime) as sale_date, COUNT(*) as count, SUM(total) as total
             FROM sales 
             WHERE date(datetime) >= :from AND date(datetime) <= :to AND status != 'voided' AND type IN ('sale', 'return')
             GROUP BY date(datetime)
             ORDER BY sale_date DESC"
        );
        $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
        $daily = $stmt->fetchAll();

        $totalStmt = $this->db->prepare(
            "SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total
             FROM sales WHERE date(datetime) >= :from AND date(datetime) <= :to AND status != 'voided' AND type IN ('sale', 'return')"
        );
        $totalStmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
        $totals = $totalStmt->fetch();

        return ['daily' => $daily, 'totals' => $totals];
    }

    /**
     * Top selling products
     */
    public function topProducts($limit = 20, $dateFrom = null, $dateTo = null) {
        $sql = "SELECT si.product_id, si.product_name, 
                       SUM(si.quantity) as total_qty, SUM(si.subtotal) as total_revenue,
                       COUNT(DISTINCT si.sale_id) as sale_count
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                WHERE s.status != 'voided' AND s.type IN ('sale', 'return')";
        $params = [];

        if ($dateFrom) {
            $sql .= " AND date(s.datetime) >= :from";
            $params[':from'] = $dateFrom;
            if ($dateTo) {
                $sql .= " AND date(s.datetime) <= :to";
                $params[':to'] = $dateTo;
            }
        }

        $sql .= " GROUP BY si.product_id, si.product_name
                   ORDER BY total_qty DESC LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Least selling products
     */
    public function leastProducts($limit = 20) {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.name, p.stock_quantity,
                    COALESCE(SUM(CASE WHEN s.status != 'voided' AND s.type IN ('sale', 'return') THEN si.quantity ELSE 0 END), 0) as total_sold
             FROM products p
             LEFT JOIN sale_items si ON p.id = si.product_id
             LEFT JOIN sales s ON si.sale_id = s.id
             WHERE p.is_active = 1
             GROUP BY p.id
             ORDER BY total_sold ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Low stock report
     */
    public function lowStock() {
        $stmt = $this->db->prepare(
            "SELECT * FROM products 
             WHERE is_active = 1 AND stock_quantity <= min_stock AND min_stock > 0
             ORDER BY (stock_quantity / CASE WHEN min_stock > 0 THEN min_stock ELSE 1 END) ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Purchases per supplier
     */
    public function purchasesBySupplier($dateFrom = null, $dateTo = null) {
        $joinConditions = "s.id = pi.supplier_id";
        $params = [];

        if ($dateFrom) {
            $joinConditions .= " AND pi.date >= :from";
            $params[':from'] = $dateFrom;
        }
        if ($dateTo) {
            $joinConditions .= " AND pi.date <= :to";
            $params[':to'] = $dateTo;
        }

        $sql = "SELECT s.id, s.name, COUNT(pi.id) as invoice_count, COALESCE(SUM(pi.total), 0) as total
                FROM suppliers s
                LEFT JOIN purchase_invoices pi ON {$joinConditions}
                WHERE s.is_active = 1
                GROUP BY s.id ORDER BY total DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Stock movement history
     */
    public function stockMovements($productId = null, $type = '', $limit = 100) {
        $sql = "SELECT sm.*, p.name as product_name 
                FROM stock_movements sm 
                LEFT JOIN products p ON sm.product_id = p.id 
                WHERE 1=1";
        $params = [];

        if ($productId) {
            $sql .= " AND sm.product_id = :product_id";
            $params[':product_id'] = $productId;
        }
        if ($type) {
            $sql .= " AND sm.type = :type";
            $params[':type'] = $type;
        }

        $sql .= " ORDER BY sm.created_at DESC LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Dashboard summary
     */
    public function dashboardSummary() {
        // Today's sales
        $todayStmt = $this->db->prepare(
            "SELECT COUNT(*) as sales_count, COALESCE(SUM(total), 0) as sales_total
             FROM sales WHERE date(datetime) = date('now', 'localtime') AND status != 'voided' AND type IN ('sale', 'return')"
        );
        $todayStmt->execute();
        $today = $todayStmt->fetch();

        // Product count
        $prodStmt = $this->db->prepare("SELECT COUNT(*) FROM products WHERE is_active = 1");
        $prodStmt->execute();
        $productCount = $prodStmt->fetchColumn();

        // Low stock count
        $lowStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= min_stock AND min_stock > 0"
        );
        $lowStmt->execute();
        $lowStockCount = $lowStmt->fetchColumn();

        // Monthly sales
        $monthStmt = $this->db->prepare(
            "SELECT COALESCE(SUM(total), 0) as total FROM sales 
             WHERE strftime('%Y-%m', datetime) = strftime('%Y-%m', 'now', 'localtime') AND status != 'voided' AND type IN ('sale', 'return')"
        );
        $monthStmt->execute();
        $monthTotal = $monthStmt->fetchColumn();

        // Yearly sales
        $yearStmt = $this->db->prepare(
            "SELECT COALESCE(SUM(total), 0) as total FROM sales 
             WHERE strftime('%Y', datetime) = strftime('%Y', 'now', 'localtime') AND status != 'voided' AND type IN ('sale', 'return')"
        );
        $yearStmt->execute();
        $yearTotal = $yearStmt->fetchColumn();

        return [
            'today_sales_count' => $today['sales_count'],
            'today_sales_total' => $today['sales_total'],
            'product_count' => $productCount,
            'low_stock_count' => $lowStockCount,
            'month_total' => $monthTotal,
            'year_total' => $yearTotal,
        ];
    }

    /**
     * Financial Report (Detailed Cash Flow from Safe)
     */
    public function financialReport($dateFrom, $dateTo) {
        // 1. Total Sales from sales table (Actual Sales Volume)
        $salesStmt = $this->db->prepare("SELECT COALESCE(SUM(total), 0) FROM sales WHERE date(datetime) BETWEEN :from AND :to AND status != 'voided' AND type IN ('sale', 'return')");
        $salesStmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
        $totalSales = floatval($salesStmt->fetchColumn());

        // 2. Total Purchases from purchase_invoices table (Actual Purchases Volume)
        $purchStmt = $this->db->prepare("SELECT COALESCE(SUM(total), 0) FROM purchase_invoices WHERE type = 'purchase' AND status != 'voided' AND date(date) BETWEEN :from AND :to");
        $purchStmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
        $totalPurchases = floatval($purchStmt->fetchColumn());
        
        // Subtract return invoices if any to get net purchases
        $returnPurchStmt = $this->db->prepare("SELECT COALESCE(SUM(total), 0) FROM purchase_invoices WHERE type = 'return' AND status != 'voided' AND date(date) BETWEEN :from AND :to");
        $returnPurchStmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
        $totalPurchases -= floatval($returnPurchStmt->fetchColumn());

        // 3. Safe Transactions (Actual Cash Flow)
        $safeStmt = $this->db->prepare("SELECT type, SUM(amount) as total FROM safe_transactions WHERE date(date) BETWEEN :from AND :to GROUP BY type");
        $safeStmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
        $safeRows = $safeStmt->fetchAll(PDO::FETCH_ASSOC);

        $safeCashIn = 0;
        $safeCashOut = 0;
        
        $breakdown = [
            'deposit' => 0,
            'sale' => 0,
            'opening' => 0,
            'withdrawal' => 0,
            'expense' => 0,
            'salary' => 0,
            'advance' => 0,
            'purchase' => 0
        ];

        foreach($safeRows as $row) {
            $amt = floatval($row['total']);
            $type = $row['type'];
            
            if (isset($breakdown[$type])) {
                $breakdown[$type] += $amt;
            } else {
                $breakdown[$type] = $amt;
            }
            
            if (in_array($type, ['sale', 'deposit', 'opening', 'purchase_refund'])) {
                $safeCashIn += $amt;
            } else {
                $safeCashOut += $amt;
            }
        }

        // Expenses that affect profit (general expenses + salaries + advances)
        $expensesForProfit = $breakdown['expense'] + $breakdown['salary'] + $breakdown['advance'];
        
        // Simple Profit Calculation
        $simpleProfit = $totalSales - $totalPurchases - $expensesForProfit;

        return [
            'totals' => [
                'total_sales' => $totalSales,
                'total_purchases' => $totalPurchases,
                'expenses_for_profit' => $expensesForProfit,
                'simple_profit' => $simpleProfit,
                'safe_cash_in' => $safeCashIn,
                'safe_cash_out' => $safeCashOut,
                'breakdown' => $breakdown
            ]
        ];
    }
}

