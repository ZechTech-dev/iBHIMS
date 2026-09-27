<?php
require_once __DIR__ . '/../config/report-definitions.php';

// Read and save monthly reports using simple database methods.
class MonthlyReport
{
    private $connection;
    private $userId;
    private $role;

    // Use the current account and role from the database.
    public function __construct($connection, $userId)
    {
        $this->connection = $connection;
        $this->userId = $userId;
        $users = $this->rows('SELECT u.status, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?', 'i', [$userId]);
        if (!$users || strtoupper($users[0]['status']) !== 'ACTIVE') {
            throw new RuntimeException('Please sign in with an active account.', 403);
        }
        $role = str_replace([' ', '-'], '', strtoupper($users[0]['role_name']));
        $aliases = ['SUPERADMINISTRATOR' => 'SUPERADMIN', 'ADMINISTRATOR' => 'ADMIN'];
        $this->role = $aliases[$role] ?? $role;
        if (!in_array($this->role, ['SUPERADMIN', 'ADMIN', 'NURSE', 'BHW'], true)) {
            throw new RuntimeException('You do not have access to these reports.', 403);
        }
    }

    // Run a prepared query and return its rows.
    private function rows($sql, $types = '', $values = [])
    {
        $stmt = $this->run($sql, $types, $values);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // Execute a prepared statement safely.
    private function run($sql, $types = '', $values = [])
    {
        $stmt = $this->connection->prepare($sql);
        if (!$stmt)
            throw new RuntimeException('Unable to prepare the report query.');
        if ($types !== '')
            $stmt->bind_param($types, ...$values);
        if (!$stmt->execute())
            throw new RuntimeException('Unable to save or load the report.');
        return $stmt;
    }

    // Check whether the new report tables have been installed.
    public function isReady()
    {
        $rows = $this->rows("SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('report_puroks', 'monthly_reports', 'monthly_report_values', 'monthly_report_details')");
        return (int) $rows[0]['total'] === 4;
    }

    // Allow only administrators to change purok assignments.
    public function canManage()
    {
        return in_array($this->role, ['ADMIN', 'SUPERADMIN'], true);
    }

    // List the puroks this account can view and encode.
    public function getPuroks()
    {
        $sql = "SELECT p.purok_id, p.purok_name, p.bhw_user_id, CONCAT(u.first_name, ' ', u.last_name) AS bhw_name FROM report_puroks p LEFT JOIN users u ON u.user_id = p.bhw_user_id";
        if ($this->role === 'BHW')
            return $this->rows($sql . ' WHERE p.bhw_user_id = ? ORDER BY p.purok_name', 'i', [$this->userId]);
        return $this->rows($sql . ' ORDER BY p.purok_name');
    }

    // Reject requests for another BHW's purok, even with a changed URL.
    private function requirePurok($purokId)
    {
        foreach ($this->getPuroks() as $purok) {
            if ((int) $purok['purok_id'] === $purokId)
                return $purok;
        }
        throw new RuntimeException('You do not have access to this purok.', 403);
    }

    // List active BHW accounts for the assignment form.
    public function getBhws()
    {
        if (!$this->canManage())
            return [];
        return $this->rows("SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name, ' (', u.username, ')') AS name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE UPPER(TRIM(r.role_name)) = 'BHW' AND u.status = 'Active' ORDER BY u.first_name, u.last_name");
    }

    // Accept only a valid report month.
    public function checkMonth($month)
    {
        if (!is_string($month) || !preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month)) {
            throw new InvalidArgumentException('Choose a valid report month.', 422);
        }
        return $month . '-01';
    }

    // Read one purok's summary and supporting records.
    public function getReport($purokId, $month)
    {
        $purok = $this->requirePurok($purokId);
        $date = $this->checkMonth($month);
        $rows = $this->rows("SELECT m.*, CONCAT(u.first_name, ' ', u.last_name) AS prepared_by FROM monthly_reports m JOIN users u ON u.user_id = m.updated_by WHERE m.purok_id = ? AND m.report_month = ?", 'is', [$purokId, $date]);
        $report = ['purok' => $purok, 'month' => $month, 'revision' => 0, 'values' => new stdClass(), 'details' => [], 'prepared_by' => '', 'updated_at' => null];
        if (!$rows)
            return $report;
        $row = $rows[0];
        $values = [];
        foreach ($this->rows('SELECT indicator_code, total FROM monthly_report_values WHERE report_id = ?', 'i', [$row['report_id']]) as $item) {
            $values[$item['indicator_code']] = (int) $item['total'];
        }
        $report['values'] = (object) $values;
        $report['details'] = $this->rows('SELECT program, client_name, visit_date, service, referred_to, remarks FROM monthly_report_details WHERE report_id = ? ORDER BY detail_id', 'i', [$row['report_id']]);
        $report['revision'] = (int) $row['revision'];
        $report['prepared_by'] = $row['prepared_by'];
        $report['updated_at'] = $row['updated_at'];
        return $report;
    }

