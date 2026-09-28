<?php
// Load inventory records and totals.
require_once __DIR__ . "/../process/access-control.php";
requireApiRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<?php

include '../config/db.php';
require_once __DIR__ . '/../components/pagination.php';

header('Content-Type: application/json');

$db = new Database();
$connection = $db->getConnection();

$requested_page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

$category = $_GET['category'] ?? '';

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

// Expired medicines

$update_expired_sql = "
    UPDATE medicines
    SET status = 'Expired'
    WHERE expiration_date < CURDATE()
    AND status NOT IN ('Expired', 'Inactive')
";

$connection->query($update_expired_sql);

// Inventory stats

$sql_total_medicines = "
    SELECT COUNT(*) AS total
    FROM medicines
    WHERE status != 'Inactive'
";

$result_total_medicines =
    $connection->query($sql_total_medicines);

if (!$result_total_medicines) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to get total medicines: ' .
            $connection->error
    ]);

    exit;
}

$total_medicines =
    (int) $result_total_medicines
        ->fetch_assoc()['total'];


$sql_total_stock = "
    SELECT COALESCE(SUM(stock_units), 0) AS total_stock
    FROM medicines
    WHERE status != 'Inactive'
";

$result_total_stock =
    $connection->query($sql_total_stock);

if (!$result_total_stock) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to get total stock: ' .
            $connection->error
    ]);

    exit;
}

$total_stock =
    (int) $result_total_stock
        ->fetch_assoc()['total_stock'];


$sql_low_stock = "
    SELECT COUNT(*) AS total
    FROM medicines
    WHERE status = 'Low Stock'
    AND status != 'Inactive'
";

$result_low_stock =
    $connection->query($sql_low_stock);

if (!$result_low_stock) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to get low stock count: ' .
            $connection->error
    ]);

    exit;
}

$low_stock =
    (int) $result_low_stock
        ->fetch_assoc()['total'];


$sql_expired = "
    SELECT COUNT(*) AS total
    FROM medicines
    WHERE status = 'Expired'
    AND status != 'Inactive'
";

$result_expired =
    $connection->query($sql_expired);

if (!$result_expired) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to get expired count: ' .
            $connection->error
    ]);

    exit;
}

$expired =
    (int) $result_expired
        ->fetch_assoc()['total'];


$sql_statistics = "
    SELECT

        COUNT(*) AS total,

        SUM(
            CASE
                WHEN status = 'In Stock'
                THEN 1
                ELSE 0
            END
        ) AS in_stock,

        SUM(
            CASE
                WHEN status = 'Low Stock'
                THEN 1
                ELSE 0
            END
        ) AS low_stock,

        SUM(
            CASE
                WHEN status = 'Out of Stock'
                THEN 1
                ELSE 0
            END
        ) AS out_of_stock,

        SUM(
            CASE
                WHEN status = 'Expired'
                THEN 1
                ELSE 0
            END
        ) AS expired

    FROM medicines
    WHERE status != 'Inactive'
";

$result_statistics =
    $connection->query($sql_statistics);

if (!$result_statistics) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to get stock statistics: ' .
            $connection->error
    ]);

    exit;
}

$statistics =
    $result_statistics->fetch_assoc();

// Expiring medicines

$sql_expiring = "
    SELECT

        medicine_name,

        expiration_date,

        DATEDIFF(
            expiration_date,
            CURDATE()
        ) AS days_left

    FROM medicines

    WHERE status != 'Inactive'
    AND expiration_date
    BETWEEN CURDATE()
    AND DATE_ADD(
        CURDATE(),
        INTERVAL 30 DAY
    )

    ORDER BY expiration_date ASC
";

$result_expiring =
    $connection->query($sql_expiring);

if (!$result_expiring) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to get expiring medicines: ' .
            $connection->error
    ]);

    exit;
}

$expiring_medicines = [];

while (
    $data_row = $result_expiring->fetch_assoc()
) {

    $expiring_medicines[] = $data_row;
}

// Delete linked items first so expired stock counts can be removed safely
try {
    $connection->begin_transaction();
    if (!$connection->query("DELETE items FROM stock_count_items items
        INNER JOIN stock_counts counts ON counts.stock_count_id = items.stock_count_id
        WHERE counts.count_date < DATE_SUB(CURDATE(), INTERVAL 6 MONTH)")) {
        throw new RuntimeException('Unable to remove old stock-count items.');
    }
    if (!$connection->query("DELETE FROM stock_counts
        WHERE count_date < DATE_SUB(CURDATE(), INTERVAL 6 MONTH)")) {
        throw new RuntimeException('Unable to remove old stock counts.');
    }
    $connection->commit();
} catch (Throwable $error) {
    $connection->rollback();
    error_log('Stock count cleanup: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to clean up old stock counts. Please retry.']);
    exit;
}

$sql_recent_stock = "
    SELECT 
        count_date,
        counted_by,
        status,
        notes
    FROM stock_counts
    ORDER BY count_date DESC
";

$result_recent_stock = $connection->query($sql_recent_stock);

if (!$result_recent_stock) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to get recent stock counts: ' .
            $connection->error
    ]);

    exit;
}

$recent_stock = [];

while ($data_row = $result_recent_stock->fetch_assoc()) {

    $recent_stock[] = $data_row;
}

// Medicine list

$where = [];

$params = [];

$types = '';

