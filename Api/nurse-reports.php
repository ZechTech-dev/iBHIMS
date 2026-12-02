<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE"]);
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../classes/NurseReport.php";

function nurseReportJson(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

$method = $_SERVER["REQUEST_METHOD"];
if (!in_array($method, ["GET", "POST"], true)) {
    header("Allow: GET, POST");
    nurseReportJson(["success" => false, "message" => "Use GET to view reports or POST to export."], 405);
}

try {
    $input = $_GET;
    if ($method === "POST") {
        $input = json_decode(file_get_contents("php://input"), true, 32, JSON_THROW_ON_ERROR);
        if (
            !is_array($input) ||
            !is_string($input["csrf_token"] ?? null) ||
            !isset($_SESSION["report_csrf_token"]) ||
            !hash_equals($_SESSION["report_csrf_token"], $input["csrf_token"])
        ) {
            nurseReportJson(["success" => false, "message" => "Reload the Reports page before exporting."], 403);
        }
    }

    $report = new NurseReport((new Database(true))->getConnection());

    if ($method === "GET" && ($input["action"] ?? "") === "options") {
        nurseReportJson(["success" => true, "options" => $report->options()]);
    }

    if ($method === "POST") {
        if (($input["action"] ?? "") !== "export") {
            throw new InvalidArgumentException("Choose Export Report to create the XLSX file.");
        }

        // The downloadable Nurse report is always the complete monthly masterlist.
        // Purok/category filters are only for the on-screen preview.
        $exportFilters = $report->filters([
            "month" => $input["month"] ?? "",
            "year" => $input["year"] ?? "",
            "purok" => "All puroks",
            "category" => "All categories",
        ]);
        $export = $report->exportXlsx($exportFilters);
        nurseReportJson([
            "success" => true,
            "message" => "Complete monthly Nurse masterlist generated successfully.",
            "export" => $export,
            "filters" => $exportFilters,
        ]);
    }

    $filters = $report->filters($input);
    $result = $report->report($filters);
    nurseReportJson([
        "success" => true,
        "filters" => $filters,
        "records" => $result["records"],
        "summary" => $result["summary"],
    ]);
} catch (JsonException | InvalidArgumentException $error) {
    nurseReportJson([
        "success" => false,
        "message" => $error instanceof JsonException ? "Send valid report settings." : $error->getMessage(),
    ], 400);
} catch (mysqli_sql_exception $error) {
    error_log("Nurse report SQL: " . $error->getMessage());
    nurseReportJson([
        "success" => false,
        "message" => "The Nurse report could not be completed. Check the database connection and report tables.",
    ], 500);
} catch (RuntimeException $error) {
    nurseReportJson(["success" => false, "message" => $error->getMessage()], 503);
} catch (Throwable $error) {
    error_log("Nurse report: " . $error->getMessage());
    nurseReportJson([
        "success" => false,
        "message" => "The Nurse report could not be completed. Please try again.",
    ], 500);
}