    // Sum each indicator across all puroks without returning patient names.
    public function getSummary($month)
    {
        $date = $this->checkMonth($month);
        $puroks = $this->rows('SELECT COUNT(*) AS total FROM report_puroks');
        $counts = $this->rows('SELECT COUNT(*) AS total FROM monthly_reports WHERE report_month = ?', 's', [$date]);
        $totals = $this->rows('SELECT v.indicator_code, SUM(v.total) AS total, COUNT(*) AS encoded_puroks FROM monthly_report_values v JOIN monthly_reports m ON m.report_id = v.report_id WHERE m.report_month = ? GROUP BY v.indicator_code', 's', [$date]);
        $values = [];
        foreach ($totals as $row) {
            $values[$row['indicator_code']] = ['total' => (int) $row['total'], 'encoded_puroks' => (int) $row['encoded_puroks']];
        }
        return ['month' => $month, 'purok_count' => (int) $puroks[0]['total'], 'encoded_reports' => (int) $counts[0]['total'], 'values' => (object) $values];
    }

    // Check monthly counts and the supporting records before saving.
    private function validateReport($month, $values, $details)
    {
        $this->checkMonth($month);
        if (!is_array($values) || !is_array($details) || count($details) > 1000) {
            throw new InvalidArgumentException('Use valid report entries, with at most 1,000 supporting records.', 422);
        }
        $indicators = reportIndicators();
        $cleanValues = [];
        foreach ($values as $code => $value) {
            if (!isset($indicators[$code]))
                throw new InvalidArgumentException('Unknown report item.', 422);
            if ($value === '' || $value === null)
                continue;
            if ((!is_int($value) && !is_string($value)) || !preg_match('/^[0-9]+$/D', (string) $value) || (int) $value > 1000000) {
                throw new InvalidArgumentException('Totals must be whole numbers from 0 to 1,000,000.', 422);
            }
            $cleanValues[$code] = (int) $value;
        }
        if (isset($cleanValues['households'])) {
            foreach (['toilets', 'water'] as $code) {
                if (isset($cleanValues[$code]) && $cleanValues[$code] > $cleanValues['households']) {
                    throw new InvalidArgumentException('Households with a toilet or water supply cannot exceed total households.', 422);
                }
            }
        }
        $cleanDetails = [];
        foreach ($details as $row) {
            if (!is_array($row) || !isset(reportPrograms()[$row['program'] ?? '']))
                throw new InvalidArgumentException('Choose a valid supporting program.', 422);
            $entry = ['program' => $row['program']];
            foreach (['client_name' => 150, 'service' => 500, 'referred_to' => 150, 'remarks' => 500] as $field => $limit) {
                if (!is_string($row[$field] ?? ''))
                    throw new InvalidArgumentException('Enter valid supporting details.', 422);
                $value = trim($row[$field] ?? '');
                if (mb_strlen($value) > $limit)
                    throw new InvalidArgumentException('A supporting detail is too long.', 422);
                $entry[$field] = $value;
            }
            if ($entry['client_name'] === '' || $entry['service'] === '')
                throw new InvalidArgumentException('Each supporting record needs a name and service.', 422);
            $visit = $row['visit_date'] ?? '';
            if (!is_string($visit))
                throw new InvalidArgumentException('Enter a valid visit date.', 422);
            if ($visit !== '') {
                $date = DateTime::createFromFormat('!Y-m-d', $visit);
                if (!$date || $date->format('Y-m-d') !== $visit || substr($visit, 0, 7) !== $month)
                    throw new InvalidArgumentException('Visit dates must be within the selected month.', 422);
            }
            $entry['visit_date'] = $visit === '' ? null : $visit;
            if ($entry['program'] !== 'referrals')
                $entry['referred_to'] = '';
            $cleanDetails[] = $entry;
        }
        return [$cleanValues, $cleanDetails];
    }

