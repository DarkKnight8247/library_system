-- Step 5 migration: adds the Book Description column to an EXISTING database.
-- Use this only if you do not want to re-import library_management.sql (re-importing resets all data).
-- phpMyAdmin > select database "library_management" > SQL tab > paste > Go.
-- Safe to run twice (MariaDB / XAMPP 8.x).
ALTER TABLE books
  ADD COLUMN IF NOT EXISTS description TEXT NULL DEFAULT NULL AFTER shelf_location;