if ($category !== '') {

    $where[] = "
        m.category_id = ?
    ";

    $params[] = (int) $category;

    $types .= 'i';
}

if ($search !== '') {

    $where[] = "
        m.medicine_name LIKE ?
    ";

    $params[] =
        '%' . $search . '%';

    $types .= 's';
}

if ($status !== '') {

    $where[] = "
        m.status = ?
    ";

    $params[] = $status;

    $types .= 's';
}

if ($status !== 'Inactive') {

    $where[] = "m.status != 'Inactive'";

}

$where_sql = '';

if (count($where) > 0) {

    $where_sql =
        'WHERE ' .
        implode(' AND ', $where);

}

$count_sql = "
    SELECT COUNT(*) AS total

    FROM medicines m

    INNER JOIN medicine_categories c
        ON m.category_id = c.category_id

    $where_sql
";

$count_stmt =
    $connection->prepare($count_sql);

if (!$count_stmt) {

    echo json_encode([
        'success' => false,
        'message' =>
            'SQL Error in count query: ' .
            $connection->error
    ]);

    exit;
}

if (count($params) > 0) {

    $count_stmt->bind_param(
        $types,
        ...$params
    );

}

$count_stmt->execute();

$count_result =
    $count_stmt->get_result();

$filtered_total =
    (int) $count_result
        ->fetch_assoc()['total'];

$pagination = new Pagination($filtered_total, $requested_page, 10);
$page = $pagination->getCurrentPage();
$limit = $pagination->getLimit();
$offset = $pagination->getOffset();

$medicine_sql = "
    SELECT

        m.medicine_id,

        m.medicine_name,

        c.category_name AS category,

        m.status,

        m.stock_units,

        m.expiration_date

    FROM medicines m

    INNER JOIN medicine_categories c
        ON m.category_id = c.category_id

    $where_sql

    ORDER BY m.medicine_name ASC

    LIMIT ? OFFSET ?
";

$medicine_stmt =
    $connection->prepare($medicine_sql);

if (!$medicine_stmt) {

    echo json_encode([
        'success' => false,
        'message' =>
            'SQL Error in medicine query: ' .
            $connection->error
    ]);

    exit;
}

$medicine_params = $params;

$medicine_types = $types . 'ii';

$medicine_params[] = $limit;

$medicine_params[] = $offset;

$medicine_stmt->bind_param(
    $medicine_types,
    ...$medicine_params
);

if (!$medicine_stmt->execute()) {

    echo json_encode([
        'success' => false,
        'message' =>
            'Failed to load medicines: ' .
            $medicine_stmt->error
    ]);

    exit;
}

$medicine_result =
    $medicine_stmt->get_result();

$medicines = [];

while (
    $data_row = $medicine_result->fetch_assoc()
) {

    $medicines[] = $data_row;

}

if (isset($_GET['medicine_id'])) {

    $medicine_id = (int)$_GET['medicine_id'];

    if ($medicine_id <= 0) {

        echo json_encode([
            'success' => false,
            'message' => 'Invalid medicine ID.'
        ]);

        exit;
    }

    $query = "
        SELECT
            m.medicine_id,
            m.medicine_name,
            m.generic_name,
            m.category_id,
            mc.category_name AS category,
            m.status,
            m.dosage,
            m.unit,
            m.stock_units,
            m.reorder_level,
            m.expiration_date
        FROM medicines m
        LEFT JOIN medicine_categories mc
            ON mc.category_id = m.category_id
        WHERE m.medicine_id = ?
        LIMIT 1
    ";

    $stmt = $connection->prepare($query);

    if (!$stmt) {

        echo json_encode([
            'success' => false,
            'message' => 'Unable to prepare medicine query.'
        ]);

        exit;
    }

    $stmt->bind_param(
        'i',
        $medicine_id
    );

    if (!$stmt->execute()) {

        echo json_encode([
            'success' => false,
            'message' => 'Unable to retrieve medicine.'
        ]);

        exit;
    }

    $result = $stmt->get_result();

    $medicine = $result->fetch_assoc();

    if (!$medicine) {

        echo json_encode([
            'success' => false,
            'message' => 'Medicine not found.'
        ]);

        exit;
    }

    echo json_encode([
        'success' => true,
        'medicine' => $medicine
    ]);

    $stmt->close();

    exit;
}

// Pagination metadata comes from the shared Pagination class.
$total_pages = $pagination->getTotalPages();

echo json_encode([

    'success' => true,

    'statistics' => [

        'total_medicines' =>
            $total_medicines,

        'total_stock' =>
            $total_stock,

        'low_stock' =>
            $low_stock,

        'expired' =>
            $expired

    ],

    'stock_overview' => [

        'total' =>
            (int) $statistics['total'],

        'in_stock' =>
            (int) $statistics['in_stock'],

        'low_stock' =>
            (int) $statistics['low_stock'],

        'out_of_stock' =>
            (int) $statistics['out_of_stock'],

        'expired' =>
            (int) $statistics['expired']

    ],

    'recent_stock' =>
        $recent_stock,

    'expiring_medicines' =>
        $expiring_medicines,

    'medicines' =>
        $medicines,

    'pagination' => [

        'page' =>
            $page,

        'limit' =>
            $limit,

        'total_items' =>
            $filtered_total,

        'total_pages' =>
            $total_pages

    ]

]);

?>
