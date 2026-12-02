<?php
// Manage request-api.

require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW", "BARANGAYCAPTAIN"]);
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, max-age=0");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/schema-bootstrap.php";
require_once __DIR__ . "/../components/pagination.php";

$connection = (new Database())->getConnection();
ensureMergedFeatureTables($connection);

function loadPendingRequestPage(mysqli $connection, Pagination $pagination, bool $family): array
{
    $comparison = $family ? "=" : "<>";
    $sql = "SELECT r.request_id, r.request_date, r.status,
                   r.requester_first_name, r.requester_last_name,
                   r.proxy_first_name, r.proxy_last_name,
                   n.nature_name
            FROM document_requests r
            INNER JOIN request_natures n ON n.nature_id = r.nature_id
            WHERE r.status = 'Pending'
              AND n.nature_name $comparison 'Immediate Family'
            ORDER BY r.request_date DESC, r.request_id DESC
            LIMIT ? OFFSET ?";

    $statement = $connection->prepare($sql);
    $limit = $pagination->getLimit();
    $offset = $pagination->getOffset();
    $statement->bind_param("ii", $limit, $offset);
    $statement->execute();
    $result = $statement->get_result();

    $items = [];
    while ($request = $result->fetch_assoc()) {
        $item = [
            "id" => (int) $request["request_id"],
            "requester" => trim(
                $request["requester_first_name"] . " " . $request["requester_last_name"],
            ),
            "date" => date("m-d-Y", strtotime($request["request_date"])),
        ];

        if ($family) {
            $item["proxy"] = trim($request["proxy_first_name"] . " " . $request["proxy_last_name"]);
        }

        $items[] = $item;
    }

    $statement->close();
    return $items;
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $personalPage =
        filter_input(INPUT_GET, "personal_page", FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 1],
        ]) ?:
        1;
    $familyPage =
        filter_input(INPUT_GET, "family_page", FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 1],
        ]) ?:
        1;

    $countResult = $connection->query(
        "SELECT
            COALESCE(SUM(CASE WHEN n.nature_name <> 'Immediate Family' THEN 1 ELSE 0 END), 0) AS personal_total,
            COALESCE(SUM(CASE WHEN n.nature_name = 'Immediate Family' THEN 1 ELSE 0 END), 0) AS family_total
         FROM document_requests r
         INNER JOIN request_natures n ON n.nature_id = r.nature_id
         WHERE r.status = 'Pending'",
    );

    if (!$countResult) {
        http_response_code(500);
        echo json_encode(["error" => "Unable to load request totals."]);
        exit();
    }

    $counts = $countResult->fetch_assoc();
    $personalPagination = new Pagination(
        (int) $counts["personal_total"],
        $personalPage,
        10,
        "personal_page",
    );
    $familyPagination = new Pagination(
        (int) $counts["family_total"],
        $familyPage,
        10,
        "family_page",
    );

    try {
        $personal = loadPendingRequestPage($connection, $personalPagination, false);
        $family = loadPendingRequestPage($connection, $familyPagination, true);
    } catch (Throwable $error) {
        error_log("Request API pagination: " . $error->getMessage());
        http_response_code(500);
        echo json_encode(["error" => "Unable to load requests."]);
        exit();
    }

    echo json_encode([
        "personal" => $personal,
        "family" => $family,
        "personal_pagination" => $personalPagination->toArray(),
        "family_pagination" => $familyPagination->toArray(),
    ]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $requestId = (int) ($_POST["id"] ?? 0);
    $action = $_POST["action"] ?? "";
    $status = $action === "approve" ? "Approved" : ($action === "reject" ? "Declined" : "");

    if (!$requestId || $status === "") {
        http_response_code(400);
        echo json_encode(["error" => "Invalid request action."]);
        exit();
    }

    $processedBy = isset($_SESSION["user_id"]) ? (int) $_SESSION["user_id"] : null;

    if ($processedBy === null) {
        $statement = $connection->prepare(
            "UPDATE document_requests
             SET status = ?, processed_by = NULL, processed_date = NOW()
             WHERE request_id = ? AND status = 'Pending'",
        );
        $statement->bind_param("si", $status, $requestId);
    } else {
        $statement = $connection->prepare(
            "UPDATE document_requests
             SET status = ?, processed_by = ?, processed_date = NOW()
             WHERE request_id = ? AND status = 'Pending'",
        );
        $statement->bind_param("sii", $status, $processedBy, $requestId);
    }

    if (!$statement || !$statement->execute()) {
        http_response_code(500);
        echo json_encode(["error" => "Unable to update request."]);
        exit();
    }

    if ($statement->affected_rows !== 1) {
        http_response_code(404);
        echo json_encode(["error" => "Request was not found or was already processed."]);
        exit();
    }

    echo json_encode(["success" => true, "status" => $status]);
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
