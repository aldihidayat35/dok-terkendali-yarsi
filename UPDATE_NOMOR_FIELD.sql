-- ============================================
-- SQL MIGRATION: Update Nomor Field
-- ============================================
-- Purpose: Change nomor from VARCHAR(10) to VARCHAR(50)
-- Date: 2026-02-02
-- ============================================

USE sop_db;

-- Step 1: Backup existing data (optional)
-- CREATE TABLE dokumen_backup AS SELECT * FROM dokumen;

-- Step 2: Alter table - Change nomor field size
ALTER TABLE dokumen 
MODIFY COLUMN nomor VARCHAR(50) NOT NULL;

-- Step 3: Verify the change
DESCRIBE dokumen;

-- Expected result for 'nomor' field:
-- Field: nomor
-- Type: varchar(50)
-- Null: NO
-- Key: MUL
-- Default: NULL
-- Extra: 

-- ============================================
-- TEST QUERIES
-- ============================================

-- Test 1: Insert with longer nomor
-- INSERT INTO dokumen (jenis, unit, nomor, judul, nama_file, ukuran_file, upload_by)
-- VALUES ('SOP', 'RANAP', 'SOP/001/RANAP/XII/2024', 'Test Nomor Panjang', 'test.pdf', 1024, 1);

-- Test 2: Check existing data
SELECT id, jenis, unit, nomor, judul 
FROM dokumen 
ORDER BY created_at DESC 
LIMIT 10;

-- ============================================
-- ROLLBACK (if needed)
-- ============================================
-- If you need to rollback:
-- ALTER TABLE dokumen MODIFY COLUMN nomor VARCHAR(10) NOT NULL;

-- ============================================
-- NOTES
-- ============================================
-- 1. This migration changes nomor from VARCHAR(10) to VARCHAR(50)
-- 2. All existing data will be preserved
-- 3. New uploads will accept nomor up to 50 characters
-- 4. Examples of valid nomor:
--    - Old format: "001", "002", "123"
--    - New format: "SOP/001/2024", "PANDUAN-001-REV.01", "PO.001/XII/2024"
-- 5. The display will show "Nomor SOP" instead of "Nomor Urut"
