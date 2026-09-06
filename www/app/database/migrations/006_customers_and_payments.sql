-- =====================================================
-- Migration 006: Customer Credit System & Supplier Payments
-- =====================================================

-- جدول العملاء
CREATE TABLE IF NOT EXISTS customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    phone TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE INDEX IF NOT EXISTS idx_customers_name ON customers(name);

-- ربط الفاتورة بالعميل + حالة السداد
ALTER TABLE sales ADD COLUMN customer_id INTEGER DEFAULT NULL REFERENCES customers(id);
ALTER TABLE sales ADD COLUMN paid_amount REAL DEFAULT NULL;
ALTER TABLE sales ADD COLUMN payment_status TEXT DEFAULT 'paid';

-- جدول سداد فواتير العملاء
CREATE TABLE IF NOT EXISTS customer_payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL,
    sale_id INTEGER DEFAULT NULL,
    amount REAL NOT NULL,
    date TEXT NOT NULL DEFAULT (date('now', 'localtime')),
    notes TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_customer_payments_customer ON customer_payments(customer_id);
CREATE INDEX IF NOT EXISTS idx_customer_payments_sale ON customer_payments(sale_id);

-- سداد فواتير المشتريات (الموردين)
ALTER TABLE purchase_invoices ADD COLUMN paid_amount REAL DEFAULT NULL;
ALTER TABLE purchase_invoices ADD COLUMN payment_status TEXT DEFAULT 'paid';

CREATE TABLE IF NOT EXISTS supplier_payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    supplier_id INTEGER NOT NULL,
    invoice_id INTEGER DEFAULT NULL,
    amount REAL NOT NULL,
    date TEXT NOT NULL DEFAULT (date('now', 'localtime')),
    notes TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
    FOREIGN KEY (invoice_id) REFERENCES purchase_invoices(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_supplier_payments_supplier ON supplier_payments(supplier_id);
CREATE INDEX IF NOT EXISTS idx_supplier_payments_invoice ON supplier_payments(invoice_id);
