<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "BHW"]);
require_once __DIR__ . "/../config/db.php";

function reportJson(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}
function reportRows(mysqli $db, string $sql, string $types = "", array $values = []): array
{
    $stmt = $db->prepare($sql);
    if ($types !== "") {
        $stmt->bind_param($types, ...$values);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}
function serviceRows(
    mysqli $db,
    string $fields,
    string $joins,
    string $date,
    string $start,
    string $end,
    string $purok,
): array {
    $name =
        "CONCAT_WS(' ', NULLIF(TRIM(p.first_name), ''), NULLIF(TRIM(p.middle_name), ''), NULLIF(TRIM(p.last_name), ''))";
    $sql = "SELECT $name AS client_name, p.patient_id, p.sex, p.birth_date, $date AS service_date, $fields $joins LEFT JOIN puroks pk ON pk.purok_id = p.purok_id WHERE p.is_archived = 0 AND c.is_archived = 0 AND $date >= ? AND $date < ?";
    $values = [$start, $end];
    $types = "ss";
    if ($purok !== "All puroks") {
        $sql .= " AND pk.purok_name = ?";
        $types .= "s";
        $values[] = $purok;
    }
    return reportRows($db, $sql . " ORDER BY $date, client_name, record_id", $types, $values);
}
function recipients(array $rows, callable $matches): int
{
    $ids = [];
    foreach ($rows as $row) {
        if ($matches($row)) {
            $ids[$row["patient_id"]] = true;
        }
    }
    return count($ids);
}
function inMonths(array $row, int $min, int $max): bool
{
    return $row["age_months"] !== null &&
        (float) $row["age_months"] >= $min &&
        (float) $row["age_months"] < $max + 1;
}
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    reportJson(["success" => false, "message" => "GET is required."], 405);
}
$group = $_GET["group"] ?? "BHW";
$month = $_GET["month"] ?? "";
$purok = $_GET["purok"] ?? "All puroks";
if (!is_string($group) || $group !== "BHW") {
    reportJson(["success" => false, "message" => "Choose the BHW report group."], 400);
}
if (
    !is_string($month) ||
    !preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/', $month) ||
    !is_string($purok)
) {
    reportJson(["success" => false, "message" => "Choose a valid reporting month and purok."], 400);
}
try {
    $db = (new Database(true))->getConnection();
    if (
        $purok !== "All puroks" &&
        !reportRows($db, "SELECT purok_id FROM puroks WHERE purok_name = ?", "s", [$purok])
    ) {
        reportJson(["success" => false, "message" => "Choose a valid purok."], 400);
    }
    $startDate = new DateTimeImmutable($month . "-01");
    $start = $startDate->format("Y-m-d");
    $end = $startDate->modify("+1 month")->format("Y-m-d");
    $consultationJoin =
        " JOIN consultations c ON c.consultation_id = %s JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id AND ct.type_name = %s JOIN patients p ON p.patient_id = c.patient_id";
    $childJoin =
        "FROM immunization_visits iv" .
        sprintf($consultationJoin, "iv.consultation_id", "'Child Immunization'");
    $child = serviceRows(
        $db,
        "iv.immunization_visit_id AS record_id, iv.height_cm, iv.weight_kg, COALESCE(iv.age_in_months, CASE WHEN p.birth_date <= DATE(c.consultation_date) THEN TIMESTAMPDIFF(MONTH,p.birth_date,c.consultation_date) END) AS age_months, COALESCE(iv.advised,'') AS remarks",
        $childJoin,
        "DATE(c.consultation_date)",
        $start,
        $end,
        $purok,
    );
    $maternal = serviceRows(
        $db,
        "pv.prenatal_visit_id AS record_id, pv.blood_pressure, pv.bmi, pv.height_cm, pv.weight_kg, COALESCE(pv.health_teaching,'') AS remarks",
        "FROM prenatal_visits pv JOIN prenatal_records pr ON pr.prenatal_record_id = pv.prenatal_record_id" .
            sprintf($consultationJoin, "pv.consultation_id", "'Pre-Natal Check-up'") .
            " AND p.patient_id = pr.patient_id",
        "pv.visit_date",
        $start,
        $end,
        $purok,
    );
    // Only explicit service advice columns qualify; generic consultation notes and signatures are never remarks.
    $columns = array_column(
        reportRows($db, "SHOW COLUMNS FROM family_planning_dispensing"),
        "Field",
    );
    $adviceColumn = null;
    foreach (["advice", "health_teaching", "remarks"] as $column) {
        if (in_array($column, $columns, true)) {
            $adviceColumn = $column;
            break;
        }
    }
    $advice = $adviceColumn ? "COALESCE(d.`$adviceColumn`,'')" : "''";
    $family = serviceRows(
        $db,
        "d.dispensing_id AS record_id, CASE LOWER(TRIM(f.item_name)) WHEN 'condoms' THEN 'Condom' WHEN 'condom' THEN 'Condom' WHEN 'implant' THEN 'Implant' WHEN 'injectable contraceptive' THEN 'Injectable Contraceptive' WHEN 'iud' THEN 'IUD' WHEN 'oral contraceptive pills' THEN 'Oral Contraceptive Pills' ELSE '' END AS method_used, $advice AS remarks, COALESCE(d.signature,'') AS client_signature, CASE WHEN p.birth_date <= d.dispensing_date THEN TIMESTAMPDIFF(YEAR,p.birth_date,d.dispensing_date) END AS age_years",
        "FROM family_planning_dispensing d JOIN family_planning_items f ON f.item_id = d.item_id" .
            sprintf($consultationJoin, "d.consultation_id", "'Family Planning'") .
            " AND p.patient_id = d.patient_id",
        "d.dispensing_date",
        $start,
        $end,
        $purok,
    );
    $immunization = serviceRows(
        $db,
        "i.immunization_id AS record_id, v.vaccine_name, i.dose_number, COALESCE(iv.advised,'') AS remarks, CASE WHEN p.birth_date <= i.administered_date THEN TIMESTAMPDIFF(MONTH,p.birth_date,i.administered_date) WHEN DATE(c.consultation_date) = i.administered_date THEN iv.age_in_months END AS age_months",
        "FROM immunizations i JOIN vaccines v ON v.vaccine_id = i.vaccine_id JOIN immunization_visits iv ON iv.immunization_visit_id = i.immunization_visit_id" .
            sprintf($consultationJoin, "iv.consultation_id", "'Child Immunization'"),
        "i.administered_date",
        $start,
        $end,
        $purok,
    );
    $row = static fn($indicator, $target, $count, $source = "recorded") => [
        "indicator" => $indicator,
        "target" => $target,
        "accomplishment" => $count,
        "source" => $source,
    ];
    $vaccineCount = static function (
        array $names,
        int $min,
        int $max,
        bool $birth = false,
        bool $penta = false,
    ) use ($immunization): int {
        return recipients(
            $immunization,
            static fn($r) => inMonths($r, $min, $max) &&
                in_array(strtolower(trim($r["vaccine_name"])), $names, true) &&
                (!$birth ||
                    ($r["birth_date"] !== null && $r["birth_date"] === $r["service_date"])) &&
                (!$penta || in_array((int) $r["dose_number"], [1, 2, 3], true)),
        );
    };
    $bcg = $vaccineCount(["bcg"], 0, 11, true);
    $summary = [
        [
            "title" => "1. OPT",
            "rows" => [
                $row(
                    "OPT",
                    "0–23 months",
                    recipients(
                        $child,
                        fn($r) => inMonths($r, 0, 23) && $r["height_cm"] > 0 && $r["weight_kg"] > 0,
                    ),
                ),
                $row(
                    "OPT",
                    "24–59 months",
                    recipients(
                        $child,
                        fn($r) => inMonths($r, 24, 59) &&
                            $r["height_cm"] > 0 &&
                            $r["weight_kg"] > 0,
                    ),
                ),
                $row("Vitamin A Supplementation", "1 year old and above", null, "unavailable"),
                $row("Deworming", "1 year old and above", null, "unavailable"),
            ],
        ],
        [
            "title" => "2. IMMUNIZATION",
            "rows" => [
                $row(
                    "Immunization",
                    "0–11 months",
                    recipients($immunization, fn($r) => inMonths($r, 0, 11)),
                ),
                $row("BCG at Birth", "0–11 months", $bcg),
                $row("BCG at Birth", "0–11 months", $bcg),
                $row(
                    "Hepa at Birth",
                    "0–11 months",
                    $vaccineCount(["hepatitis b", "hepa b", "hepa at birth"], 0, 11, true),
                ),
                $row(
                    "Penta 1, 2, 3 (5 in 1 vaccine)",
                    "0–11 months",
                    $vaccineCount(["pentavalent", "penta"], 0, 11, false, true),
                ),
                $row("OPV / IPV", "0–11 months", $vaccineCount(["opv", "ipv"], 0, 11)),
                $row("Measles", "0–11 months", $vaccineCount(["measles"], 0, 11)),
                $row("MMR", "12–59 months", $vaccineCount(["mmr"], 12, 59)),
            ],
        ],
        [
            "title" => "3. NON-COMMUNICABLE DISEASES",
            "rows" => [
                $row("No. of Risk Assessment", "20–59 years old", null, "unavailable"),
                $row("No. of Risk Assessment", "60 years old and above", null, "unavailable"),
                $row("No. of VIA Referral/Done", "0–65 years old female", null, "unavailable"),
            ],
        ],
        [
            "title" => "4. FAMILY PLANNING",
            "rows" => [
                $row(
                    "Family Planning",
                    "Women 10 to 49 years old",
                    recipients(
                        $family,
                        fn($r) => strtolower($r["sex"]) === "female" &&
                            $r["age_years"] !== null &&
                            $r["age_years"] >= 10 &&
                            $r["age_years"] <= 49 &&
                            $r["method_used"] !== "",
                    ),
                ),
            ],
        ],
        [
            "title" => "5. MATERNAL HEALTH CARE",
            "rows" => [
                $row(
                    "Maternal Health Care",
                    "AP/PP",
                    recipients($maternal, fn($r) => true),
                    "prenatal_only",
                ),
            ],
        ],
        [
            "title" => "6. TB PROGRAM",
            "rows" => [
                $row("No. of Patients referred for XRAY", "—", null, "unavailable"),
                $row("No. of Patient referred for Xpert/sputum", "—", null, "unavailable"),
            ],
        ],
    ];
    $pressure = array_values(
        array_filter(
            $maternal,
            static fn($visit) => trim((string) ($visit["blood_pressure"] ?? "")) !== "",
        ),
    );
    reportJson([
        "success" => true,
        "filters" => ["group" => "BHW", "month" => $month, "purok" => $purok],
        "summary" => $summary,
        "sections" => [
            "immunization" => $immunization,
            "pressure" => $pressure,
            "family" => $family,
            "maternal" => $maternal,
            "child" => $child,
        ],
        "family_advice_available" => $adviceColumn !== null,
        "record_count" => count($immunization) + count($family) + count($maternal) + count($child),
    ]);
} catch (Throwable $error) {
    error_log("Reports API: " . $error->getMessage());
    reportJson(
        [
            "success" => false,
            "message" =>
                "The report could not be loaded. Please check the database connection and try again.",
        ],
        500,
    );
}
