<?php
// Manage inventory-information.

include '../config/db.php';

$db = new Database();

$connection = $db->getConnection();

class Medical_Information
{

    private $connection;

    // Construct
    public function __construct($connection)
    {
        $this->connection = $connection;
    }

// Get expiring medicine
public function getExpiringMedicine()
{
    $query = "SELECT 
                medicine_name,
                expiration_date,
                DATEDIFF(expiration_date, CURDATE()) AS days_left
            FROM medicines
            WHERE expiration_date >= CURDATE()
            AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            ORDER BY expiration_date ASC
            LIMIT 3";

    $stmt = $this->connection->prepare($query);

    if (!$stmt) {
        die("SQL Error in getExpiringMedicine(): " . $this->connection->error);
    }

    $stmt->execute();

    return $stmt->get_result();
}

    // Get statistics
    public function getStatistics()
    {
        $query = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'In Stock' THEN 1 ELSE 0 END) AS in_stock,
                    SUM(CASE WHEN status = 'Low Stock' THEN 1 ELSE 0 END) AS low_stock,
                    SUM(CASE WHEN status = 'Out of Stock' THEN 1 ELSE 0 END) AS out_of_stock,
                    SUM(CASE WHEN status = 'Expired' THEN 1 ELSE 0 END) AS expired
                FROM medicines";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        return $stmt->get_result();

    }

    // Get all medicine
    public function getAllMedicine($limit, $offset, $category_id = '', $search = '')
{
    $query = "SELECT
                m.medicine_name,
                c.category_name AS category,
                m.status,
                m.stock_units,
                m.expiration_date
            FROM medicines m
            INNER JOIN medicine_categories c
                ON m.category_id = c.category_id
            WHERE 1=1";

    if ($category_id != '') {
        $query .= " AND m.category_id = ?";
    }

    if ($search != '') {
        $query .= " AND m.medicine_name LIKE ?";
    }

    $query .= " ORDER BY m.medicine_name
              LIMIT ? OFFSET ?";

    $stmt = $this->connection->prepare($query);

    if (!$stmt) {
        die("SQL Error in getAllMedicine(): " . $this->connection->error);
    }

    if ($category_id != '' && $search != '') {

        $search_value = "%" . $search . "%";

        $stmt->bind_param(
            "isii",
            $category_id,
            $search_value,
            $limit,
            $offset
        );

    } elseif ($category_id != '') {

        $stmt->bind_param(
            "iii",
            $category_id,
            $limit,
            $offset
        );

    } elseif ($search != '') {

        $search_value = "%" . $search . "%";

        $stmt->bind_param(
            "sii",
            $search_value,
            $limit,
            $offset
        );

    } else {

        $stmt->bind_param(
            "ii",
            $limit,
            $offset
        );
    }

    $stmt->execute();

    return $stmt->get_result();
}

    // Total  medicines
    public function Total_Medicines()
    {
        $query = "SELECT COUNT(*) AS total_medicines FROM medicines";

        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        $data_row = $result->fetch_assoc();
        return $data_row['total_medicines'];

    }

    // Total  stock
    public function Total_Stock()
    {

        $query = "SELECT SUM(stock_units) AS total_stock FROM medicines";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        $data_row = $result->fetch_assoc();
        return $data_row["total_stock"];
    }

    // Low  stock
    public function Low_Stock()
    {

        $query = "SELECT COUNT(*) AS low_stock FROM medicines where status = 'Low Stock'";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        $data_row = $result->fetch_assoc();
        return $data_row['low_stock'];
    }

    // Expired
    public function Expired()
    {

        $updatesql = "UPDATE medicines
                    SET status = 'Expired'
                    WHERE expiration_date < CURDATE()
                    AND status != 'Expired'";

        $updatestmt = $this->connection->prepare($updatesql);
        $updatestmt->execute();

        $query = "SELECT COUNT(*) AS expiring FROM medicines
        WHERE
        status = 'Expired'";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        $data_row = $result->fetch_assoc();
        return $data_row['expiring'];
    }

    // Recent counts
    public function Recent_Counts()
    {

        $query = "SELECT count_date, counted_by, status, notes FROM stock_counts";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        return $stmt->get_result();

    }

}

$category_id = $_GET['category'] ?? '';

$medical_information = new Medical_Information($connection);

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 10;
$set = ($page - 1) * $limit;

$result = $medical_information->getAllMedicine($limit, $set, $category_id);

$total_sql = "SELECT COUNT(*) AS total FROM medicines";
$total_result = $connection->query($total_sql);
$total_row = $total_result->fetch_assoc();
$total_medicine = $total_row['total'];

$page_limit = ceil($total_medicine / $limit);
?>