    // Save a monthly report in one transaction and keep concurrent changes safe.
    public function saveReport($purokId, $month, $revision, $values, $details)
    {
        $this->requirePurok($purokId);
        [$values, $details] = $this->validateReport($month, $values, $details);
        $date = $this->checkMonth($month);
        $this->connection->begin_transaction();
        try {
            // Lock the purok while its report or assignment is being changed.
            $this->rows('SELECT purok_id FROM report_puroks WHERE purok_id = ? FOR UPDATE', 'i', [$purokId]);
            $this->requirePurok($purokId);
            $rows = $this->rows('SELECT report_id, revision FROM monthly_reports WHERE purok_id = ? AND report_month = ? FOR UPDATE', 'is', [$purokId, $date]);
            $current = $rows ? (int) $rows[0]['revision'] : 0;
            if ($revision !== $current)
                throw new RuntimeException('This report was changed by another user. Copy your unsaved changes, close this form, and reload the report before editing again.', 409);
            if (!$rows) {
                $stmt = $this->run('INSERT INTO monthly_reports (purok_id, report_month, updated_by) VALUES (?, ?, ?)', 'isi', [$purokId, $date, $this->userId]);
                $reportId = $stmt->insert_id;
                $stmt->close();
            } else {
                $reportId = (int) $rows[0]['report_id'];
            }
            $this->run('DELETE FROM monthly_report_values WHERE report_id = ?', 'i', [$reportId])->close();
            foreach ($values as $code => $total) {
                $this->run('INSERT INTO monthly_report_values (report_id, indicator_code, total) VALUES (?, ?, ?)', 'isi', [$reportId, $code, $total])->close();
            }
            $this->run('DELETE FROM monthly_report_details WHERE report_id = ?', 'i', [$reportId])->close();
            foreach ($details as $row) {
                $this->run('INSERT INTO monthly_report_details (report_id, program, client_name, visit_date, service, referred_to, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)', 'issssss', [$reportId, $row['program'], $row['client_name'], $row['visit_date'], $row['service'], $row['referred_to'], $row['remarks']])->close();
            }
            $this->run('UPDATE monthly_reports SET revision = revision + 1, updated_by = ?, updated_at = CURRENT_TIMESTAMP WHERE report_id = ?', 'ii', [$this->userId, $reportId])->close();
            $this->log('Saved monthly report for purok ' . $purokId . ', month ' . $month);
            $this->connection->commit();
        } catch (Throwable $error) {
            $this->connection->rollback();
            throw $error;
        }
        return $this->getReport($purokId, $month);
    }

    // Add a purok or update its assigned BHW without deleting report history.
    public function savePurok($id, $name, $bhwId)
    {
        if (!$this->canManage())
            throw new RuntimeException('Only administrators can assign puroks.', 403);
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100)
            throw new InvalidArgumentException('Enter a purok name up to 100 characters.', 422);
        if ($bhwId !== 0 && !in_array($bhwId, array_map('intval', array_column($this->getBhws(), 'user_id')), true))
            throw new InvalidArgumentException('Choose an active BHW.', 422);
        $bhwId = $bhwId ?: null;
        $this->connection->begin_transaction();
        try {
            if ($id > 0) {
                $rows = $this->rows('SELECT purok_id FROM report_puroks WHERE purok_id = ? FOR UPDATE', 'i', [$id]);
                if (!$rows)
                    throw new InvalidArgumentException('Purok not found.', 404);
                $this->run('UPDATE report_puroks SET purok_name = ?, bhw_user_id = ? WHERE purok_id = ?', 'sii', [$name, $bhwId, $id])->close();
            } else {
                $stmt = $this->run('INSERT INTO report_puroks (purok_name, bhw_user_id) VALUES (?, ?)', 'si', [$name, $bhwId]);
                $id = $stmt->insert_id;
                $stmt->close();
            }
            $this->log('Updated report purok assignment: ' . $id);
            $this->connection->commit();
        } catch (Throwable $error) {
            $this->connection->rollback();
            throw $error;
        }
    }

    // Record who changed the report without copying patient details into logs.
    private function log($activity)
    {
        $this->run('INSERT INTO audit_logs (user_id, activity) VALUES (?, ?)', 'is', [$this->userId, $activity])->close();
    }
}
