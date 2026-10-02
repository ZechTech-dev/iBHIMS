<?php
// Read dashboard information without changing stored records.
class Dashboard
{
    private $connection;

    // Keep the existing database connection.
    public function __construct($connection)
    {
        $this->connection = $connection;
    }

    // Run a prepared query and return its rows.
    private function rows($sql, $types = '', $values = [])
    {
        $statement = $this->connection->prepare($sql);
        if ($types !== '') {
            $statement->bind_param($types, ...$values);
        }
        $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        return $rows;
    }

    // Check the current account and role against the database.
    public function user($id)
    {
        return $this->rows('SELECT u.first_name, u.last_name, u.status, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?', 'i', [$id])[0] ?? null;
    }

    // Count distinct patients and classify them by their first recorded consultation.
    public function patients($start, $end)
    {
        return $this->rows("SELECT COUNT(*) AS total, COALESCE(SUM(first_visit >= ?), 0) AS new_patients FROM (SELECT c.patient_id, MIN(c.consultation_date) AS first_visit FROM consultations c JOIN patients p ON p.patient_id = c.patient_id WHERE c.is_archived = 0 AND p.is_archived = 0 AND c.consultation_date < ? GROUP BY c.patient_id HAVING MAX(c.consultation_date) >= ?) visits", 'sss', [$start, $end, $start])[0];
    }

    // Read consultations recorded this month, excluding future dates.
    public function services($start, $end)
    {
        return $this->rows("SELECT ct.type_name AS name, COUNT(*) AS total FROM consultations c JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id WHERE c.consultation_date >= ? AND c.consultation_date < ? GROUP BY ct.consultation_type_id, ct.type_name ORDER BY total DESC, name", 'ss', [$start, $end]);
    }

    // Show recent consultation IDs and dates without listing patient identities.
    public function recent($end)
    {
        return $this->rows("SELECT c.consultation_id, c.consultation_date, ct.type_name AS type FROM consultations c JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id JOIN patients p ON p.patient_id = c.patient_id WHERE c.consultation_date < ? AND c.is_archived = 0 AND p.is_archived = 0 ORDER BY c.consultation_date DESC, c.consultation_id DESC LIMIT 4", 's', [$end]);
    }

    // Search medicine records and calculate their current display status.
    public function medicines($search, $today)
    {
        return $this->rows("SELECT medicine_name, stock_units, CASE WHEN (expiration_date IS NOT NULL AND LEFT(CAST(expiration_date AS CHAR), 7) < LEFT(?, 7)) THEN 'Expired' WHEN stock_units <= 0 THEN 'Out of Stock' WHEN stock_units <= reorder_level THEN 'Low Stock' ELSE 'In Stock' END AS display_status FROM medicines WHERE status <> 'Inactive' AND (LOCATE(?, medicine_name) > 0 OR LOCATE(?, COALESCE(generic_name, '')) > 0) ORDER BY medicine_name, medicine_id LIMIT 20", 'sss', [$today, $search, $search]);
    }

    // List staff for administrators and include puroks only if assignments exist.
    public function employees($search)
    {
        $tables = $this->rows("SHOW TABLES LIKE 'report_puroks'");
        $assignment = $tables ? "COALESCE((SELECT GROUP_CONCAT(p.purok_name ORDER BY p.purok_name SEPARATOR ', ') FROM report_puroks p WHERE p.bhw_user_id = u.user_id), 'Not assigned')" : "'Not configured'";
        return $this->rows("SELECT CONCAT(u.first_name, ' ', u.last_name) AS name, u.status, $assignment AS purok FROM users u JOIN roles r ON r.role_id = u.role_id WHERE UPPER(r.role_name) IN ('ADMIN', 'SUPERADMIN', 'NURSE', 'BHW') AND LOCATE(?, CONCAT(u.first_name, ' ', u.last_name)) > 0 ORDER BY u.first_name, u.last_name, u.user_id LIMIT 20", 's', [$search]);
    }
}
