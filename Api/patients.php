<?php

declare(strict_types=1);

require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"]);
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../classes/Notifications.php";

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
        SELECT medicine_name AS `Medicine`,
               dosage AS `Dosage`,
               frequency AS `Frequency`,
               duration AS `Duration`,
               instructions AS `Instructions`,
               signature AS `Prescribed By`
        FROM prescription_records
        WHERE consultation_id = ?
        ORDER BY prescription_record_id",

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
               CONCAT(pv.age_of_gestation_weeks, ' weeks ', pv.age_of_gestation_days, ' days') AS `AOG`,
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
               d.balance AS `Balance`
        FROM family_planning_dispensing d
        JOIN family_planning_items f ON f.item_id = d.item_id
        WHERE d.consultation_id = ?",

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
    "family_planning" => [
        [
            "family_planning_dispensing",
            "consultation_id",
            [
                "item_id" => "i",
                "quantity_received" => "i0",
                "quantity_issued" => "i0",
                "balance" => "i0",
                "signature" => "s",
            ],
        ],
    ],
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

// Key columns that are reached through the visit row of a consultation.
const VIA = [
    "prenatal_record_id" => "prenatal_visits",
    "immunization_visit_id" => "immunization_visits",
];

// Tables that keep their own copy of the consultation date.
const DATE_COL = [
    "prenatal" => ["prenatal_visits", "visit_date"],
    "family_planning" => ["family_planning_dispensing", "dispensing_date"],
];

/* ---------- helpers ---------- */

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
    if (!preg_match("/^\s*(\d{1,2})\s*(?:weeks?|w)?\s*(?:(?:and|,|-)\s*)?(\d{1,2})\s*(?:days?|d)?\s*$/i", $value, $m)) {
        throw new InvalidArgumentException("AOG must be entered as weeks and days, for example 14 weeks 2 days.");
    }
    $weeks = (int) $m[1];
    $days = (int) $m[2];
    if ($weeks > 45 || $days > 6 || ($weeks === 45 && $days > 0)) {
        throw new InvalidArgumentException("AOG must be within a valid pregnancy range.");
    }
    return [$weeks, $days];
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
        "age" => $r["age"] !== null ? (int) $r["age"] : "—",
        "sex" => ucfirst(strtolower($r["sex"])),
        "contact_number" => $r["contact_number"] ?: "—",
    ];
}

// Reads the wanted fields from $c. Spec: field => 's' (string) | 'i' (int) | 'f' (float); 'i0' / 'f0' default to 0 when empty.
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

// Finds a lookup row by name, or creates it.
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

// Returns [sql, types, params] for the name/contact search, purok filter and (optional) consultation type filter.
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

