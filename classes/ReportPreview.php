<?php
// Read report data without changing or submitting any records.
class ReportPreview
{
    private $db;
    private $userId;
    private $manager;
    private $tables;
    const PUROKS = ['Centro', 'Sineguelas', 'Ramirez', 'Maligaya West', 'Maligaya East', 'Hilltop'];

    // Verify the current account against the database before reading report data.
    public function __construct($db, $userId)
    {
        $this->db = $db;
        $this->userId = $userId;
        $users = $this->rows('SELECT u.status, r.role_name FROM users u JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?', 'i', [$userId]);
        $role = strtoupper(trim($users[0]['role_name'] ?? ''));
        if (($users[0]['status'] ?? '') !== 'Active' || !in_array($role, ['ADMIN', 'SUPERADMIN', 'NURSE', 'BHW'], true)) {
            throw new RuntimeException('An active staff account is required.', 403);
        }
        $this->manager = in_array($role, ['ADMIN', 'SUPERADMIN', 'NURSE'], true);
        $this->tables = array_column($this->rows('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()'), 'table_name');
    }

    // Execute a prepared read query.
    private function rows($sql, $types = '', $values = [])
    {
        $stmt = $this->db->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$values);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // Check an optional table without requiring a migration for blank previews.
    private function has($table)
    {
        return in_array($table, $this->tables, true);
    }

    // Validate the report group independently of the user's access rights.
    private function group($group)
    {
        if (!in_array($group, ['BHW', 'BNS'], true)) throw new InvalidArgumentException('Choose BHW or BNS.', 422);
    }

    // Return only the assigned puroks for data access.
    public function options($group)
    {
        $this->group($group);
        $puroks = [];
        if ($this->has('report_puroks')) {
            $all = $this->rows('SELECT purok_id, purok_name, bhw_user_id FROM report_puroks ORDER BY purok_id');
            $assigned = $this->has('report_group_assignments') ? array_column($this->rows('SELECT purok_id FROM report_group_assignments WHERE user_id = ? AND report_group = ?', 'is', [$this->userId, $group]), 'purok_id') : [];
            foreach (self::PUROKS as $name) {
                foreach ($all as $p) {
                    if ($p['purok_name'] !== $name) continue;
                    if ($this->manager || ($group === 'BHW' && (int)$p['bhw_user_id'] === $this->userId) || in_array($p['purok_id'], $assigned)) {
                        $puroks[] = ['id' => (int)$p['purok_id'], 'name' => $name];
                    }
                }
            }
        }
        return ['puroks' => $puroks, 'can_all' => count($puroks) === 6 || ($this->manager && !$puroks), 'message' => $puroks ? '' : 'No report assignment is available. Blank templates remain available; no patient data is loaded.'];
    }

    // Build the same monthly summary for either destination using authorized scope.
    public function preview($group, $destination, $month, $scope)
    {
        $options = $this->options($group);
        if (!in_array($destination, ['barangay', 'munoz'], true)) throw new InvalidArgumentException('Choose a report destination.', 422);
        if (!is_string($month) || !preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month)) throw new InvalidArgumentException('Choose a valid month.', 422);
        if ($scope === 'all' && !$options['can_all']) throw new RuntimeException('You cannot access all puroks.', 403);
        $selected = array_values(array_filter($options['puroks'], function ($p) use ($scope) { return $scope === 'all' || (string)$p['id'] === $scope; }));
        if (!$selected) throw new RuntimeException('You cannot access this purok.', 403);
        $date = $month . '-01';
        $end = (new DateTimeImmutable($date))->modify('+1 month')->format('Y-m-d');
        $reports = [];
        foreach ($selected as $purok) {
            $id = $purok['id'];
            $r = ['id' => $id, 'name' => $purok['name'], 'values' => [], 'details' => [], 'nutrition' => [], 'pregnancy' => [], 'annual' => []];
            if ($group === 'BHW' && $this->has('monthly_reports') && $this->has('monthly_report_values')) {
                foreach ($this->rows('SELECT v.indicator_code, v.total FROM monthly_report_values v JOIN monthly_reports m ON m.report_id = v.report_id WHERE m.purok_id = ? AND m.report_month = ?', 'is', [$id, $date]) as $v) $r['values'][$v['indicator_code']] = (int)$v['total'];
                if ($destination === 'barangay' && $this->has('monthly_report_details')) {
                    $r['details'] = $this->rows('SELECT d.program, d.client_name, d.visit_date, d.service, d.referred_to, d.remarks FROM monthly_report_details d JOIN monthly_reports m ON m.report_id = d.report_id WHERE m.purok_id = ? AND m.report_month = ? AND (d.visit_date IS NULL OR (d.visit_date >= ? AND d.visit_date < ?)) ORDER BY d.detail_id', 'isss', [$id, $date, $date, $end]);
                }
            }
            if ($this->has('report_verified_metrics')) {
                foreach ($this->rows('SELECT metric_code, total FROM report_verified_metrics WHERE report_group = ? AND purok_id = ? AND report_month = ?', 'sis', [$group, $id, $date]) as $v) $r['values'][$v['metric_code']] = $v['total'] === null ? null : (int)$v['total'];
                if ($group === 'BNS' && $destination === 'barangay') {
                    $r['annual'] = $this->rows("SELECT MONTH(report_month) AS month, metric_code, total FROM report_verified_metrics WHERE report_group = 'BNS' AND purok_id = ? AND report_month >= ? AND report_month < ? AND metric_code LIKE 'annual_%'", 'iss', [$id, substr($month, 0, 4) . '-01-01', ((int)substr($month, 0, 4) + 1) . '-01-01']);
                }
            }
            if ($group === 'BNS' && $destination === 'barangay') {
                if ($this->has('report_nutrition_measurements')) $r['nutrition'] = $this->rows('SELECT * FROM report_nutrition_measurements WHERE purok_id = ? AND measured_on >= ? AND measured_on < ? ORDER BY measured_on, measurement_id', 'iss', [$id, $date, $end]);
                if ($this->has('report_pregnancy_observations')) $r['pregnancy'] = $this->rows('SELECT client_name, birth_date, observed_on, remarks FROM report_pregnancy_observations WHERE purok_id = ? AND observed_on >= ? AND observed_on < ? ORDER BY observed_on, observation_id', 'iss', [$id, $date, $end]);
            }
            $reports[] = $r;
        }
        return ['reports' => $reports, 'message' => 'Blank cells mean not recorded or not verified. A displayed 0 is a recorded zero. Summary totals require a verified value in every selected purok. BNS pregnancy records are not automatically copied into BHW service totals.'];
    }
}
