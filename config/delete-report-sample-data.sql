-- Optional one-time cleanup for older installations of the retired report fixture table.
-- The consolidated database does not create health_service_records or insert report fixtures.
USE ibhims;

SET @report_fixture_cleanup = IF(
  EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'health_service_records'
  ),
  'DELETE FROM health_service_records WHERE client_name LIKE ''Sample %''',
  'SELECT ''No legacy report fixture table found; nothing to delete.'' AS result'
);
PREPARE report_fixture_cleanup_stmt FROM @report_fixture_cleanup;
EXECUTE report_fixture_cleanup_stmt;
DEALLOCATE PREPARE report_fixture_cleanup_stmt;
