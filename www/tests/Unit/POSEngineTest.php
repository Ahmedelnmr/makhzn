<?php

namespace Tests\Unit;

use Tests\TestCase;
use POSEngine;
use CustomerService;
use Database;

class POSEngineTest extends TestCase
{
    private POSEngine $posEngine;
    private $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->posEngine = new POSEngine();
        $this->db = Database::getInstance()->getConnection();
        
        // Insert a dummy product
        $this->db->exec("INSERT INTO products (id, category, name, type, purchase_price, sale_price_unit, pack_unit_quantity, stock_quantity, min_stock)
            VALUES (1, 'Test Category', 'Test Product', 'unit', 10.0, 20.0, 1, 100, 5)");
    }

    public function test_checkout_successful_without_customer()
    {
        $saleData = [
            'payment_method' => 'cash',
            'discount' => 5.0,
        ];

        $cartItems = [
            [
                'product_id' => 1,
                'product_name' => 'Test Product',
                'unit_mode' => 'unit',
                'quantity' => 2,
                'price' => 20.0,
                'subtotal' => 40.0
            ]
        ];

        $result = $this->posEngine->checkout($cartItems, $saleData);

        $this->assertTrue($result['success']);
        
        // Check sale was created correctly
        $stmt = $this->db->query("SELECT * FROM sales ORDER BY id DESC LIMIT 1");
        $sale = $stmt->fetch();
        
        $this->assertEquals(40.0, $sale['subtotal']);
        $this->assertEquals(5.0, $sale['discount']);
        $this->assertEquals(35.0, $sale['total']);
        $this->assertEquals(35.0, $sale['paid_amount']);
        $this->assertEquals('paid', $sale['payment_status']);
        
        // Check safe transaction
        $stmt2 = $this->db->query("SELECT * FROM safe_transactions ORDER BY id DESC LIMIT 1");
        $safeTransaction = $stmt2->fetch();
        
        $this->assertEquals('sale', $safeTransaction['type']);
        $this->assertEquals(35.0, $safeTransaction['amount']);
        
        // Check stock was deducted
        $stmt3 = $this->db->query("SELECT stock_quantity FROM products WHERE id = 1");
        $stock = $stmt3->fetchColumn();
        
        $this->assertEquals(98, $stock); // 100 - 2
    }

    public function test_checkout_with_customer_partial_payment()
    {
        // Add a customer
        $this->db->exec("INSERT INTO customers (id, name) VALUES (1, 'John Doe')");

        $saleData = [
            'customer_id' => 1,
            'paid_amount' => 15.0,
            'payment_method' => 'cash',
            'discount' => 0,
        ];

        $cartItems = [
            [
                'product_id' => 1,
                'product_name' => 'Test Product',
                'unit_mode' => 'unit',
                'quantity' => 1, // 1 * 20 = 20
                'price' => 20.0,
                'subtotal' => 20.0
            ]
        ];

        $result = $this->posEngine->checkout($cartItems, $saleData);

        $this->assertTrue($result['success']);
        
        // Check sale logic
        $stmt = $this->db->query("SELECT * FROM sales ORDER BY id DESC LIMIT 1");
        $sale = $stmt->fetch();
        
        $this->assertEquals(20.0, $sale['total']);
        $this->assertEquals(15.0, $sale['paid_amount']); // Provided paid amount
        $this->assertEquals('partial', $sale['payment_status']);
        
        // Check safe transaction only recorded the paid amount
        $stmt2 = $this->db->query("SELECT * FROM safe_transactions ORDER BY id DESC LIMIT 1");
        $safeTransaction = $stmt2->fetch();
        
        $this->assertEquals(15.0, $safeTransaction['amount']);
    }
}
