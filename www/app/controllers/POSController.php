<?php
/**
 * POS Controller
 */

class POSController {
    private $posEngine;

    public function __construct() {
        $this->posEngine = new POSEngine();
    }

    /**
     * POS Main Screen
     */
    public function index() {
        $productService = new ProductService();
        $categories = $productService->getCategories();

        // Live Safe Balance
        $topbarSafeBalance = 0;
        try {
            $headerDb = Database::getInstance()->getConnection();
            $safeRow = $headerDb->query("
                SELECT 
                    SUM(CASE WHEN type IN ('deposit', 'opening', 'sale', 'purchase_refund') THEN amount ELSE 0 END) -
                    SUM(CASE WHEN type IN ('expense', 'withdrawal', 'advance', 'salary', 'purchase', 'refund') THEN amount ELSE 0 END) as balance
                FROM safe_transactions
            ")->fetch(PDO::FETCH_ASSOC);
            $topbarSafeBalance = floatval($safeRow['balance'] ?? 0);
        } catch (Exception $e) {}

        include APP_PATH . '/views/pos/index.php';
    }

    /**
     * API: Find product by barcode/PLU/ID
     */
    public function findProduct() {
        $query = $_GET['q'] ?? $_POST['q'] ?? '';
        if (empty($query)) {
            Response::error('أدخل باركود أو كود المنتج');
        }

        $product = $this->posEngine->findProduct($query);
        if ($product) {
            Response::success($product);
        } else {
            Response::error('المنتج غير موجود');
        }
    }

    /**
     * API: Find product by exact ID (Avoids barcode collision)
     */
    public function findProductById() {
        $id = $_GET['id'] ?? $_POST['id'] ?? 0;
        $repo = new ProductRepository();
        $product = $repo->findById((int)$id);
        
        if ($product && $product['is_active']) {
            Response::success($product);
        } else {
            Response::error('المنتج غير موجود أو موقوف');
        }
    }

    /**
     * API: Search products
     */
    public function search() {
        $query = $_GET['q'] ?? '';
        // Return valid results even for empty query (initial load)
        $results = $this->posEngine->searchProducts($query);
        Response::success($results);
    }

    /**
     * API: Process checkout
     */
    public function checkout() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || empty($input['items'])) {
            Response::error('السلة فارغة');
        }

        $result = $this->posEngine->checkout(
            $input['items'],
            [
                'discount' => $input['discount'] ?? 0,
                'payment_method' => $input['payment_method'] ?? 'cash',
                'notes' => $input['notes'] ?? '',
                'customer_id' => $input['customer_id'] ?? null,
                'paid_amount' => isset($input['paid_amount']) ? floatval($input['paid_amount']) : null,
            ]
        );

        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message']);
        }
    }
}
