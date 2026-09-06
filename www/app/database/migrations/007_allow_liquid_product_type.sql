-- =====================================================
-- Migration: Allow 'liquid' type in products table CHECK constraint
-- Version: 007
-- Date: 2026-03-26
-- =====================================================

PRAGMA writable_schema = 1;

-- If it has the original 3 types, add liquid
UPDATE sqlite_master 
SET sql = REPLACE(sql, 'CHECK(type IN (''unit'', ''pack'', ''weight''))', 'CHECK(type IN (''unit'', ''pack'', ''weight'', ''liquid''))') 
WHERE type = 'table' AND name = 'products';

-- Fallback if the string used double quotes
UPDATE sqlite_master 
SET sql = REPLACE(sql, 'CHECK(type IN ("unit", "pack", "weight"))', 'CHECK(type IN ("unit", "pack", "weight", "liquid"))') 
WHERE type = 'table' AND name = 'products';

PRAGMA writable_schema = 0;
