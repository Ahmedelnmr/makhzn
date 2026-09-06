<?php
/**
 * Sale Controller
 */

class SaleController {
    private $saleService;

    public function __construct() {
        $this->saleService = new SaleService();
    }

    public function index() {
        $dateFrom = $_GET['date_from'] ?? date('Y-m-d');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        $sales = $this->saleService->getAll($dateFrom, $dateTo);
        $todaySummary = $this->saleService->getTodaySummary();

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/sales/index.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    public function view() {
        $id = $_GET['id'] ?? 0;
        $sale = $this->saleService->findById($id);
        if (!$sale) {
            header('Location: ?page=sales');
            exit;
        }

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            Response::success($sale);
            exit;
        }

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/sales/receipt.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    /**
     * API: Get sale details
     */
    /**
     * API: Get sale details
     */
    public function get() {
        $id = $_GET['id'] ?? 0;
        $sale = $this->saleService->findById($id);
        if ($sale) {
            Response::success($sale);
        } else {
            Response::error('الفاتورة غير موجودة');
        }
    }

    /**
     * Delete disabled - sales invoices are immutable
     */
    public function delete() {
        header('Location: ?page=sales&error=' . urlencode('تم إيقاف حذف الفواتير للحفاظ على التدقيق المالي ومطابقة الخزينة. يرجى استخدام زر (مرتجع) لإرجاع الأصناف نظامياً.'));
        exit;
    }

    /**
     * Edit Form disabled - sales invoices are immutable
     */
    public function edit_form() {
        header('Location: ?page=sales&error=' . urlencode('تم إيقاف التعديل المباشر للفواتير للحفاظ على التدقيق المالي. يرجى استخدام زر (مرتجع) لإرجاع الأصناف.'));
        exit;
    }

    /**
     * Handle Update Request - disabled
     */
    public function update() {
        header('Location: ?page=sales&error=' . urlencode('التعديل المباشر غير متاح.'));
        exit;
    }

    /**
     * Handle Update Request -> Now Edit as New
     * Kept for backward compatibility or direct edits if needed, 
     * but we will mostly use edit_as_new
     */
    public function update_as_new_deprecated() { // Renamed to avoid redeclaration
        // ... (existing implementation or deprecated)
        // We can just redirect to edit_as_new if we want to enforce the new flow
        // But let's leave valid update logic if it exists, or just use edit_as_new
        $this->edit_as_new();
    }

    /**
     * Edit as New (Void original -> Load into POS)
     */
    public function edit_as_new() {
        $id = $_GET['id'] ?? $_POST['sale_id'] ?? 0;
        $sale = $this->saleService->findById($id);
        
        if (!$sale || $sale['status'] === 'voided') {
             header('Location: ?page=sales&error=' . urlencode('الفاتورة غير متاحة للتعديل'));
             exit;
        }

        // 1. Void the original sale
        $result = $this->saleService->voidSale($id, 'تعديل الفاتورة');
        if (!$result['success']) {
             header('Location: ?page=sales&error=' . urlencode($result['message']));
             exit;
        }

        // 2. Prepare Items for POS
        // Format: {id, name, price, qty, type, ...}
        $cartItems = [];
        foreach ($sale['items'] as $item) {
            $cartItems[] = [
                'product_id' => $item['product_id'],
                'product_name' => $item['product_name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'unit_type' => $item['unit_type'],
                // We need to fetch product to be safe? 
                // Or just trust sale record. Trust record is okay for re-edit.
                // But POS needs barcode to find product? 
                // POSEngine mostly uses ID or Barcode.
                // POS JS cart uses: id, name, price, qty.
            ];
        }

        // 3. Inject JS to save to localStorage and Redirect
        // We render a temporary view to handle the frontend handover
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>جاري التحويل...</title>
        </head>
        <body>
            <script>
                // format items for POS cart
                var items = <?= json_encode($cartItems) ?>;
                var cart = [];
                items.forEach(function(item) {
                    cart.push({
                        id: item.product_id,
                        name: item.product_name,
                        price: item.price,
                        qty: item.quantity,
                        type: 'unit' // Default
                    });
                });
                
                localStorage.setItem('pos_cart', JSON.stringify(cart));
                localStorage.setItem('pos_edit_mode', '1');
                window.location.href = '?page=pos';
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    /**
     * Void Sale
     */
    public function void() {
        $id = $_GET['id'] ?? 0;
        $result = $this->saleService->voidSale($id);
        
        if ($result['success']) {
            header('Location: ?page=sales&msg=voided');
        } else {
            header('Location: ?page=sales&error=' . urlencode($result['message']));
        }
        exit;
    }

    /**
     * Show Return Form
     */
    public function return_form() {
        $id = $_GET['id'] ?? 0;
        $sale = $this->saleService->findById($id);
        
        if (!$sale) {
            header('Location: ?page=sales&error=' . urlencode('الفاتورة غير موجودة'));
            exit;
        }

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/sales/return_form.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    /**
     * Save Return
     */
    public function save_return() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
             header('Location: ?page=sales');
             exit;
        }

        $originalId = $_POST['original_sale_id'];
        $items = json_decode($_POST['items_json'], true);

        if (empty($items)) {
             header('Location: ?page=sales&error=' . urlencode('لا توجد أصناف'));
             exit;
        }

        $result = $this->saleService->createReturn($originalId, $items);

        if ($result['success']) {
            header('Location: ?page=sales&msg=returned');
        } else {
            header('Location: ?page=sales&action=return_form&id=' . $originalId . '&error=' . urlencode($result['message']));
        }
        exit;
    } // End save_return
} // End Class
