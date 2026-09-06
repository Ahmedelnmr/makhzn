<?php

namespace Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use Database;

class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Ensure Database is initialized (schema comes from copied DB)
        $db = Database::getInstance();
        
        // Clear all tables for fresh state
        $conn = $db->getConnection();
        
        $tables = [
            'products',
            'categories',
            'units',
            'inventory_transactions',
            'inventory_adjustments',
            'sales',
            'sale_items',
            'purchase_invoices',
            'purchase_items',
            'suppliers',
            'supplier_payments',
            'customers',
            'customer_payments',
            'employees',
            'employee_attendance',
            'employee_accruals',
            'employee_loans',
            'safe_transactions',
            'system_settings'
        ];
        
        // Disable foreign keys temporarily for clearing data
        $conn->exec('PRAGMA foreign_keys = OFF;');
        
        foreach ($tables as $table) {
            try {
                $conn->exec("DELETE FROM {$table}");
            } catch (\PDOException $e) {
                // Table might not exist, ignore
            }
        }
        
        // Re-enable foreign keys
        $conn->exec('PRAGMA foreign_keys = ON;');
    }
}
