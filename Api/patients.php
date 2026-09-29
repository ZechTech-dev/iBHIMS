<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db = (new Database())->getConnection();
$db->set_charset('utf8mb4');

const TYPES = ['blood_sugar' => 'Blood Sugar', 'prescription' => 'Prescription', 'prenatal' => 'Pre-Natal Check-up', 'family_planning' => 'Family Planning', 'child_immunization' => 'Child Immunization'];
const FULL_NAME = "CONCAT(p.first_name, ' ', COALESCE(CONCAT(p.middle_name, ' '), ''), p.last_name)";
const AGE = "TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE())";
const THIS_MONTH = "DATE_FORMAT(c.consultation_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";

// Each query's column aliases double as the labels shown in the detail modal.
const DETAIL = [
    'blood_sugar' => "SELECT CONCAT(blood_sugar_value, ' ', unit) AS `Blood Sugar`, signature AS `Attending Staff` FROM blood_sugar_records WHERE consultation_id = ?",
    'prescription' => "SELECT medicine_name AS `Medicine`, dosage AS `Dosage`, frequency AS `Frequency`, duration AS `Duration`, instructions AS `Instructions`, signature AS `Prescribed By` FROM prescription_records WHERE consultation_id = ?",
    'prenatal' => "SELECT pr.husband_name AS `Husband Name`, pr.philhealth_number AS `PhilHealth Number`, pr.lmp AS `LMP`, pr.edc AS `EDC`, pr.gravida AS `Gravida`, pr.para AS `Para`, pr.tt_status AS `TT Status`, pv.blood_pressure AS `Blood Pressure`, pv.weight_kg AS `Weight`, pv.height_cm AS `Height`, pv.bmi AS `BMI`, pv.age_of_gestation_weeks AS `AOG Weeks`, pv.age_of_gestation_days AS `AOG Days`, pv.fundal_height_cm AS `Fundal Height`, pv.fetal_heart_rate AS `Fetal Heart Rate`, pv.health_teaching AS `Health Teaching` FROM prenatal_visits pv JOIN prenatal_records pr ON pr.prenatal_record_id = pv.prenatal_record_id WHERE pv.consultation_id = ?",
    'family_planning' => "SELECT item_name AS `Item`, quantity_received AS `Quantity Received`, quantity_issued AS `Quantity Issued`, balance AS `Balance` FROM family_planning_dispensing WHERE consultation_id = ?",
    'child_immunization' => "SELECT iv.height_cm AS `Height`, iv.weight_kg AS `Weight`, iv.age_in_months AS `Age in Months`, v.vaccine_name AS `Vaccine`, i.dose_number AS `Dose Number`, i.administered_date AS `Date Administered`, iv.paracetamol_dose_ml AS `Paracetamol Dose`, IF(iv.cold_compress, 'Yes', 'No') AS `Cold Compress`, iv.advised AS `Advice`, iv.next_visit_date AS `Next Visit`, iv.parent_signature AS `Parent/Guardian Signature` FROM immunization_visits iv LEFT JOIN immunizations i ON i.immunization_visit_id = iv.immunization_visit_id LEFT JOIN vaccines v ON v.vaccine_id = i.vaccine_id WHERE iv.consultation_id = ?",
];

/* ---------- helpers ---------- */

function respond(bool $ok, $data = null, string $msg = ''): never
{
    echo json_encode(['success' => $ok, 'message' => $msg, 'data' => $data]);
    exit;
}
function input(): array
{
    $j = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($j) ? $j : $_POST;
}
function nStr($v): ?string
{
    $v = trim((string)($v ?? ''));
    return $v === '' ? null : $v;
}
function nInt($v): ?int
{
    return $v === null || $v === '' ? null : (int)$v;
}
function nFloat($v): ?float
{
    return $v === null || $v === '' ? null : (float)$v;
}
function day($v): ?string
{
    return $v ? substr((string)$v, 0, 10) : null;
}
function typeKey(string $name): string
{
    return array_search($name, TYPES, true) ?: ($name === 'Pre-Natal Check up' ? 'prenatal' : strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name)));
}
function person(array $r): array
{
    return ['name' => $r['name'], 'age' => $r['age'] !== null ? (int)$r['age'] : '—', 'sex' => ucfirst(strtolower($r['sex'])), 'contact_number' => $r['contact_number'] ?: '—'];
}

