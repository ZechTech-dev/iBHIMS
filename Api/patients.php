<?php

declare(strict_types=1);

require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"]);
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../classes/Notifications.php";
require_once __DIR__ . "/../process/medicine-status.php";
require_once __DIR__ . "/../config/medicine-status-schema.php";
require_once __DIR__ . "/../components/pagination.php";

header("Content-Type: application/json; charset=utf-8");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db = (new Database())->getConnection();
$db->set_charset("utf8mb4");

const TYPES = [
    "blood_sugar" => "Blood Sugar",
    "prescription" => "Prescription",
    "prenatal" => "Pre-Natal Check-up",
    "family_planning" => "Family Planning",
    "child_immunization" => "Child Immunization",
];

const STATUS_DONE = "Done";
const STATUS_FOLLOW_UP = "For Follow-up";

const FULL_NAME = "TRIM(CONCAT(p.first_name, ' ', CASE WHEN p.middle_name IS NULL OR TRIM(p.middle_name) = '' OR LOWER(TRIM(p.middle_name)) = 'not stated' THEN '' ELSE CONCAT(p.middle_name, ' ') END, p.last_name))";
const AGE = "TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE())";
const THIS_MONTH = "DATE_FORMAT(c.consultation_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";

const DETAIL = [
    "blood_sugar" => "
        SELECT CONCAT(blood_sugar_value, ' ', unit) AS `Blood Sugar`,
               signature AS `Attending Staff`
        FROM blood_sugar_records
        WHERE consultation_id = ?",

    "prescription" => "
        SELECT pr.medicine_name AS `Medicine`,
               IF(pr.quantity IS NULL, NULL, CONCAT(pr.quantity, ' ', COALESCE(m.unit, ''))) AS `Quantity`,
               pr.dosage AS `Dosage`,
               pr.frequency AS `Frequency`,
               pr.duration AS `Duration`,
               pr.instructions AS `Instructions`,
               pr.signature AS `Prescribed By`
        FROM prescription_records pr
        LEFT JOIN medicines m ON m.medicine_id = pr.medicine_id
        WHERE pr.consultation_id = ?
        ORDER BY pr.prescription_record_id",

    "prenatal" => "
        SELECT pr.husband_name AS `Husband Name`,
               pr.philhealth_number AS `PhilHealth Number`,
               pr.lmp AS `LMP`,
               pr.edc AS `EDC`,
               pr.gpa AS `GPA`,
               pr.tt_status AS `TT Status`,
               pv.blood_pressure AS `Blood Pressure`,
               pv.weight_kg AS `Weight`,
               pv.height_cm AS `Height`,
               pv.bmi AS `BMI`,
               IF(pv.age_of_gestation_weeks IS NULL, 'Not stated', CONCAT(pv.age_of_gestation_weeks, ' weeks')) AS `AOG`,
               pv.fundal_height_cm AS `Fundal Height`,
               pv.fetal_heart_rate AS `Fetal Heart Rate`,
               pv.health_teaching AS `Health Teaching`
        FROM prenatal_visits pv
        JOIN prenatal_records pr ON pr.prenatal_record_id = pv.prenatal_record_id
        WHERE pv.consultation_id = ?",

    "family_planning" => "
        SELECT f.item_name AS `Item`,
               d.quantity_received AS `Quantity Received`,
               d.quantity_issued AS `Quantity Issued`,
               d.balance AS `Balance`,
               d.signature AS `Client Signature`
        FROM family_planning_dispensing d
        JOIN family_planning_items f ON f.item_id = d.item_id
        WHERE d.consultation_id = ?
        ORDER BY d.dispensing_id",

    "child_immunization" => "
        SELECT iv.height_cm AS `Height`,
               iv.weight_kg AS `Weight`,
               iv.age_in_months AS `Age in Months`,
               v.vaccine_name AS `Vaccine`,
               i.dose_number AS `Dose Number`,
               i.administered_date AS `Date Administered`,
               iv.paracetamol_dose_ml AS `Paracetamol Dose`,
               IF(iv.cold_compress, 'Yes', 'No') AS `Cold Compress`,
               iv.advised AS `Advice`,
               iv.next_visit_date AS `Next Visit`,
               iv.parent_signature AS `Parent/Guardian Signature`
        FROM immunization_visits iv
        LEFT JOIN immunizations i ON i.immunization_visit_id = iv.immunization_visit_id
        LEFT JOIN vaccines v ON v.vaccine_id = i.vaccine_id
        WHERE iv.consultation_id = ?",
];

const EDIT = [
    "blood_sugar" => [
        [
            "blood_sugar_records",
            "consultation_id",
            ["blood_sugar_value" => "f", "unit" => "s", "signature" => "s"],
        ],
    ],
    "prescription" => [
        [
            "prescription_records",
            "consultation_id",
            [],
        ],
    ],
    "prenatal" => [
        [
            "prenatal_records",
            "prenatal_record_id",
            [
                "husband_name" => "s",
                "philhealth_number" => "s",
                "lmp" => "s",
                "edc" => "s",
                "gpa" => "s",
                "tt_status" => "s",
            ],
        ],
        [
            "prenatal_visits",
            "consultation_id",
            [
                "blood_pressure" => "s",
                "weight_kg" => "f",
                "height_cm" => "f",
                "bmi" => "f",
                "age_of_gestation_weeks" => "i",
                "age_of_gestation_days" => "i",
                "fundal_height_cm" => "f",
                "fetal_heart_rate" => "i",
                "health_teaching" => "s",
            ],
        ],
    ],
    "family_planning" => [],
    "child_immunization" => [
        [
            "immunization_visits",
            "consultation_id",
            [
                "height_cm" => "f0",
                "weight_kg" => "f0",
                "age_in_months" => "f0",
                "paracetamol_dose_ml" => "f0",
                "cold_compress" => "i0",
                "advised" => "s",
                "next_visit_date" => "s",
                "parent_signature" => "s",
            ],
        ],
        [
            "immunizations",
            "immunization_visit_id",
            ["vaccine_id" => "i", "dose_number" => "i", "administered_date" => "s"],
        ],
    ],
];

const VIA = [
    "prenatal_record_id" => "prenatal_visits",
    "immunization_visit_id" => "immunization_visits",
];

const DATE_COL = [
    "prenatal" => ["prenatal_visits", "visit_date"],
];

function respond(bool $ok, $data = null, string $msg = ""): never
{
    echo json_encode(["success" => $ok, "message" => $msg, "data" => $data]);
    exit();
}

function input(): array
{
    $json = json_decode(file_get_contents("php://input") ?: "", true);

    return is_array($json) ? $json : $_POST;
}

function nStr($v): ?string
{
    $v = trim((string) ($v ?? ""));

    return $v === "" ? null : $v;
}

function nInt($v): ?int
{
    return $v === null || $v === "" ? null : (int) $v;
}

function nFloat($v): ?float
{
    return $v === null || $v === "" ? null : (float) $v;
}

function day($v): ?string
{
    return $v ? substr((string) $v, 0, 10) : null;
}

