<?php
/**
 * Dashboard Controller - Next-Gen Executive View
 */

class DashboardController {
    private $reportService;

    public function __construct() {
        $this->reportService = new ReportService();
    }

    public function index() {
        $summary = $this->reportService->dashboardSummary();
        $lowStock = $this->reportService->lowStock();
        $recentSales = (new SaleRepository())->getAll('', '', 7);
        
        // Live Warehouse Valuation & Stock Breakdown
        $inventoryService = new InventoryService();
        $inventorySummary = $inventoryService->getSummary();
        
        // Treasury / Safe Live Cash Metrics
        $db = Database::getInstance()->getConnection();
        $safeRow = $db->query("
            SELECT 
                SUM(CASE WHEN type IN ('deposit', 'opening', 'sale', 'purchase_refund') THEN amount ELSE 0 END) -
                SUM(CASE WHEN type IN ('expense', 'withdrawal', 'advance', 'salary', 'purchase', 'refund') THEN amount ELSE 0 END) as balance,
                SUM(CASE WHEN type IN ('deposit', 'opening', 'sale', 'purchase_refund') AND date(date) = date('now', 'localtime') THEN amount ELSE 0 END) as today_in,
                SUM(CASE WHEN type IN ('expense', 'withdrawal', 'advance', 'salary', 'purchase', 'refund') AND date(date) = date('now', 'localtime') THEN amount ELSE 0 END) as today_out
            FROM safe_transactions
        ")->fetch(PDO::FETCH_ASSOC);

        $safeBalance = floatval($safeRow['balance'] ?? 0);
        $safeTodayIn = floatval($safeRow['today_in'] ?? 0);
        $safeTodayOut = floatval($safeRow['today_out'] ?? 0);

        // Near Expiry Drugs Watchlist (Critical for Veterinary Wholesale)
        $nearExpiryItems = [];
        try {
            $nearExpiryStmt = $db->query("
                SELECT id, name, stock_quantity, expiry_date, sale_price_unit, category 
                FROM products 
                WHERE is_active = 1 
                  AND expiry_date IS NOT NULL 
                  AND expiry_date != '' 
                  AND date(expiry_date) <= date('now', '+120 days')
                ORDER BY date(expiry_date) ASC 
                LIMIT 5
            ");
            if ($nearExpiryStmt) {
                $nearExpiryItems = $nearExpiryStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            $nearExpiryItems = [];
        }

        // Active Partner Counts
        $customerCount = (new CustomerRepository())->count();
        $supplierCount = (new SupplierRepository())->count();
        
        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/dashboard/index.php';
        include APP_PATH . '/views/layout/footer.php';
    }
}

