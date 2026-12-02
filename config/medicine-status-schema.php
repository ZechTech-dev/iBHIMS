<?php
// Preserve an intentional Expired selection separately from a date-derived status.
function ensureMedicineStatusSchema(mysqli $db): void
{
    $column = $db->query("SHOW COLUMNS FROM medicines LIKE 'manual_expired'");
    if ($column->num_rows === 0) {
        try {
            $db->query("ALTER TABLE medicines ADD COLUMN manual_expired TINYINT(1) NOT NULL DEFAULT 0");
        } catch (mysqli_sql_exception $error) {
            // Another request may have completed the same upgrade.
            if ((int) $error->getCode() !== 1060) throw $error;
        }
    }
}
