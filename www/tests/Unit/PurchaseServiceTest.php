<?php

namespace Tests\Unit;

use Tests\TestCase;
use PurchaseService;
use Database;

class PurchaseServiceTest extends TestCase
{
    private PurchaseService $purchaseService;
    private $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->purchaseService = new PurchaseService();
        $this->db = Database::getInstance()->getConnection();
        
        // Add a supplier
        $this->db->exec("INSERT INTO suppliers (id, name) VALUES (1, 'Test Supplier')");
        
        // Add a product
        $this->db->exec("INSERT INTO products (id, category, name, type, purchase_price, sale_price_unit, pack_unit_quantity, stock_quantity, min_stock)
            VALUES (1, 'Category', 'Product 1', 'unit', 10.0, 20.0, 1, 50, 5)");
    }

    public function test_create_purchase_invoice_successful()
    {
        $data = [
            'supplier_id' => 1,
            'invoice_number' => 'INV-001',
            'date' => '2026-01-01',
            'notes' => 'Test Purchase',
            'paid_amount' => 50.0 // Fully paid in safe
        ];

        $items = [
            [
                'product_id' => 1,
                'quantity' => 5,
                'purchase_price' => 10.0,
                'sale_price' => 20.0,
                'subtotal' => 50.0
            ]
        ];

        $result = $this->purchaseService->createInvoice($data, $items);

        $this->assertTrue($result['success']);
        
        // Check invoice was created
        $stmt = $this->db->query("SELECT * FROM purchase_invoices ORDER BY id DESC LIMIT 1");
        $invoice = $stmt->fetch();
        
        $this->assertEquals(50.0, $invoice['total']);
        $this->assertEquals(50.0, $invoice['paid_amount']);
        $this->assertEquals('paid', $invoice['payment_status']);
        
        // Check stock was increased
        $stmt3 = $this->db->query("SELECT stock_quantity FROM products WHERE id = 1");
        $stock = $stmt3->fetchColumn();
        
        $this->assertEquals(55, $stock); // 50 + 5
        
        // Check safe transaction
        $stmt4 = $this->db->query("SELECT * FROM safe_transactions ORDER BY id DESC LIMIT 1");
        $safeTransaction = $stmt4->fetch();
        
        $this->assertEquals('purchase', $safeTransaction['type']);
        $this->assertEquals(50.0, $safeTransaction['amount']); // Deduction
    }

    public function test_partial_payment_purchase_invoice()
    {
        $data = [
            'supplier_id' => 1,
            'invoice_number' => 'INV-002',
            'date' => '2026-01-02',
            'paid_amount' => 20.0 // Partial payment
        ];

        $items = [
            [
                'product_id' => 1,
                'quantity' => 5,
                'purchase_price' => 10.0,
                'sale_price' => 20.0,
                'subtotal' => 50.0
            ]
        ];

        $result = $this->purchaseService->createInvoice($data, $items);

        $this->assertTrue($result['success']);
        
        // Check invoice payment status
        $stmt = $this->db->query("SELECT * FROM purchase_invoices ORDER BY id DESC LIMIT 1");
        $invoice = $stmt->fetch();
        
        $this->assertEquals(50.0, $invoice['total']);
        $this->assertEquals(20.0, $invoice['paid_amount']);
        $this->assertEquals('partial', $invoice['payment_status']);
        
        // Check Safe transaction reflects ONLY partial payment
        $stmt2 = $this->db->query("SELECT * FROM safe_transactions ORDER BY id DESC LIMIT 1");
        $safeTransaction = $stmt2->fetch();
        
        $this->assertEquals(20.0, $safeTransaction['amount']);
    }
}
