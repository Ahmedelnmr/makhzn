-- =====================================================
-- Migration 010: Wholesale Vet Mode
-- =====================================================

-- Stock count sessions table
CREATE TABLE IF NOT EXISTS stock_count_sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    status TEXT DEFAULT 'draft',
    notes TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    completed_at TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS stock_count_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    session_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    system_qty REAL NOT NULL DEFAULT 0,
    counted_qty REAL DEFAULT NULL,
    difference REAL DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    FOREIGN KEY (session_id) REFERENCES stock_count_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_stock_count_session ON stock_count_items(session_id);
CREATE INDEX IF NOT EXISTS idx_stock_count_product ON stock_count_items(product_id);

-- Debt settlement tracking
CREATE TABLE IF NOT EXISTS debt_settlements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    entity_type TEXT NOT NULL,
    entity_id INTEGER NOT NULL,
    amount REAL NOT NULL,
    safe_transaction_id INTEGER DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (safe_transaction_id) REFERENCES safe_transactions(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_debt_settlements_entity ON debt_settlements(entity_type, entity_id);