function validName(?string $value, string $label): string
{
    $value = trim((string) $value);
    if ($value === "" || !preg_match("/^[\p{L}]+(?:[ '-][\p{L}]+)*$/u", $value)) {
        throw new InvalidArgumentException("$label may contain letters, spaces, hyphens, and apostrophes only.");
    }
    return $value;
}

function validDateValue($value, string $label, bool $required = false): ?string
{
    $value = trim((string) ($value ?? ""));
    if ($value === "") {
        if ($required) throw new InvalidArgumentException("$label is required.");
        return null;
    }
    $d = DateTime::createFromFormat("Y-m-d", $value);
    if (!$d || $d->format("Y-m-d") !== $value) {
        throw new InvalidArgumentException("Please enter a valid $label.");
    }
    return $value;
}

function parseAog($value): array
{
    $value = trim((string) ($value ?? ""));
    if (!preg_match("/^(\\d{1,2})\\s*(?:weeks?|w)?$/i", $value, $m)) {
        throw new InvalidArgumentException("AOG must be entered in weeks, for example 14 weeks.");
    }
    $weeks = (int) $m[1];
    if ($weeks < 1 || $weeks > 45) {
        throw new InvalidArgumentException("AOG must be between 1 and 45 weeks.");
    }
    return [$weeks, 0];
}

function validBloodPressure($value): string
{
    $value = trim((string) ($value ?? ""));
    if (!preg_match("/^(\d{2,3})\/(\d{2,3})$/", $value, $m)) {
        throw new InvalidArgumentException("Blood pressure must use the format 120/80.");
    }
    $sys = (int) $m[1];
    $dia = (int) $m[2];
    if ($sys < 70 || $sys > 250 || $dia < 40 || $dia > 150 || $dia >= $sys) {
        throw new InvalidArgumentException("Please enter a valid blood pressure.");
    }
    return "$sys/$dia";
}

function validGpa($value): string
{
    $value = trim((string) ($value ?? ""));
    if (!preg_match("/^\d{1,2}\s*-\s*\d{1,2}\s*-\s*\d{1,2}$/", $value)) {
        throw new InvalidArgumentException("GPA must contain three numbers, for example 2-1-0.");
    }
    return preg_replace('/\s+/', '', $value);
}

function prescriptionText($value, string $label, int $max = 100): ?string
{
    $value = trim((string) ($value ?? ""));
    if ($value === "") return null;
    if (strlen($value) > $max || !preg_match('/^[A-Za-z0-9 .-]+$/', $value)) {
        throw new InvalidArgumentException("$label contains invalid characters or is too long.");
    }
    return $value;
}

function typeKey(string $name): string
{
    $key = array_search($name, TYPES, true);

    if ($key !== false) {
        return $key;
    }
    if ($name === "Pre-Natal Check up") {
        return "prenatal";
    }

    return strtolower(preg_replace("/[^a-z0-9]+/i", "_", $name));
}

function person(array $r): array
{
    return [
        "name" => $r["name"],
        "age" => $r["age"] !== null ? (int) $r["age"] : "Not stated",
        "sex" => ucfirst(strtolower($r["sex"])),
        "contact_number" => trim((string) $r["contact_number"]) !== "" ? $r["contact_number"] : "Not stated",
    ];
}

function pick(array $c, array $spec): array
{
    $out = [];

    foreach ($spec as $k => $t) {
        $out[$k] = match ($t) {
            "i" => nInt($c[$k] ?? null),
            "f" => nFloat($c[$k] ?? null),
            "i0" => nInt($c[$k] ?? null) ?? 0,
            "f0" => nFloat($c[$k] ?? null) ?? 0.0,
            default => nStr($c[$k] ?? null),
        };
    }

    return $out;
}

function q(string $sql, string $types = "", array $params = []): mysqli_stmt
{
    global $db;

    $stmt = $db->prepare($sql);

    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    return $stmt;
}

function all(string $sql, string $types = "", array $params = []): array
{
    return q($sql, $types, $params)
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);
}

function one(string $sql, string $types = "", array $params = []): ?array
{
    return all($sql, $types, $params)[0] ?? null;
}

function bindTypes(array $values): string
{
    return implode("", array_map(fn($x) => is_int($x) ? "i" : (is_float($x) ? "d" : "s"), $values));
}

function ins(string $table, array $d): int
{
    global $db;

    $cols = implode(", ", array_keys($d));
    $marks = implode(", ", array_fill(0, count($d), "?"));

    q("INSERT INTO $table ($cols) VALUES ($marks)", bindTypes($d), array_values($d));

    return $db->insert_id;
}

function upd(string $table, array $d, string $idCol, int $id): int
{
    $set = implode(", ", array_map(fn($k) => "$k = ?", array_keys($d)));

    return q("UPDATE $table SET $set WHERE $idCol = ?", bindTypes($d) . "i", [...array_values($d), $id])->affected_rows;
}

