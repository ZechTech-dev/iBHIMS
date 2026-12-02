-- Links each prescription line to the inventory (medicines) and records the quantity dispensed.
-- Safe to run more than once. The patients API also applies this automatically on first use.

SET @has_medicine_id := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prescription_records' AND COLUMN_NAME = 'medicine_id');
SET @sql := IF(@has_medicine_id = 0,
  'ALTER TABLE prescription_records ADD COLUMN medicine_id INT NULL AFTER consultation_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_quantity := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prescription_records' AND COLUMN_NAME = 'quantity');
SET @sql := IF(@has_quantity = 0,
  'ALTER TABLE prescription_records ADD COLUMN quantity INT NULL AFTER medicine_name',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
