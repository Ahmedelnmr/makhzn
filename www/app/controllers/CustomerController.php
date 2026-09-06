<?php
/**
 * Customer Controller
 */

class CustomerController {
    private $customerService;

    public function __construct() {
        $this->customerService = new CustomerService();
    }

    public function index() {
        $search = $_GET['search'] ?? '';
        $hasDebt = !empty($_GET['has_debt']);
        $customers = $this->customerService->getAll($search, $hasDebt);

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/customers/index.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    public function create() {
        $customer = null;
        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/customers/form.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    public function edit() {
        $id = $_GET['id'] ?? 0;
        $customer = $this->customerService->findById($id);
        if (!$customer) {
            header('Location: ?page=customers');
            exit;
        }

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/customers/form.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    public function save() {
        $data = $_POST;
        $id = $data['id'] ?? '';

        if ($id) {
            $result = $this->customerService->update($id, $data);
        } else {
            $result = $this->customerService->create($data);
        }

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            if ($result['success']) {
                Response::success($result);
            } else {
                Response::error($result['errors'] ?? $result['message'] ?? 'خطأ');
            }
        } else {
            header('Location: ?page=customers');
            exit;
        }
    }

    public function delete() {
        $id = $_GET['id'] ?? $_POST['id'] ?? 0;
        $result = $this->customerService->delete($id);

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            if ($result['success']) {
                Response::success(null, 'تم الحذف');
            } else {
                Response::error($result['message']);
            }
        } else {
            if (!$result['success']) {
                header('Location: ?page=customers&error=' . urlencode($result['message']));
            } else {
                header('Location: ?page=customers&msg=deleted');
            }
            exit;
        }
    }

    public function profile() {
        $id = $_GET['id'] ?? 0;
        $customer = $this->customerService->findById($id);
        if (!$customer) {
            header('Location: ?page=customers');
            exit;
        }

        $balance = $this->customerService->getBalance($id);
        $invoices = $this->customerService->getInvoices($id);
        $payments = $this->customerService->getPayments($id);

        include APP_PATH . '/views/layout/header.php';
        include APP_PATH . '/views/customers/profile.php';
        include APP_PATH . '/views/layout/footer.php';
    }

    /**
     * AJAX: Add payment
     */
    public function addPayment() {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) $data = $_POST;

        $result = $this->customerService->addPayment($data);
        if ($result['success']) {
            Response::success($result);
        } else {
            Response::error($result['message'] ?? 'خطأ');
        }
    }

    /**
     * AJAX: Search customers (for POS)
     */
    public function search() {
        $q = $_GET['q'] ?? '';
        $results = $this->customerService->search($q);
        Response::success($results);
    }
}
