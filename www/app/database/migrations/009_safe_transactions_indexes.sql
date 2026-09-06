-- Migration 009: Add Indexes on safe_transactions for performance
-- This was missing from the original schema

CREATE INDEX IF NOT EXISTS idx_safe_date     ON safe_transactions(date);
CREATE INDEX IF NOT EXISTS idx_safe_type     ON safe_transactions(type);
CREATE INDEX IF NOT EXISTS idx_safe_employee ON safe_transactions(employee_id);
