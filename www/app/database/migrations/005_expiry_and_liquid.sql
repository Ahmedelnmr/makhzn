-- =====================================================
-- Migration 005: Expiry Date & Liquid Product Support
-- =====================================================

-- تاريخ انتهاء الصلاحية
ALTER TABLE products ADD COLUMN expiry_date TEXT DEFAULT NULL;

-- حقول المنتج السائل (يُباع بالـ ml)
ALTER TABLE products ADD COLUMN vial_volume_ml REAL DEFAULT NULL;   -- حجم الفيال الواحد بالـ ml
ALTER TABLE products ADD COLUMN vial_count INTEGER DEFAULT NULL;     -- عدد الفيالات في الكرتونة/العبوة
ALTER TABLE products ADD COLUMN volume_unit TEXT DEFAULT 'ml';       -- وحدة الحجم: ml دائماً

-- Index لتسريع فلتر الصلاحية
CREATE INDEX IF NOT EXISTS idx_products_expiry ON products(expiry_date);