// Reads the wanted fields from $c. Spec: field => 's' (string) | 'i' (int) | 'f' (float)
function pick(array $c, array $spec): array
{
    $out = [];
    foreach ($spec as $k => $t) $out[$k] = match ($t) {
        'i' => nInt($c[$k] ?? null),
        'f' => nFloat($c[$k] ?? null),
        default => nStr($c[$k] ?? null)
    };
    return $out;
}

/* ---------- database ---------- */

function q(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $db;
    $s = $db->prepare($sql);
    if ($types !== '') $s->bind_param($types, ...$params);
    $s->execute();
    return $s;
}
function all(string $sql, string $types = '', array $params = []): array
{
    return q($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function one(string $sql, string $types = '', array $params = []): ?array
{
    return all($sql, $types, $params)[0] ?? null;
}
function bindTypes(array $v): string
{
    return implode('', array_map(fn($x) => is_int($x) ? 'i' : (is_float($x) ? 'd' : 's'), $v));
}

function ins(string $table, array $d): int
{
    global $db;
    q("INSERT INTO $table (" . implode(', ', array_keys($d)) . ') VALUES (' . implode(', ', array_fill(0, count($d), '?')) . ')', bindTypes($d), array_values($d));
    return $db->insert_id;
}

function upd(string $table, array $d, string $idCol, int $id): void
{
    q("UPDATE $table SET " . implode(', ', array_map(fn($k) => "$k = ?", array_keys($d))) . " WHERE $idCol = ?", bindTypes($d) . 'i', [...array_values($d), $id]);
}

function lookup(string $table, string $idCol, string $nameCol, string $name): int
{
    $r = one("SELECT $idCol AS id FROM $table WHERE $nameCol = ? LIMIT 1", 's', [$name]);
    return $r ? (int)$r['id'] : ins($table, [$nameCol => $name]);
}

function inTransaction(callable $fn)
{
    global $db;
    $db->begin_transaction();
    try {
        $result = $fn();
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

// Returns [sql, types, params] for the name/contact search and the optional purok filter.
function searchSql(string $s, int $purok = 0): array
{
    $sql = '';
    $types = '';
    $params = [];

    if ($s !== '') {
        $like = "%$s%";
        $sql .= " AND (CONCAT(p.first_name, ' ', COALESCE(p.middle_name, ''), ' ', p.last_name) LIKE ? OR p.contact_number LIKE ?)";
        $types .= 'ss';
        array_push($params, $like, $like);
    }
    if ($purok > 0) {
        $sql .= ' AND p.purok_id = ?';
        $types .= 'i';
        $params[] = $purok;
    }
    return [$sql, $types, $params];
}

// $base = the fixed WHERE conditions (used for the count). $sql must contain {W} where the search/purok filter belongs.
function paged(array $req, string $countFrom, string $base, string $sql, callable $map): array
{
    $page = max(1, (int)($req['page'] ?? 1));
    $per = min(50, max(1, (int)($req['per_page'] ?? 8)));
    [$w, $t, $p] = searchSql(trim($req['q'] ?? ''), (int)($req['purok_id'] ?? 0));

    $total = (int)one("SELECT COUNT(*) AS n FROM $countFrom WHERE $base$w", $t, $p)['n'];
    $rows = all(str_replace('{W}', $w, $sql) . ' LIMIT ? OFFSET ?', $t . 'ii', [...$p, $per, ($page - 1) * $per]);

    return ['items' => array_map($map, $rows), 'page' => $page, 'per_page' => $per, 'total' => $total, 'totalPages' => max(1, (int)ceil($total / $per))];
}

/* ---------- reads ---------- */

function meta(): array
{
    $list = fn(string $id, string $name, string $table) => array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name']], all("SELECT $id AS id, $name AS name FROM $table ORDER BY $name"));
    return ['puroks' => $list('purok_id', 'purok_name', 'puroks'), 'vaccines' => $list('vaccine_id', 'vaccine_name', 'vaccines')];
}

function searchPatients(string $s): array
{
    [$w, $t, $p] = searchSql($s);
    return all("SELECT p.patient_id AS id, p.first_name, p.middle_name, p.last_name, p.birth_date, p.sex, p.contact_number, pu.purok_name AS purok FROM patients p JOIN puroks pu ON pu.purok_id = p.purok_id WHERE p.is_archived = 0$w ORDER BY p.last_name, p.first_name LIMIT 30", $t, $p);
}

function listConsultations(array $req): array
{
    $sql = "SELECT c.consultation_id, c.patient_id, c.consultation_date, " . FULL_NAME . " AS name, " . AGE . " AS age, p.sex, p.contact_number, pu.purok_name, ct.type_name, cs.status_name
            FROM consultations c
            JOIN patients p ON p.patient_id = c.patient_id
            JOIN puroks pu ON pu.purok_id = p.purok_id
            JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
            JOIN consultation_statuses cs ON cs.status_id = c.status_id
            WHERE p.is_archived = 0 AND c.is_archived = 0{W}
            ORDER BY c.consultation_date DESC, c.consultation_id DESC";

    return paged($req, 'consultations c JOIN patients p ON p.patient_id = c.patient_id', 'p.is_archived = 0 AND c.is_archived = 0', $sql, fn($r) => [
        'consultation_id' => (int)$r['consultation_id'],
        'patient_id' => (int)$r['patient_id'],
        'consultation_date' => day($r['consultation_date']),
        'purok_name' => $r['purok_name'],
        'type_name' => $r['type_name'],
        'type_key' => typeKey($r['type_name']),
        'status_name' => $r['status_name'],
    ] + person($r));
}

// Every active patient, joined with their most recent (non-archived) consultation.
function masterlist(array $req): array
{
    $sql = "SELECT p.patient_id, " . FULL_NAME . " AS name, " . AGE . " AS age, p.sex, p.contact_number, pu.purok_name,
                   (SELECT COUNT(*) FROM consultations x WHERE x.patient_id = p.patient_id AND x.is_archived = 0) AS total_consultations,
                   lc.consultation_date AS last_visit, ct.type_name AS last_type, cs.status_name AS last_status
            FROM patients p
            JOIN puroks pu ON pu.purok_id = p.purok_id
            LEFT JOIN consultations lc ON lc.consultation_id = (
                SELECT x.consultation_id FROM consultations x
                WHERE x.patient_id = p.patient_id AND x.is_archived = 0
                ORDER BY x.consultation_date DESC, x.consultation_id DESC LIMIT 1
            )
            LEFT JOIN consultation_types ct ON ct.consultation_type_id = lc.consultation_type_id
            LEFT JOIN consultation_statuses cs ON cs.status_id = lc.status_id
            WHERE p.is_archived = 0{W}
            ORDER BY p.last_name, p.first_name";

    return paged($req, 'patients p', 'p.is_archived = 0', $sql, fn($r) => [
        'patient_id' => (int)$r['patient_id'],
        'purok_name' => $r['purok_name'],
        'total_consultations' => (int)$r['total_consultations'],
        'last_visit' => day($r['last_visit']),
        'last_type_name' => $r['last_type'],
        'last_type_key' => $r['last_type'] ? typeKey($r['last_type']) : null,
        'last_status' => $r['last_status'],
    ] + person($r));
}

function viewPatient(int $id): array
{
    if ($id <= 0) throw new Exception('Invalid patient ID.');

    $r = one("SELECT p.patient_id, p.birth_date, p.created_at, " . FULL_NAME . " AS name, " . AGE . " AS age, p.sex, p.contact_number, pu.purok_name
              FROM patients p
              JOIN puroks pu ON pu.purok_id = p.purok_id
              WHERE p.patient_id = ? AND p.is_archived = 0", 'i', [$id]);
    if (!$r) throw new Exception('Patient not found.');

    // Every consultation this patient ever had in the barangay (archived ones are hidden).
    $history = all("SELECT c.consultation_id, c.consultation_date, ct.type_name, cs.status_name
                    FROM consultations c
                    JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
                    JOIN consultation_statuses cs ON cs.status_id = c.status_id
                    WHERE c.patient_id = ? AND c.is_archived = 0
                    ORDER BY c.consultation_date DESC, c.consultation_id DESC", 'i', [$id]);

    $p = person($r);
    return [
        'patient' => [
            'id' => (int)$r['patient_id'],
            'name' => $p['name'],
            'age' => $p['age'],
            'sex' => $p['sex'],
            'birth_date' => day($r['birth_date']),
            'contact' => $r['contact_number'],
            'purok' => $r['purok_name'],
            'registered' => day($r['created_at']),
        ],
        'consultations' => array_map(fn($h) => [
            'consultation_id' => (int)$h['consultation_id'],
            'consultation_date' => day($h['consultation_date']),
            'type_name' => $h['type_name'],
            'type_key' => typeKey($h['type_name']),
            'status_name' => $h['status_name'],
        ], $history),
    ];
}

function viewConsultation(int $id): array
{
    if ($id <= 0) throw new Exception('Invalid consultation ID.');

    $r = one("SELECT c.patient_id, c.consultation_date, ct.type_name, cs.status_name, " . FULL_NAME . " AS name, " . AGE . " AS age, p.sex, p.contact_number, pu.purok_name
              FROM consultations c
              JOIN patients p ON p.patient_id = c.patient_id
              JOIN puroks pu ON pu.purok_id = p.purok_id
              JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
              JOIN consultation_statuses cs ON cs.status_id = c.status_id
              WHERE c.consultation_id = ?", 'i', [$id]);
    if (!$r) throw new Exception('Consultation not found.');

    $type = typeKey($r['type_name']);
    $record = isset(DETAIL[$type]) ? one(DETAIL[$type], 'i', [$id]) : null;
    $details = [];
    foreach ($record ?? [] as $label => $value) if ($value !== null && $value !== '') $details[] = ['label' => $label, 'value' => (string)$value];

    $p = person($r);
    return [
        'patient' => ['id' => (int)$r['patient_id'], 'name' => $p['name'], 'age' => $p['age'], 'sex' => $p['sex'], 'contact' => $r['contact_number'], 'purok' => $r['purok_name']],
        'type_name' => $r['type_name'],
        'type_key' => $type,
        'consultation_date' => $r['consultation_date'],
        'status' => $r['status_name'],
        'details' => $details,
    ];
}

function stats(): array
{
    // "Follow-up" = the patient already had an earlier (non-archived) consultation.
    $s = one("SELECT COUNT(*) AS total,
                     COALESCE(SUM(cs.status_name = 'Done'), 0) AS completed,
                     COALESCE(SUM(EXISTS (SELECT 1 FROM consultations x WHERE x.patient_id = c.patient_id AND x.is_archived = 0 AND x.consultation_date < c.consultation_date)), 0) AS follow_up
              FROM consultations c
              JOIN patients p ON p.patient_id = c.patient_id
              JOIN consultation_statuses cs ON cs.status_id = c.status_id
              WHERE p.is_archived = 0 AND c.is_archived = 0 AND " . THIS_MONTH);

    $byType = array_fill_keys(array_keys(TYPES), 0);
    $rows = all("SELECT ct.type_name, COUNT(*) AS n
                 FROM consultations c
                 JOIN patients p ON p.patient_id = c.patient_id
                 JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
                 WHERE p.is_archived = 0 AND c.is_archived = 0 AND " . THIS_MONTH . "
                 GROUP BY ct.consultation_type_id, ct.type_name");
    foreach ($rows as $r) if (isset($byType[typeKey($r['type_name'])])) $byType[typeKey($r['type_name'])] = (int)$r['n'];

    $new = one("SELECT COUNT(*) AS n FROM patients WHERE is_archived = 0 AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");

    return ['total' => (int)$s['total'], 'follow_up' => (int)$s['follow_up'], 'new_patients' => (int)$new['n'], 'completed' => (int)$s['completed'], 'by_type' => $byType];
}

/* ---------- writes ---------- */

// Existing patient: nothing is inserted, the saved patients row is simply reused.
function existingPatient(int $id): int
{
    if ($id <= 0) throw new Exception('Please select an existing patient.');
    if (!one('SELECT patient_id FROM patients WHERE patient_id = ? AND is_archived = 0', 'i', [$id])) throw new Exception('The selected patient does not exist.');
    return $id;
}

// New patient: automatically inserted into `patients` (which is what the masterlist reads from).
function newPatient($p): int
{
    if (!is_array($p)) throw new Exception('Invalid patient data.');

    $d = pick($p, ['first_name' => 's', 'middle_name' => 's', 'last_name' => 's', 'birth_date' => 's']);
    $d['sex'] = strtolower(trim((string)($p['sex'] ?? '')));
    $d['purok_id'] = (int)($p['purok_id'] ?? 0);
    $d['contact_number'] = nStr($p['contact_number'] ?? null);

    foreach (
        [
            [$d['first_name'] === null, 'First name is required.'],
            [$d['last_name'] === null, 'Last name is required.'],
            [$d['birth_date'] === null, 'Birth date is required.'],
            [!in_array($d['sex'], ['male', 'female', 'other'], true), 'Please select a valid sex.'],
            [$d['purok_id'] <= 0, 'Please select a purok.'],
        ] as [$invalid, $message]
    ) if ($invalid) throw new Exception($message);

    // Same name + birth date already in the masterlist? Reuse that patient instead of creating a duplicate.
    $dup = one('SELECT patient_id FROM patients WHERE is_archived = 0 AND first_name = ? AND last_name = ? AND birth_date = ? LIMIT 1', 'sss', [$d['first_name'], $d['last_name'], $d['birth_date']]);
    if ($dup) return (int)$dup['patient_id'];

    return ins('patients', $d);
}

function createConsultation(array $in): array
{
    $type = trim((string)($in['type'] ?? ''));
    $c = $in['consultation'] ?? [];
    if (!isset(TYPES[$type])) throw new Exception('Invalid consultation type.');
    if (!is_array($c)) throw new Exception('Invalid consultation data.');

    $pid = ($in['patient_mode'] ?? 'existing') === 'existing' ? existingPatient((int)($in['patient_id'] ?? 0)) : newPatient($in['patient'] ?? []);
    $date = trim((string)($c['consultation_date'] ?? '')) ?: date('Y-m-d');

    $cid = ins('consultations', [
        'patient_id' => $pid,
        'consultation_type_id' => lookup('consultation_types', 'consultation_type_id', 'type_name', TYPES[$type]),
        'status_id' => lookup('consultation_statuses', 'status_id', 'status_name', ($c['status'] ?? '') === 'Done' ? 'Done' : 'Ongoing'),
        'consultation_date' => strlen($date) === 10 ? "$date 00:00:00" : $date,
    ]);

    switch ($type) {
        case 'blood_sugar':
            $value = nFloat($c['blood_sugar_value'] ?? null) ?? throw new Exception('Blood sugar value is required.');
            $unit = in_array($c['unit'] ?? '', ['mg/dL', 'mmol/L'], true) ? $c['unit'] : 'mg/dL';
            ins('blood_sugar_records', ['consultation_id' => $cid, 'blood_sugar_value' => $value, 'unit' => $unit, 'signature' => nStr($c['signature'] ?? null)]);
            break;

        case 'prescription':
            $medicine = nStr($c['medicine_name'] ?? null) ?? throw new Exception('Medicine name is required.');
            ins('prescription_records', ['consultation_id' => $cid, 'medicine_name' => $medicine] + pick($c, ['dosage' => 's', 'frequency' => 's', 'duration' => 's', 'instructions' => 's', 'signature' => 's']));
            break;

        case 'prenatal':
            // One maternal record per patient: reuse and refresh it if it already exists.
            $record = pick($c, ['husband_name' => 's', 'philhealth_number' => 's', 'lmp' => 's', 'edc' => 's', 'gravida' => 'i', 'para' => 'i', 'tt_status' => 's']);
            $record['gravida'] ??= 0;
            $record['para'] ??= 0;

            $old = one('SELECT prenatal_record_id AS id FROM prenatal_records WHERE patient_id = ? ORDER BY prenatal_record_id DESC LIMIT 1', 'i', [$pid]);
            if ($old) {
                $rid = (int)$old['id'];
                upd('prenatal_records', $record, 'prenatal_record_id', $rid);
            } else $rid = ins('prenatal_records', ['patient_id' => $pid] + $record);

            ins('prenatal_visits', ['prenatal_record_id' => $rid, 'consultation_id' => $cid, 'visit_date' => $date] + pick($c, [
                'blood_pressure' => 's',
                'weight_kg' => 'f',
                'height_cm' => 'f',
                'bmi' => 'f',
                'age_of_gestation_weeks' => 'i',
                'age_of_gestation_days' => 'i',
                'fundal_height_cm' => 'f',
                'fetal_heart_rate' => 'i',
                'health_teaching' => 's',
            ]));
            break;

        case 'family_planning':
            $item = nStr($c['item_name'] ?? null) ?? throw new Exception('Family planning item is required.');
            $received = (int)($c['quantity_received'] ?? 0);
            $issued = (int)($c['quantity_issued'] ?? 0);
            $balance = ($c['balance'] ?? '') === '' ? max(0, $received - $issued) : (int)$c['balance'];
            ins('family_planning_dispensing', [
                'patient_id' => $pid,
                'consultation_id' => $cid,
                'item_name' => $item,
                'quantity_received' => $received,
                'quantity_issued' => $issued,
                'balance' => $balance,
                'dispensing_date' => $date,
                'signature' => nStr($c['signature'] ?? null),
            ]);
            break;

        case 'child_immunization':
            $vaccineId = (int)($c['vaccine_id'] ?? 0);
            if ($vaccineId <= 0) throw new Exception('Please select a vaccine.');

            // One child profile per patient.
            if (!one('SELECT child_profile_id FROM child_profiles WHERE patient_id = ?', 'i', [$pid]))
                ins('child_profiles', ['patient_id' => $pid] + pick($c, ['mother_name' => 's', 'parents_philhealth_number' => 's', 'newborn_screening_date' => 's']));

            $measures = array_map(fn($x) => $x ?? 0.0, pick($c, ['height_cm' => 'f', 'weight_kg' => 'f', 'age_in_months' => 'f', 'paracetamol_dose_ml' => 'f']));
            $visitId = ins('immunization_visits', ['consultation_id' => $cid] + $measures + ['cold_compress' => empty($c['cold_compress']) ? 0 : 1]
                + pick($c, ['advised' => 's', 'next_visit_date' => 's', 'parent_signature' => 's']));

            ins('immunizations', [
                'immunization_visit_id' => $visitId,
                'vaccine_id' => $vaccineId,
                'dose_number' => nInt($c['dose_number'] ?? null),
                'administered_date' => nStr($c['administered_date'] ?? null) ?? $date,
                'remarks' => nStr($c['remarks'] ?? null),
            ]);
            break;
    }

    return ['consultation_id' => $cid, 'patient_id' => $pid];
}

try {
    $action = $_GET['action'] ?? '';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        respond(true, match ($action) {
            'meta' => meta(),
            'patients' => searchPatients(trim($_GET['q'] ?? '')),
            'list' => listConsultations($_GET),
            'masterlist' => masterlist($_GET),
            'patient' => viewPatient((int)($_GET['patient_id'] ?? 0)),
            'view' => viewConsultation((int)($_GET['consultation_id'] ?? 0)),
            'stats' => stats(),
            default => throw new Exception('Unknown GET action.'),
        });
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Unsupported request method.');

    $in = input();
    $consultationId = (int)($in['consultation_id'] ?? 0);
    $patientId = (int)($in['patient_id'] ?? 0);

    switch ($action) {
        case 'create':
            respond(true, inTransaction(fn() => createConsultation($in)), 'Consultation saved successfully.');

        case 'update_status':
            if ($consultationId <= 0) throw new Exception('Invalid consultation ID.');
            $status = ($in['status'] ?? '') === 'Done' ? 'Done' : 'Ongoing';
            q('UPDATE consultations SET status_id = ? WHERE consultation_id = ?', 'ii', [lookup('consultation_statuses', 'status_id', 'status_name', $status), $consultationId]);
            respond(true, null, 'Consultation status updated.');

        case 'archive_consultation':
            // Only this one consultation. The patient and their other consultations are untouched.
            if ($consultationId <= 0) throw new Exception('Invalid consultation ID.');
            q('UPDATE consultations SET is_archived = 1 WHERE consultation_id = ?', 'i', [$consultationId]);
            respond(true, null, 'Consultation archived successfully.');

        case 'archive_patient':
            // Archiving a patient archives all of their consultations too.
            if ($patientId <= 0) throw new Exception('Invalid patient ID.');
            inTransaction(function () use ($patientId) {
                q('UPDATE consultations SET is_archived = 1 WHERE patient_id = ?', 'i', [$patientId]);
                q('UPDATE patients SET is_archived = 1 WHERE patient_id = ?', 'i', [$patientId]);
            });
            respond(true, null, 'Patient archived successfully.');

        default:
            throw new Exception('Unknown POST action.');
    }
} catch (Throwable $e) {
    http_response_code(500);
    respond(false, null, $e->getMessage());
}