// $base = fixed WHERE conditions (used for the count). $sql must contain {W} where the filters belong.
// $byType = true only for queries that join consultation_types as "ct".
function paged(
    array $req,
    string $countFrom,
    string $base,
    string $sql,
    callable $map,
    bool $byType = false,
    int $patientId = 0,
): array {
    $page = max(1, (int) ($req["page"] ?? 1));
    $per = min(50, max(1, (int) ($req["per_page"] ?? 8)));
    $typeName = $byType ? TYPES[(string) ($req["type"] ?? "")] ?? "" : "";

    [$w, $t, $p] = searchSql(trim($req["q"] ?? ""), (int) ($req["purok_id"] ?? 0), $typeName);
    if ($patientId > 0) {
        $w .= " AND p.patient_id = ?";
        $t .= "i";
        $p[] = $patientId;
    }

    $total = (int) one("SELECT COUNT(*) AS n FROM $countFrom WHERE $base$w", $t, $p)["n"];
    $rows = all(str_replace("{W}", $w, $sql) . " LIMIT ? OFFSET ?", $t . "ii", [
        ...$p,
        $per,
        ($page - 1) * $per,
    ]);

    return [
        "items" => array_map($map, $rows),
        "page" => $page,
        "per_page" => $per,
        "total" => $total,
        "totalPages" => max(1, (int) ceil($total / $per)),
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
         JOIN puroks pu ON pu.purok_id = p.purok_id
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
            JOIN puroks pu ON pu.purok_id = p.purok_id
            JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
            JOIN consultation_statuses cs ON cs.status_id = c.status_id
            WHERE p.is_archived = 0 AND c.is_archived = 0{W}
            ORDER BY c.consultation_id DESC";

    $countFrom = 'consultations c
                  JOIN patients p ON p.patient_id = c.patient_id
                  JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id';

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

// Every active patient, joined with their most recent (non-archived) consultation.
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
            JOIN puroks pu ON pu.purok_id = p.purok_id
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
         JOIN puroks pu ON pu.purok_id = p.purok_id
         WHERE p.patient_id = ? AND p.is_archived = 0",
        "i",
        [$id],
    );

    if (!$r) {
        throw new InvalidArgumentException("Patient not found.");
    }

    // Every consultation this patient has (archived ones are hidden).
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
            // Raw values that fill the edit form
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
         JOIN puroks pu ON pu.purok_id = p.purok_id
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
    if ($type === "prescription") {
        $records = all(DETAIL[$type], "i", [$id]);
        foreach ($records as $record) {
            $details[] = ["label" => "Medicine", "value" => (string) ($record["Medicine"] ?? "")];
            $details[] = ["label" => "Dosage", "value" => (string) ($record["Dosage"] ?? "")];
            $details[] = ["label" => "Frequency", "value" => (string) ($record["Frequency"] ?? "")];
            $details[] = ["label" => "Duration", "value" => (string) ($record["Duration"] ?? "")];
        }
        $first = $records[0] ?? [];
        if (($first["Instructions"] ?? "") !== "") $details[] = ["label" => "Instructions", "value" => (string) $first["Instructions"]];
        if (($first["Prescribed By"] ?? "") !== "") $details[] = ["label" => "Prescribed By", "value" => (string) $first["Prescribed By"]];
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
    // "Follow-up" = the patient already had an earlier (non-archived) consultation.
    $s = one(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(cs.status_name = '" .
            STATUS_DONE .
            "'), 0) AS completed,
                COALESCE(SUM(EXISTS (
                    SELECT 1 FROM consultations x
                    WHERE x.patient_id = c.patient_id AND x.is_archived = 0 AND x.consultation_date < c.consultation_date
                )), 0) AS follow_up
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

// Existing patient: nothing is inserted, the saved patients row is reused.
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

// Validated `patients` fields from form input (used by both new and edit).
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
    if ($contact !== "" && !preg_match('/^\d{10,13}$/', $contact)) {
        throw new InvalidArgumentException("Contact number must contain 10 to 13 digits only.");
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

    // Same name + birth date already in the masterlist? Reuse that patient.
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

    // Type-specific record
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
            $items = $c["prescriptions"] ?? [];
            if (!is_array($items) || !$items) throw new InvalidArgumentException("Add at least one medicine.");
            $instructions = nStr($c["instructions"] ?? null);
            $signature = nStr($c["signature"] ?? null);
            foreach ($items as $item) {
                if (!is_array($item)) throw new InvalidArgumentException("Invalid medicine data.");
                $medicine = prescriptionText($item["medicine_name"] ?? null, "Medicine", 150);
                $dosage = prescriptionText($item["dosage"] ?? null, "Dosage");
                $frequency = prescriptionText($item["frequency"] ?? null, "Frequency");
                $duration = prescriptionText($item["duration"] ?? null, "Duration");
                if (!$medicine || !$dosage || !$frequency || !$duration) throw new InvalidArgumentException("Medicine, dosage, frequency, and duration are required for every medicine.");
                ins("prescription_records", ["consultation_id" => $cid, "medicine_name" => $medicine, "dosage" => $dosage, "frequency" => $frequency, "duration" => $duration, "instructions" => $instructions, "signature" => $signature]);
            }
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
            if ($old) { $rid = (int) $old["id"]; upd("prenatal_records", $record, "prenatal_record_id", $rid); }
            else { $rid = ins("prenatal_records", ["patient_id" => $pid] + $record); }
            ins("prenatal_visits", ["prenatal_record_id" => $rid, "consultation_id" => $cid, "visit_date" => $date, "blood_pressure" => $bp, "weight_kg" => $weight, "height_cm" => $height, "bmi" => $bmi, "age_of_gestation_weeks" => $aogWeeks, "age_of_gestation_days" => $aogDays, "fundal_height_cm" => $fundal, "fetal_heart_rate" => $fhr, "health_teaching" => nStr($c["health_teaching"] ?? null)]);
            break;

        case "family_planning":
            $item =
                nStr($c["item_name"] ?? null) ??
                throw new InvalidArgumentException("Family planning item is required.");
            $received = nInt($c["quantity_received"] ?? null);
            $issued = nInt($c["quantity_issued"] ?? null);
            if ($received === null || $issued === null || $received < 0 || $issued < 0 || $received > 100000 || $issued > 100000) throw new InvalidArgumentException("Quantities must be whole numbers between 0 and 100,000.");
            if ($issued > $received) throw new InvalidArgumentException("Quantity issued cannot be greater than quantity received.");
            $balance = $received - $issued;

            $itemRow = one(
                "SELECT item_id FROM family_planning_items WHERE item_name = ? LIMIT 1",
                "s",
                [$item],
            );
            if (!$itemRow) {
                throw new InvalidArgumentException("Choose a family planning item from the list.");
            }
            ins("family_planning_dispensing", [
                "patient_id" => $pid,
                "consultation_id" => $cid,
                "item_id" => (int) $itemRow["item_id"],
                "quantity_received" => $received,
                "quantity_issued" => $issued,
                "balance" => $balance,
                "dispensing_date" => $date,
                "signature" => nStr($c["signature"] ?? null),
            ]);
            break;

        case "child_immunization":
            $vaccineId = (int) ($c["vaccine_id"] ?? 0);

            if ($vaccineId <= 0) {
                throw new InvalidArgumentException("Please select a vaccine.");
            }

            // One child profile per patient.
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

// Value of a part's key column for this consultation (some tables are reached through the visit row).
function editKey(string $col, int $cid): int
{
    if (!isset(VIA[$col])) {
        return $cid;
    }

    return (int) (one("SELECT $col AS id FROM " . VIA[$col] . " WHERE consultation_id = ?", "i", [
        $cid,
    ])["id"] ?? 0);
}

// Raw values for the edit form (keys match the form field ids).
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
        $rows = all("SELECT medicine_name, dosage, frequency, duration, instructions, signature FROM prescription_records WHERE consultation_id = ? ORDER BY prescription_record_id", "i", [$id]);
        $values["prescriptions"] = array_map(fn($row) => ["medicine_name" => $row["medicine_name"], "dosage" => $row["dosage"], "frequency" => $row["frequency"], "duration" => $row["duration"]], $rows);
        $values["instructions"] = $rows[0]["instructions"] ?? null;
        $values["signature"] = $rows[0]["signature"] ?? null;
    } else {
        foreach (EDIT[$type] ?? [] as [$table, $col, $spec]) {
            $values += castEditValues(one("SELECT " . implode(", ", array_keys($spec)) . " FROM $table WHERE $col = ?", "i", [editKey($col, $id)]) ?? [], $spec);
        }
        if ($type === "prenatal") {
            $values["aog"] = isset($values["age_of_gestation_weeks"]) ? ((int) $values["age_of_gestation_weeks"] . " weeks " . (int) ($values["age_of_gestation_days"] ?? 0) . " days") : "";
        }
    }
    if ($type === "family_planning") {
        $item = one(
            "SELECT f.item_name FROM family_planning_dispensing d JOIN family_planning_items f ON f.item_id = d.item_id WHERE d.consultation_id = ?",
            "i",
            [$id],
        );
        $values["item_name"] = $item["item_name"] ?? "";
    }

    return [
        "type" => $type,
        "type_name" => $r["type_name"],
        "status" => $r["status_name"],
        "consultation_date" => day($r["consultation_date"]),
        "values" => $values,
    ];
}

// Updates the consultation date and its type-specific records. Type and status are not changeable.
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
        "family_planning" => "item_name",
        "child_immunization" => "vaccine_id",
    ];

    if (isset($required[$type]) && nStr($c[$required[$type]] ?? null) === null) throw new InvalidArgumentException("Please fill in all required fields.");

    $changes = upd("consultations", ["consultation_date" => "$date 00:00:00"], "consultation_id", $id);

    if ($type === "prescription") {
        $items = $c["prescriptions"] ?? [];
        if (!is_array($items) || !$items) throw new InvalidArgumentException("Add at least one medicine.");
        $instructions = nStr($c["instructions"] ?? null);
        $signature = nStr($c["signature"] ?? null);
        q("DELETE FROM prescription_records WHERE consultation_id = ?", "i", [$id]);
        foreach ($items as $item) {
            $medicine = prescriptionText($item["medicine_name"] ?? null, "Medicine", 150);
            $dosage = prescriptionText($item["dosage"] ?? null, "Dosage");
            $frequency = prescriptionText($item["frequency"] ?? null, "Frequency");
            $duration = prescriptionText($item["duration"] ?? null, "Duration");
            if (!$medicine || !$dosage || !$frequency || !$duration) throw new InvalidArgumentException("Medicine, dosage, frequency, and duration are required for every medicine.");
            ins("prescription_records", ["consultation_id" => $id, "medicine_name" => $medicine, "dosage" => $dosage, "frequency" => $frequency, "duration" => $duration, "instructions" => $instructions, "signature" => $signature]);
        }
        $changes++;
    }

    if ($type === "prenatal") {
        $sex = one("SELECT p.sex FROM patients p JOIN consultations c ON c.patient_id = p.patient_id WHERE c.consultation_id = ?", "i", [$id]);
        if (!$sex || strcasecmp($sex["sex"], "Female") !== 0) throw new InvalidArgumentException("Pre-natal consultations are available for female patients only.");
        $bp = validBloodPressure($c["blood_pressure"] ?? null);
        $gpa = validGpa($c["gpa"] ?? null);
        $philhealth = trim((string) ($c["philhealth_number"] ?? ""));
        if ($philhealth !== "" && !preg_match('/^\d{12}$/', $philhealth)) throw new InvalidArgumentException("PhilHealth number must contain exactly 12 digits.");
        $weight = nFloat($c["weight_kg"] ?? null); $height = nFloat($c["height_cm"] ?? null); $bmi = nFloat($c["bmi"] ?? null); $fundal = nFloat($c["fundal_height_cm"] ?? null); $fhr = nInt($c["fetal_heart_rate"] ?? null);
        if ($weight === null || $weight < 20 || $weight > 300 || $height === null || $height < 50 || $height > 250 || $bmi === null || $bmi < 10 || $bmi > 80 || $fundal === null || $fundal < 1 || $fundal > 60 || $fhr === null || $fhr < 80 || $fhr > 220) throw new InvalidArgumentException("Please enter valid prenatal measurements.");
        [$aogWeeks, $aogDays] = parseAog($c["aog"] ?? null);
        $rid = editKey("prenatal_record_id", $id);
        $changes += upd("prenatal_records", ["husband_name" => nStr($c["husband_name"] ?? null), "philhealth_number" => $philhealth === "" ? null : $philhealth, "lmp" => validDateValue($c["lmp"] ?? null, "LMP"), "edc" => validDateValue($c["edc"] ?? null, "EDC"), "gpa" => $gpa, "tt_status" => nStr($c["tt_status"] ?? null)], "prenatal_record_id", $rid);
        $changes += upd("prenatal_visits", ["blood_pressure" => $bp, "weight_kg" => $weight, "height_cm" => $height, "bmi" => $bmi, "age_of_gestation_weeks" => $aogWeeks, "age_of_gestation_days" => $aogDays, "fundal_height_cm" => $fundal, "fetal_heart_rate" => $fhr, "health_teaching" => nStr($c["health_teaching"] ?? null)], "consultation_id", $id);
    }

    if ($type === "family_planning") {
        $itemName = nStr($c["item_name"] ?? null);
        $item = $itemName
            ? one("SELECT item_id FROM family_planning_items WHERE item_name = ? LIMIT 1", "s", [
                $itemName,
            ])
            : null;
        if (!$item) {
            throw new InvalidArgumentException("Choose a family planning item from the list.");
        }
        $c["item_id"] = (int) $item["item_id"];
        $received = nInt($c["quantity_received"] ?? null);
        $issued = nInt($c["quantity_issued"] ?? null);
        if ($received === null || $issued === null || $received < 0 || $issued < 0 || $received > 100000 || $issued > 100000 || $issued > $received) throw new InvalidArgumentException("Please enter valid family planning quantities.");
        $c["quantity_received"] = $received;
        $c["quantity_issued"] = $issued;
        $c["balance"] = $received - $issued;
    }

    if (!in_array($type, ["prescription", "prenatal"], true)) {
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

/* ---------- router ---------- */

try {
    $action = $_GET["action"] ?? "";

    // GET: read-only actions
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "GET") {
        respond(
            true,
            match ($action) {
                "meta" => meta(),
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

    // POST: write actions (status can no longer be changed after a consultation is saved)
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
            // Only this consultation. The patient and their other consultations are untouched.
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
            // Archiving a patient archives all of their consultations too.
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
