-- ============================================
-- SQL MIGRATION: Add revisi_ke and tahun_dokumen
-- ============================================
-- Purpose: Add revision and document year fields
-- Date: 2026-04-11
-- ============================================

USE sop_db;

-- Step 1: Backup existing data (optional)
-- CREATE TABLE dokumen_backup_20260411 AS SELECT * FROM dokumen;

-- Step 2: Add new columns
ALTER TABLE dokumen
ADD COLUMN IF NOT EXISTS revisi_ke INT NOT NULL DEFAULT 0 AFTER judul,
ADD COLUMN IF NOT EXISTS tahun_dokumen SMALLINT NOT NULL DEFAULT 2026 AFTER revisi_ke;

-- Step 3: Verify structure
DESCRIBE dokumen;

-- Step 4: Verify sample data
SELECT id, jenis, nomor, judul, revisi_ke, tahun_dokumen, created_at
FROM dokumen
ORDER BY created_at DESC
LIMIT 20;

-- ============================================
-- NOTES
-- ============================================
-- 1. revisi_ke default 0
-- 2. tahun_dokumen default 2026 (silakan sesuaikan bila perlu)
-- 3. Feature add/edit di aplikasi sudah membaca dua field ini