function lookup(string $table, string $idCol, string $nameCol, string $name): int
{
    $r = one("SELECT $idCol AS id FROM $table WHERE $nameCol = ? LIMIT 1", "s", [$name]);

    return $r ? (int) $r["id"] : ins($table, [$nameCol => $name]);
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

function searchSql(string $s, int $purok = 0, string $typeName = ""): array
{
    $sql = "";
    $types = "";
    $params = [];

    if ($s !== "") {
        $like = "%$s%";
        $sql .=
            " AND (CONCAT(p.first_name, ' ', COALESCE(p.middle_name, ''), ' ', p.last_name) LIKE ? OR p.contact_number LIKE ?)";
        $types .= "ss";
        array_push($params, $like, $like);
    }

    if ($purok > 0) {
        $sql .= " AND p.purok_id = ?";
        $types .= "i";
        $params[] = $purok;
    }

    if ($typeName !== "") {
        $sql .= " AND ct.type_name = ?";
        $types .= "s";
        $params[] = $typeName;
    }

    return [$sql, $types, $params];
}

function paged(
    array $req,
    string $countFrom,
    string $base,
    string $sql,
    callable $map,
    bool $byType = false,
    int $patientId = 0,
): array {
    $typeName = $byType ? TYPES[(string) ($req["type"] ?? "")] ?? "" : "";

    [$w, $t, $p] = searchSql(trim($req["q"] ?? ""), (int) ($req["purok_id"] ?? 0), $typeName);
    if ($patientId > 0) {
        $w .= " AND p.patient_id = ?";
        $t .= "i";
        $p[] = $patientId;
    }

    $total = (int) one("SELECT COUNT(*) AS n FROM $countFrom WHERE $base$w", $t, $p)["n"];
    $page = max(1, (int) ($req["page"] ?? 1));
    $pager = new Pagination($total, $page, 10, "page");
    $rows = all(str_replace("{W}", $w, $sql) . " LIMIT ? OFFSET ?", $t . "ii", [
        ...$p,
        $pager->getLimit(),
        $pager->getOffset(),
    ]);

    return [
        "items" => array_map($map, $rows),
        "page" => $pager->getCurrentPage(),
        "per_page" => $pager->getLimit(),
        "total" => $total,
        "totalPages" => $pager->getTotalPages(),
        "pagination" => $pager->toArray(),
    ];
}

function meta(): array
{
    $list = fn(string $id, string $name, string $table) => array_map(
        fn($r) => ["id" => (int) $r["id"], "name" => $r["name"]],
        all("SELECT $id AS id, $name AS name FROM $table ORDER BY $name"),
    );

    return [
        "puroks" => $list("purok_id", "purok_name", "puroks"),
        "vaccines" => $list("vaccine_id", "vaccine_name", "vaccines"),
        "family_planning_items" => $list("item_id", "item_name", "family_planning_items"),
    ];
}

function searchPatients(string $s, string $type = ""): array
{
    [$w, $t, $p] = searchSql($s);
    if ($type === "prenatal") {
        $w .= " AND p.sex = 'Female'";
    }

    return all(
        "SELECT p.patient_id AS id, p.first_name, p.middle_name, p.last_name, p.birth_date, p.sex, p.contact_number, pu.purok_name AS purok
         FROM patients p
         LEFT JOIN puroks pu ON pu.purok_id = p.purok_id
         WHERE p.is_archived = 0$w
         ORDER BY p.last_name, p.first_name
         LIMIT 30",
        $t,
        $p,
    );
}

function listConsultations(array $req): array
{
    $sql =
        "SELECT c.consultation_id, c.patient_id, c.consultation_date, " .
        FULL_NAME .
        " AS name, " .
        AGE .
        " AS age,
                   p.sex, p.contact_number, pu.purok_name, ct.type_name, cs.status_name
            FROM consultations c
            JOIN patients p ON p.patient_id = c.patient_id
            LEFT JOIN puroks pu ON pu.purok_id = p.purok_id
            JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
            JOIN consultation_statuses cs ON cs.status_id = c.status_id
            WHERE p.is_archived = 0 AND c.is_archived = 0{W}
            ORDER BY c.consultation_id DESC";

    $countFrom = 'consultations c
                  JOIN patients p ON p.patient_id = c.patient_id
                  LEFT JOIN puroks pu ON pu.purok_id = p.purok_id
                  JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
                  JOIN consultation_statuses cs ON cs.status_id = c.status_id';

    $map = fn($r) => [
        "consultation_id" => (int) $r["consultation_id"],
        "patient_id" => (int) $r["patient_id"],
        "consultation_date" => day($r["consultation_date"]),
        "purok_name" => $r["purok_name"],
        "type_name" => $r["type_name"],
        "type_key" => typeKey($r["type_name"]),
        "status_name" => $r["status_name"],
    ] + person($r);

    return paged($req, $countFrom, "p.is_archived = 0 AND c.is_archived = 0", $sql, $map, true);
}

function masterlist(array $req): array
{
    $sql =
        "SELECT p.patient_id, " .
        FULL_NAME .
        " AS name, " .
        AGE .
        " AS age, p.sex, p.contact_number, pu.purok_name,
                   (SELECT COUNT(*) FROM consultations x WHERE x.patient_id = p.patient_id AND x.is_archived = 0) AS total_consultations,
                   lc.consultation_date AS last_visit, ct.type_name AS last_type, cs.status_name AS last_status
            FROM patients p
            LEFT JOIN puroks pu ON pu.purok_id = p.purok_id
            LEFT JOIN consultations lc ON lc.consultation_id = (
                SELECT x.consultation_id FROM consultations x
                WHERE x.patient_id = p.patient_id AND x.is_archived = 0
                ORDER BY x.consultation_date DESC, x.consultation_id DESC LIMIT 1
            )
            LEFT JOIN consultation_types ct ON ct.consultation_type_id = lc.consultation_type_id
            LEFT JOIN consultation_statuses cs ON cs.status_id = lc.status_id
            WHERE p.is_archived = 0{W}
            ORDER BY p.created_at DESC, p.patient_id DESC";

    $map = fn($r) => [
        "patient_id" => (int) $r["patient_id"],
        "purok_name" => $r["purok_name"],
        "total_consultations" => (int) $r["total_consultations"],
        "last_visit" => day($r["last_visit"]),
        "last_type_name" => $r["last_type"],
        "last_type_key" => $r["last_type"] ? typeKey($r["last_type"]) : null,
        "last_status" => $r["last_status"],
    ] + person($r);

    return paged($req, "patients p", "p.is_archived = 0", $sql, $map, false, (int) ($req["patient_id"] ?? 0));
}

function viewPatient(int $id): array
{
    if ($id <= 0) {
        throw new InvalidArgumentException("Invalid patient ID.");
    }

    $r = one(
        "SELECT p.patient_id, p.birth_date, p.created_at, " .
            FULL_NAME .
            " AS name, " .
            AGE .
            " AS age,
                p.sex, p.contact_number, p.first_name, p.middle_name, p.last_name, p.purok_id, pu.purok_name
         FROM patients p
         LEFT JOIN puroks pu ON pu.purok_id = p.purok_id
         WHERE p.patient_id = ? AND p.is_archived = 0",
        "i",
        [$id],
    );

    if (!$r) {
        throw new InvalidArgumentException("Patient not found.");
    }

    $history = all(
        "SELECT c.consultation_id, c.consultation_date, ct.type_name, cs.status_name
         FROM consultations c
         JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
         JOIN consultation_statuses cs ON cs.status_id = c.status_id
         WHERE c.patient_id = ? AND c.is_archived = 0
         ORDER BY c.consultation_date DESC, c.consultation_id DESC",
        "i",
        [$id],
    );

    $p = person($r);

    return [
        "patient" => [
            "id" => (int) $r["patient_id"],
            "name" => $p["name"],
            "age" => $p["age"],
            "sex" => $p["sex"],
            "birth_date" => day($r["birth_date"]),
            "contact" => $r["contact_number"],
            "purok" => $r["purok_name"],
            "registered" => day($r["created_at"]),

            "raw" => [
                "first_name" => $r["first_name"],
                "middle_name" => $r["middle_name"],
                "last_name" => $r["last_name"],
                "birth_date" => day($r["birth_date"]),
                "sex" => ucfirst(strtolower($r["sex"])),
                "purok_id" => (int) $r["purok_id"],
                "contact_number" => $r["contact_number"],
            ],
        ],
        "consultations" => array_map(
            fn($h) => [
                "consultation_id" => (int) $h["consultation_id"],
                "consultation_date" => day($h["consultation_date"]),
                "type_name" => $h["type_name"],
                "type_key" => typeKey($h["type_name"]),
                "status_name" => $h["status_name"],
            ],
            $history,
        ),
    ];
}

function viewConsultation(int $id): array
{
    if ($id <= 0) {
        throw new InvalidArgumentException("Invalid consultation ID.");
    }

    $r = one(
        "SELECT c.patient_id, c.consultation_date, ct.type_name, cs.status_name, " .
            FULL_NAME .
            " AS name, " .
            AGE .
            " AS age,
                p.sex, p.contact_number, pu.purok_name
         FROM consultations c
         JOIN patients p ON p.patient_id = c.patient_id
         LEFT JOIN puroks pu ON pu.purok_id = p.purok_id
         JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
         JOIN consultation_statuses cs ON cs.status_id = c.status_id
         WHERE c.consultation_id = ?",
        "i",
        [$id],
    );

    if (!$r) {
        throw new InvalidArgumentException("Consultation not found.");
    }

    $type = typeKey($r["type_name"]);
    $details = [];
    if ($type === "prescription" || $type === "family_planning") {
        $records = all(DETAIL[$type], "i", [$id]);
        $many = count($records) > 1;
        foreach ($records as $n => $record) {
            foreach ($record as $label => $value) {
                if (in_array($label, ["Instructions", "Prescribed By", "Client Signature"], true)) continue;
                if ($value === null || $value === "") continue;
                $details[] = ["label" => $many ? "$label " . ($n + 1) : $label, "value" => (string) $value];
            }
        }
        $first = $records[0] ?? [];
        foreach (["Instructions", "Prescribed By", "Client Signature"] as $label) {
            if (($first[$label] ?? "") !== "") $details[] = ["label" => $label, "value" => (string) $first[$label]];
        }
    } else {
        $record = isset(DETAIL[$type]) ? one(DETAIL[$type], "i", [$id]) : null;
        foreach ($record ?? [] as $label => $value) {
            if ($value !== null && $value !== "") $details[] = ["label" => $label, "value" => (string) $value];
        }
    }

    $p = person($r);

    return [
        "patient" => [
            "id" => (int) $r["patient_id"],
            "name" => $p["name"],
            "age" => $p["age"],
            "sex" => $p["sex"],
            "contact" => $r["contact_number"],
            "purok" => $r["purok_name"],
        ],
        "type_name" => $r["type_name"],
        "type_key" => $type,
        "consultation_date" => $r["consultation_date"],
        "status" => $r["status_name"],
        "details" => $details,
    ];
}

function stats(): array
{

    $s = one(
        "SELECT COUNT(*) AS total,
            COALESCE(SUM(cs.status_name = '" .
            STATUS_DONE .
            "'), 0) AS completed,
            COALESCE(SUM(cs.status_name = '" .
            STATUS_FOLLOW_UP .
            "'), 0) AS follow_up
     FROM consultations c
     JOIN patients p ON p.patient_id = c.patient_id
     JOIN consultation_statuses cs ON cs.status_id = c.status_id
     WHERE p.is_archived = 0 AND c.is_archived = 0 AND " .
            THIS_MONTH,
    );

    $byType = array_fill_keys(array_keys(TYPES), 0);
    $rows = all(
        "SELECT ct.type_name, COUNT(*) AS n
         FROM consultations c
         JOIN patients p ON p.patient_id = c.patient_id
         JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
         WHERE p.is_archived = 0 AND c.is_archived = 0 AND " .
            THIS_MONTH .
            "
         GROUP BY ct.consultation_type_id, ct.type_name",
    );

    foreach ($rows as $r) {
        $key = typeKey($r["type_name"]);

        if (isset($byType[$key])) {
            $byType[$key] = (int) $r["n"];
        }
    }

    $new = one(
        "SELECT COUNT(*) AS n FROM patients WHERE is_archived = 0 AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')",
    );

    return [
        "total" => (int) $s["total"],
        "follow_up" => (int) $s["follow_up"],
        "new_patients" => (int) $new["n"],
        "completed" => (int) $s["completed"],
        "by_type" => $byType,
    ];
}

function patientActivityName(int $id, bool $consultation = false): string
{
    $from = $consultation
        ? 'patients p JOIN consultations c ON c.patient_id = p.patient_id'
        : 'patients p';
    $where = $consultation
        ? 'c.consultation_id = ? AND c.is_archived = 0'
        : 'p.patient_id = ?';
    $row = one("SELECT " . FULL_NAME . " AS name FROM $from
        WHERE $where AND p.is_archived = 0 FOR UPDATE", 'i', [$id]);
    if (!$row) {
        throw new InvalidArgumentException('The patient or consultation is no longer available.');
    }
    return $row['name'];
}

function existingPatient(int $id): int
{
    if ($id <= 0) {
        throw new InvalidArgumentException("Please select an existing patient.");
    }

    if (
        !one("SELECT patient_id FROM patients WHERE patient_id = ? AND is_archived = 0", "i", [$id])
    ) {
        throw new InvalidArgumentException("The selected patient does not exist.");
    }

    return $id;
}

function patientData($p): array
{
    if (!is_array($p)) throw new InvalidArgumentException("Invalid patient data.");

    $first = validName($p["first_name"] ?? null, "First name");
    $last = validName($p["last_name"] ?? null, "Last name");
    $middleRaw = trim((string) ($p["middle_name"] ?? ""));
    $middle = $middleRaw === "" || strcasecmp($middleRaw, "Not Stated") === 0 ? null : validName($middleRaw, "Middle name");
    $birth = validDateValue($p["birth_date"] ?? null, "birth date", true);
    if ($birth > date("Y-m-d")) throw new InvalidArgumentException("Birth date cannot be in the future.");

    $sex = ucfirst(strtolower(trim((string) ($p["sex"] ?? ""))));
    if (!in_array($sex, ["Male", "Female", "Other"], true)) throw new InvalidArgumentException("Please select a valid sex.");

    $purokId = (int) ($p["purok_id"] ?? 0);
    if ($purokId <= 0 || !one("SELECT purok_id FROM puroks WHERE purok_id = ?", "i", [$purokId])) {
        throw new InvalidArgumentException("Please select a valid purok.");
    }

    $contact = trim((string) ($p["contact_number"] ?? ""));
    if ($contact !== "" && !preg_match('/^09\d{9}$/', $contact)) {
        throw new InvalidArgumentException("Contact number must be 11 digits starting with 09, for example 09123456789.");
    }

    return [
        "first_name" => $first,
        "middle_name" => $middle,
        "last_name" => $last,
        "birth_date" => $birth,
        "sex" => $sex,
        "purok_id" => $purokId,
        "contact_number" => $contact === "" ? null : $contact,
    ];
}

function newPatient($p): int
{
    $d = patientData($p);

    $dup = one(
        "SELECT patient_id FROM patients WHERE is_archived = 0 AND first_name = ? AND last_name = ? AND birth_date = ? LIMIT 1",
        "sss",
        [$d["first_name"], $d["last_name"], $d["birth_date"]],
    );

    if ($dup) {
        return (int) $dup["patient_id"];
    }

    return ins("patients", $d);
}

// ---------------------------------------------------------------------------
// Inventory-linked dispensing (prescription) and multi-item family planning
// ---------------------------------------------------------------------------

// Add the columns that tie a prescription line to the inventory (safe to run every request).
function ensureDispensingSchema(): void
{
    global $db;
    ensureMedicineStatusSchema($db);
    foreach (["medicine_id" => "INT NULL AFTER consultation_id", "quantity" => "INT NULL AFTER medicine_name"] as $col => $def) {
        if ($db->query("SHOW COLUMNS FROM prescription_records LIKE '$col'")->num_rows === 0) {
            try {
                $db->query("ALTER TABLE prescription_records ADD COLUMN $col $def");
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() !== 1060) throw $e;
            }
        }
    }
}

// Inventory list for the prescription dropdown. When editing, the quantity this consultation
// already took out of stock counts as available again, so the nurse can keep or lower it.
function medicineOptions(int $consultationId = 0): array
{
    $own = [];
    if ($consultationId > 0) {
        foreach (all("SELECT medicine_id, SUM(quantity) AS qty FROM prescription_records WHERE consultation_id = ? AND medicine_id IS NOT NULL GROUP BY medicine_id", "i", [$consultationId]) as $r) {
            $own[(int) $r["medicine_id"]] = (int) $r["qty"];
        }
    }

    $rows = all("SELECT m.medicine_id, m.medicine_name, m.dosage, m.unit, m.stock_units, m.reorder_level, " . medicineStatusSql("m") . " AS display_status
                 FROM medicines m WHERE m.status <> 'Inactive' ORDER BY m.medicine_name");

    return array_map(function ($m) use ($own) {
        $id = (int) $m["medicine_id"];
        $mine = $own[$id] ?? 0;
        $state = $m["display_status"];
        $dispensable = in_array($state, ["In Stock", "Low Stock"], true);
        // Expired stock can never be given out again, only the amount already recorded can be kept.
        $available = $dispensable ? (int) $m["stock_units"] + $mine : $mine + ($state === "Out of Stock" ? (int) $m["stock_units"] : 0);

        return [
            "id" => $id,
            "name" => $m["medicine_name"],
            "dosage" => $m["dosage"],
            "unit" => $m["unit"],
            "stock" => $available,
            "reorder" => (int) $m["reorder_level"],
            "status" => $state,
            "selectable" => $available > 0,
        ];
    }, $rows);
}

// Move stock for one medicine (negative = dispensed, positive = returned) and log it in the inventory.
function adjustStock(int $medicineId, int $delta, string $remarks): void
{
    $m = one("SELECT medicine_name, unit, stock_units, reorder_level, expiration_date, status, manual_expired FROM medicines WHERE medicine_id = ? FOR UPDATE", "i", [$medicineId]);
    if (!$m) {
        if ($delta > 0) return;
        throw new InvalidArgumentException("A selected medicine is no longer in the inventory.");
    }

    $stock = (int) $m["stock_units"];
    if ($delta < 0) {
        $state = medicineStockStatus($stock, (int) $m["reorder_level"], $m["expiration_date"], (string) $m["status"], (bool) $m["manual_expired"]);
        if ($state === "Inactive") throw new InvalidArgumentException($m["medicine_name"] . " is no longer available in the inventory.");
        if ($state === "Expired") throw new InvalidArgumentException($m["medicine_name"] . " is expired and cannot be prescribed.");
        if ($stock + $delta < 0) throw new InvalidArgumentException("Not enough stock for " . $m["medicine_name"] . ". Only $stock " . $m["unit"] . " left in the inventory.");
    }

    q("UPDATE medicines SET stock_units = ? WHERE medicine_id = ?", "ii", [$stock + $delta, $medicineId]);
    q("UPDATE medicines SET status = " . medicineStatusSql() . " WHERE medicine_id = ?", "i", [$medicineId]);

    $userId = (int) ($_SESSION["user_id"] ?? 0);
    if ($userId > 0) {
        ins("inventory_transactions", [
            "medicine_id" => $medicineId,
            "user_id" => $userId,
            "transaction_type" => $delta < 0 ? "Stock Out" : "Adjustment",
            "quantity_changed" => $delta,
            "remarks" => $remarks,
        ]);
    }
}

// Validate every prescription line. Medicines must come from the inventory.
function prescriptionRows($items): array
{
    if (!is_array($items) || !$items) throw new InvalidArgumentException("Add at least one medicine.");

    $rows = [];
    $seen = [];
    foreach ($items as $item) {
        if (!is_array($item)) throw new InvalidArgumentException("Invalid medicine data.");
        $mid = (int) ($item["medicine_id"] ?? 0);
        if ($mid <= 0) throw new InvalidArgumentException("Choose every medicine from the inventory list.");
        if (isset($seen[$mid])) throw new InvalidArgumentException("Each medicine can only be added once. Increase its quantity instead.");
        $seen[$mid] = true;

        $m = one("SELECT medicine_name FROM medicines WHERE medicine_id = ? AND status <> 'Inactive'", "i", [$mid]);
        if (!$m) throw new InvalidArgumentException("A selected medicine is no longer in the inventory.");

        $qty = nInt($item["quantity"] ?? null);
        if ($qty === null || $qty < 1 || $qty > 100000) throw new InvalidArgumentException("Quantity must be a whole number of at least 1.");

        $dosage = prescriptionText($item["dosage"] ?? null, "Dosage");
        $frequency = prescriptionText($item["frequency"] ?? null, "Frequency");
        $duration = prescriptionText($item["duration"] ?? null, "Duration");
        if (!$dosage || !$frequency || !$duration) throw new InvalidArgumentException("Dosage, frequency, and duration are required for every medicine.");

        $rows[] = ["medicine_id" => $mid, "medicine_name" => $m["medicine_name"], "quantity" => $qty, "dosage" => $dosage, "frequency" => $frequency, "duration" => $duration];
    }
    return $rows;
}

// Save the prescription lines and change the inventory by the difference from what was saved before.
function savePrescription(int $cid, array $c): void
{
    $rows = prescriptionRows($c["prescriptions"] ?? []);
    $instructions = nStr($c["instructions"] ?? null);
    $signature = nStr($c["signature"] ?? null);

    $old = [];
    foreach (all("SELECT medicine_id, SUM(quantity) AS qty FROM prescription_records WHERE consultation_id = ? AND medicine_id IS NOT NULL GROUP BY medicine_id", "i", [$cid]) as $r) {
        $old[(int) $r["medicine_id"]] = (int) $r["qty"];
    }
    $new = [];
    foreach ($rows as $r) $new[$r["medicine_id"]] = $r["quantity"];

    $ids = array_unique([...array_keys($old), ...array_keys($new)]);
    sort($ids); // fixed lock order avoids deadlocks between two nurses saving at once
    foreach ($ids as $id) {
        $delta = ($old[$id] ?? 0) - ($new[$id] ?? 0);
        if ($delta !== 0) adjustStock($id, $delta, ($old ? "Prescription edited" : "Prescribed") . " in consultation #$cid");
    }

    q("DELETE FROM prescription_records WHERE consultation_id = ?", "i", [$cid]);
    foreach ($rows as $r) {
        ins("prescription_records", ["consultation_id" => $cid] + $r + ["instructions" => $instructions, "signature" => $signature]);
    }
}

// Validate every family planning line (one row per item, no duplicates).
function familyPlanningRows($items): array
{
    if (!is_array($items) || !$items) throw new InvalidArgumentException("Add at least one family planning item.");

    $rows = [];
    $seen = [];
    foreach ($items as $item) {
        if (!is_array($item)) throw new InvalidArgumentException("Invalid family planning data.");
        $itemId = (int) ($item["item_id"] ?? 0);
        if ($itemId <= 0 || !one("SELECT item_id FROM family_planning_items WHERE item_id = ?", "i", [$itemId])) {
            throw new InvalidArgumentException("Choose every family planning item from the list.");
        }
        if (isset($seen[$itemId])) throw new InvalidArgumentException("Each family planning item can only be added once.");
        $seen[$itemId] = true;

        $received = nInt($item["quantity_received"] ?? null);
        $issued = nInt($item["quantity_issued"] ?? null);
        if ($received === null || $issued === null || $received < 0 || $issued < 0 || $received > 100000 || $issued > 100000) {
            throw new InvalidArgumentException("Quantities must be whole numbers between 0 and 100,000.");
        }
        if ($issued > $received) throw new InvalidArgumentException("Quantity issued cannot be greater than quantity received.");

        $rows[] = ["item_id" => $itemId, "quantity_received" => $received, "quantity_issued" => $issued, "balance" => $received - $issued];
    }
    return $rows;
}

function saveFamilyPlanning(int $cid, int $pid, string $date, array $c): void
{
    $rows = familyPlanningRows($c["items"] ?? []);
    $signature = nStr($c["signature"] ?? null);

    q("DELETE FROM family_planning_dispensing WHERE consultation_id = ?", "i", [$cid]);
    foreach ($rows as $r) {
        ins("family_planning_dispensing", ["patient_id" => $pid, "consultation_id" => $cid, "dispensing_date" => $date, "signature" => $signature] + $r);
    }
}

function createConsultation(array $in): array
{
    $type = trim((string) ($in["type"] ?? ""));
    $c = $in["consultation"] ?? [];

    if (!isset(TYPES[$type])) {
        throw new InvalidArgumentException("Invalid consultation type.");
    }
    if (!is_array($c)) {
        throw new InvalidArgumentException("Invalid consultation data.");
    }

    $isExisting = ($in["patient_mode"] ?? "existing") === "existing";
    $pid = $isExisting
        ? existingPatient((int) ($in["patient_id"] ?? 0))
        : newPatient($in["patient"] ?? []);

    $date = validDateValue($c["consultation_date"] ?? null, "consultation date", true);
    $status = ($c["status"] ?? "") === STATUS_DONE ? STATUS_DONE : STATUS_FOLLOW_UP;
    $followUpOf = (int) ($in["follow_up_of"] ?? 0);

    if ($type === "prenatal") {
        $sex = one("SELECT sex FROM patients WHERE patient_id = ? AND is_archived = 0", "i", [$pid]);
        if (!$sex || strcasecmp($sex["sex"], "Female") !== 0) throw new InvalidArgumentException("Pre-natal consultations are available for female patients only.");
    }

    if ($followUpOf > 0) {
        $parent = one("SELECT consultation_id, patient_id, consultation_type_id FROM consultations WHERE consultation_id = ? AND is_archived = 0", "i", [$followUpOf]);
        if (!$parent || (int) $parent["patient_id"] !== $pid || typeKey((string) one("SELECT type_name FROM consultation_types WHERE consultation_type_id = ?", "i", [(int) $parent["consultation_type_id"]])["type_name"]) !== $type) {
            throw new InvalidArgumentException("The follow-up consultation is not linked to the same patient and consultation type.");
        }
    }

    $cid = ins("consultations", [
        "patient_id" => $pid,
        "consultation_type_id" => lookup(
            "consultation_types",
            "consultation_type_id",
            "type_name",
            TYPES[$type],
        ),
        "status_id" => lookup("consultation_statuses", "status_id", "status_name", $status),
        "consultation_date" => "$date 00:00:00",
        "follow_up_of" => $followUpOf > 0 ? $followUpOf : null,
    ]);

    switch ($type) {
        case "blood_sugar":
            $value = nFloat($c["blood_sugar_value"] ?? null);
            $unit = in_array($c["unit"] ?? "", ["mg/dL", "mmol/L"], true) ? $c["unit"] : "mg/dL";
            if ($value === null) throw new InvalidArgumentException("Blood sugar value is required.");
            if (($unit === "mg/dL" && ($value < 20 || $value > 600)) || ($unit === "mmol/L" && ($value < 1 || $value > 33.3))) throw new InvalidArgumentException("Please enter a valid blood sugar value.");
            ins("blood_sugar_records", [
                "consultation_id" => $cid,
                "blood_sugar_value" => $value,
                "unit" => $unit,
                "signature" => nStr($c["signature"] ?? null),
            ]);
            break;

        case "prescription":
            savePrescription($cid, $c);
            break;

        case "prenatal":
            $gpa = validGpa($c["gpa"] ?? null);
            $philhealth = trim((string) ($c["philhealth_number"] ?? ""));
            if ($philhealth !== "" && !preg_match('/^\d{12}$/', $philhealth)) throw new InvalidArgumentException("PhilHealth number must contain exactly 12 digits.");
            $bp = validBloodPressure($c["blood_pressure"] ?? null);
            $weight = nFloat($c["weight_kg"] ?? null);
            $height = nFloat($c["height_cm"] ?? null);
            $bmi = nFloat($c["bmi"] ?? null);
            $fundal = nFloat($c["fundal_height_cm"] ?? null);
            $fhr = nInt($c["fetal_heart_rate"] ?? null);
            if ($weight === null || $weight < 20 || $weight > 300) throw new InvalidArgumentException("Weight must be between 20 and 300 kg.");
            if ($height === null || $height < 50 || $height > 250) throw new InvalidArgumentException("Height must be between 50 and 250 cm.");
            if ($bmi === null || $bmi < 10 || $bmi > 80) throw new InvalidArgumentException("BMI must be between 10 and 80.");
            if ($fundal === null || $fundal < 1 || $fundal > 60) throw new InvalidArgumentException("Fundal height must be between 1 and 60 cm.");
            if ($fhr === null || $fhr < 80 || $fhr > 220) throw new InvalidArgumentException("Fetal heart rate must be between 80 and 220 bpm.");
            [$aogWeeks, $aogDays] = parseAog($c["aog"] ?? null);
            $record = ["husband_name" => nStr($c["husband_name"] ?? null), "philhealth_number" => $philhealth === "" ? null : $philhealth, "lmp" => validDateValue($c["lmp"] ?? null, "LMP"), "edc" => validDateValue($c["edc"] ?? null, "EDC"), "gpa" => $gpa, "tt_status" => nStr($c["tt_status"] ?? null)];
            $old = one("SELECT prenatal_record_id AS id FROM prenatal_records WHERE patient_id = ? ORDER BY prenatal_record_id DESC LIMIT 1", "i", [$pid]);
            if ($old) {
                $rid = (int) $old["id"];
                upd("prenatal_records", $record, "prenatal_record_id", $rid);
            } else {
                $rid = ins("prenatal_records", ["patient_id" => $pid] + $record);
            }
            ins("prenatal_visits", ["prenatal_record_id" => $rid, "consultation_id" => $cid, "visit_date" => $date, "blood_pressure" => $bp, "weight_kg" => $weight, "height_cm" => $height, "bmi" => $bmi, "age_of_gestation_weeks" => $aogWeeks, "age_of_gestation_days" => $aogDays, "fundal_height_cm" => $fundal, "fetal_heart_rate" => $fhr, "health_teaching" => nStr($c["health_teaching"] ?? null)]);
            break;

        case "family_planning":
            saveFamilyPlanning($cid, $pid, $date, $c);
            break;

        case "child_immunization":
            $vaccineId = (int) ($c["vaccine_id"] ?? 0);

            if ($vaccineId <= 0) {
                throw new InvalidArgumentException("Please select a vaccine.");
            }

            if (
                !one("SELECT child_profile_id FROM child_profiles WHERE patient_id = ?", "i", [
                    $pid,
                ])
            ) {
                ins(
                    "child_profiles",
                    ["patient_id" => $pid] +
                        pick($c, [
                            "mother_name" => "s",
                            "parents_philhealth_number" => "s",
                            "newborn_screening_date" => "s",
                        ]),
                );
            }

            $measures = array_map(
                fn($x) => $x ?? 0.0,
                pick($c, [
                    "height_cm" => "f",
                    "weight_kg" => "f",
                    "age_in_months" => "f",
                    "paracetamol_dose_ml" => "f",
                ]),
            );

            $visitId = ins(
                "immunization_visits",
                ["consultation_id" => $cid] +
                    $measures + ["cold_compress" => empty($c["cold_compress"]) ? 0 : 1] +
                    pick($c, [
                        "advised" => "s",
                        "next_visit_date" => "s",
                        "parent_signature" => "s",
                    ]),
            );

            ins("immunizations", [
                "immunization_visit_id" => $visitId,
                "vaccine_id" => $vaccineId,
                "dose_number" => nInt($c["dose_number"] ?? null),
                "administered_date" => nStr($c["administered_date"] ?? null) ?? $date,
                "remarks" => nStr($c["remarks"] ?? null),
            ]);
            break;
    }

    if ($followUpOf > 0) {
        $doneId = lookup("consultation_statuses", "status_id", "status_name", STATUS_DONE);
        q("UPDATE consultations SET status_id = ? WHERE consultation_id = ?", "ii", [$doneId, $followUpOf]);
        if ($status === STATUS_DONE) {
            $chain = [];
            $cursor = $followUpOf;
            while ($cursor > 0 && !in_array($cursor, $chain, true)) {
                $chain[] = $cursor;
                $row = one("SELECT follow_up_of FROM consultations WHERE consultation_id = ?", "i", [$cursor]);
                $cursor = (int) ($row["follow_up_of"] ?? 0);
            }
            $chain[] = $cid;
            foreach (array_unique($chain) as $chainId) {
                q("UPDATE consultations SET status_id = ? WHERE consultation_id = ?", "ii", [$doneId, $chainId]);
            }
        }
    }
    return ["consultation_id" => $cid, "patient_id" => $pid];
}

function consultationBase(int $id): array
{
    $r = one(
        "SELECT c.consultation_date, ct.type_name, cs.status_name
         FROM consultations c
         JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
         JOIN consultation_statuses cs ON cs.status_id = c.status_id
         WHERE c.consultation_id = ? AND c.is_archived = 0",
        "i",
        [$id],
    );

    if (!$r) {
        throw new InvalidArgumentException("Consultation not found.");
    }

    return $r;
}

function editKey(string $col, int $cid): int
{
    if (!isset(VIA[$col])) {
        return $cid;
    }

    return (int) (one("SELECT $col AS id FROM " . VIA[$col] . " WHERE consultation_id = ?", "i", [
        $cid,
    ])["id"] ?? 0);
}

function castEditValues(array $row, array $spec): array
{
    foreach ($spec as $field => $type) {
        if (!array_key_exists($field, $row) || $row[$field] === null || $row[$field] === "") continue;
        if ($type === "i" || $type === "i0") $row[$field] = (int) $row[$field];
        elseif ($type === "f" || $type === "f0") $row[$field] = (float) $row[$field];
    }
    return $row;
}

function editConsultation(int $id): array
{
    $r = consultationBase($id);
    $type = typeKey($r["type_name"]);
    $values = [];

    if ($type === "prescription") {
        $rows = all("SELECT medicine_id, medicine_name, quantity, dosage, frequency, duration, instructions, signature FROM prescription_records WHERE consultation_id = ? ORDER BY prescription_record_id", "i", [$id]);
        $values["prescriptions"] = array_map(function ($row) {
            $mid = (int) ($row["medicine_id"] ?? 0);
            // Older records only stored the name, so match it to the inventory when possible.
            if ($mid === 0) {
                $match = one("SELECT medicine_id FROM medicines WHERE LOWER(medicine_name) = LOWER(?) AND status <> 'Inactive' LIMIT 1", "s", [$row["medicine_name"]]);
                $mid = (int) ($match["medicine_id"] ?? 0);
            }
            return ["medicine_id" => $mid ?: null, "medicine_name" => $row["medicine_name"], "quantity" => $row["quantity"] === null ? null : (int) $row["quantity"], "dosage" => $row["dosage"], "frequency" => $row["frequency"], "duration" => $row["duration"]];
        }, $rows);
        $values["instructions"] = $rows[0]["instructions"] ?? null;
        $values["signature"] = $rows[0]["signature"] ?? null;
    } elseif ($type === "family_planning") {
        $rows = all("SELECT item_id, quantity_received, quantity_issued, signature FROM family_planning_dispensing WHERE consultation_id = ? ORDER BY dispensing_id", "i", [$id]);
        $values["items"] = array_map(fn($row) => ["item_id" => (int) $row["item_id"], "quantity_received" => (int) $row["quantity_received"], "quantity_issued" => (int) $row["quantity_issued"]], $rows);
        $values["signature"] = $rows[0]["signature"] ?? null;
    } else {
        foreach (EDIT[$type] ?? [] as [$table, $col, $spec]) {
            $values += castEditValues(one("SELECT " . implode(", ", array_keys($spec)) . " FROM $table WHERE $col = ?", "i", [editKey($col, $id)]) ?? [], $spec);
        }
        if ($type === "prenatal") {
            $values["aog"] = isset($values["age_of_gestation_weeks"]) ? ((int) $values["age_of_gestation_weeks"] . " weeks") : "";
        }
    }

    return [
        "type" => $type,
        "type_name" => $r["type_name"],
        "status" => $r["status_name"],
        "consultation_date" => day($r["consultation_date"]),
        "values" => $values,
    ];
}

function updateConsultation(array $in): array
{
    global $db;
    $id = (int) ($in["consultation_id"] ?? 0);
    $patientName = patientActivityName($id, true);
    $c = $in["consultation"] ?? [];

    if (!is_array($c)) {
        throw new InvalidArgumentException("Invalid consultation data.");
    }

    $r = consultationBase($id);
    $type = typeKey($r["type_name"]);
    $date = validDateValue($c["consultation_date"] ?? day($r["consultation_date"]), "consultation date", true);

    $required = [
        "blood_sugar" => "blood_sugar_value",
        "child_immunization" => "vaccine_id",
    ];

    if (isset($required[$type]) && nStr($c[$required[$type]] ?? null) === null) throw new InvalidArgumentException("Please fill in all required fields.");

    $changes = upd("consultations", ["consultation_date" => "$date 00:00:00"], "consultation_id", $id);

    if ($type === "prescription") {
        savePrescription($id, $c);
        $changes++;
    }

    if ($type === "prenatal") {
        $sex = one("SELECT p.sex FROM patients p JOIN consultations c ON c.patient_id = p.patient_id WHERE c.consultation_id = ?", "i", [$id]);
        if (!$sex || strcasecmp($sex["sex"], "Female") !== 0) throw new InvalidArgumentException("Pre-natal consultations are available for female patients only.");
        $bp = validBloodPressure($c["blood_pressure"] ?? null);
        $gpa = validGpa($c["gpa"] ?? null);
        $philhealth = trim((string) ($c["philhealth_number"] ?? ""));
        if ($philhealth !== "" && !preg_match('/^\d{12}$/', $philhealth)) throw new InvalidArgumentException("PhilHealth number must contain exactly 12 digits.");
        $weight = nFloat($c["weight_kg"] ?? null);
        $height = nFloat($c["height_cm"] ?? null);
        $bmi = nFloat($c["bmi"] ?? null);
        $fundal = nFloat($c["fundal_height_cm"] ?? null);
        $fhr = nInt($c["fetal_heart_rate"] ?? null);
        if ($weight === null || $weight < 20 || $weight > 300 || $height === null || $height < 50 || $height > 250 || $bmi === null || $bmi < 10 || $bmi > 80 || $fundal === null || $fundal < 1 || $fundal > 60 || $fhr === null || $fhr < 80 || $fhr > 220) throw new InvalidArgumentException("Please enter valid prenatal measurements.");
        [$aogWeeks, $aogDays] = parseAog($c["aog"] ?? null);
        $rid = editKey("prenatal_record_id", $id);
        $changes += upd("prenatal_records", ["husband_name" => nStr($c["husband_name"] ?? null), "philhealth_number" => $philhealth === "" ? null : $philhealth, "lmp" => validDateValue($c["lmp"] ?? null, "LMP"), "edc" => validDateValue($c["edc"] ?? null, "EDC"), "gpa" => $gpa, "tt_status" => nStr($c["tt_status"] ?? null)], "prenatal_record_id", $rid);
        $changes += upd("prenatal_visits", ["blood_pressure" => $bp, "weight_kg" => $weight, "height_cm" => $height, "bmi" => $bmi, "age_of_gestation_weeks" => $aogWeeks, "age_of_gestation_days" => $aogDays, "fundal_height_cm" => $fundal, "fetal_heart_rate" => $fhr, "health_teaching" => nStr($c["health_teaching"] ?? null)], "consultation_id", $id);
    }

    if ($type === "family_planning") {
        $owner = one("SELECT patient_id FROM consultations WHERE consultation_id = ?", "i", [$id]);
        saveFamilyPlanning($id, (int) $owner["patient_id"], $date, $c);
        $changes++;
    }

    if (!in_array($type, ["prescription", "prenatal", "family_planning"], true)) {
        foreach (EDIT[$type] ?? [] as [$table, $col, $spec]) {
            $changes += upd($table, pick($c, $spec), $col, editKey($col, $id));
        }
    }

    if (isset(DATE_COL[$type])) {
        $changes += upd(DATE_COL[$type][0], [DATE_COL[$type][1] => $date], "consultation_id", $id);
    }

    if ($changes > 0) recordActivityNotification($db, 'consultation', $id, $patientName, 'edited');

    return ["consultation_id" => $id];
}

function updatePatient(array $in): void
{
    global $db;
    $id = existingPatient((int) ($in["patient_id"] ?? 0));
    patientActivityName($id);
    if (upd("patients", patientData($in["patient"] ?? []), "patient_id", $id) > 0) {
        recordActivityNotification($db, 'patient', $id, patientActivityName($id), 'edited');
    }
}

try {
    ensureDispensingSchema();
    $action = $_GET["action"] ?? "";

    if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "GET") {
        respond(
            true,
            match ($action) {
                "meta" => meta(),
                "medicines" => medicineOptions((int) ($_GET["consultation_id"] ?? 0)),
                "patients" => searchPatients(trim($_GET["q"] ?? ""), trim($_GET["type"] ?? "")),
                "list" => listConsultations($_GET),
                "masterlist" => masterlist($_GET),
                "patient" => viewPatient((int) ($_GET["patient_id"] ?? 0)),
                "view" => viewConsultation((int) ($_GET["consultation_id"] ?? 0)),
                "edit" => editConsultation((int) ($_GET["consultation_id"] ?? 0)),
                "stats" => stats(),
                default => throw new InvalidArgumentException("Unknown GET action."),
            },
        );
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new InvalidArgumentException("Unsupported request method.");
    }

    $in = input();
    $consultationId = (int) ($in["consultation_id"] ?? 0);
    $patientId = (int) ($in["patient_id"] ?? 0);

    switch ($action) {
        case "create":
            respond(
                true,
                inTransaction(fn() => createConsultation($in)),
                "Consultation saved successfully.",
            );

        case "update_consultation":
            respond(
                true,
                inTransaction(fn() => updateConsultation($in)),
                "Consultation updated successfully.",
            );

        case "update_patient":
            inTransaction(fn() => updatePatient($in));
            respond(true, null, "Patient updated successfully.");

        case "archive_consultation":

            if ($consultationId <= 0) {
                throw new InvalidArgumentException("Invalid consultation ID.");
            }

            inTransaction(function () use ($consultationId, $db) {
                $name = patientActivityName($consultationId, true);
                q("UPDATE consultations SET is_archived = 1 WHERE consultation_id = ?", "i", [$consultationId]);
                recordActivityNotification($db, 'consultation', $consultationId, $name, 'archived');
            });
            respond(true, null, "Consultation archived successfully.");

        case "archive_patient":

            if ($patientId <= 0) {
                throw new InvalidArgumentException("Invalid patient ID.");
            }

            inTransaction(function () use ($patientId, $db) {
                $name = patientActivityName($patientId);
                q("UPDATE consultations SET is_archived = 1 WHERE patient_id = ?", "i", [
                    $patientId,
                ]);
                q("UPDATE patients SET is_archived = 1 WHERE patient_id = ?", "i", [$patientId]);
                recordActivityNotification($db, 'patient', $patientId, $name, 'archived');
            });
            respond(true, null, "Patient archived successfully.");

        default:
            throw new InvalidArgumentException("Unknown POST action.");
    }
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    respond(false, null, $e->getMessage());
} catch (Throwable $e) {
    error_log("Patients API: " . $e->getMessage());
    http_response_code(500);
    respond(false, null, "Unable to complete this request. Please try again.");
}
