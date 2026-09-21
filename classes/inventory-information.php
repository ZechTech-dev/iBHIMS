<?php

include '../config/db.php';

$db = new Database();

$connection = $db->getConnection();

class Medical_Information
{

    private $connection;

    public function __construct($connection)
    {
        $this->connection = $connection;
    }

    //Expiring medicines
    public function getExpiringMedicine()
    {

        $sql = "SELECT medicine_name, expiration_date,
            DATEDIFF(expiration_date, CURDATE()) AS days_left
                FROM medicines
                WHERE expiration_date BETWEEN CURDATE()
                AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        return $stmt->get_result();
    }

    //Donut graph
    public function getStatistics()
    {
        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'In Stock' THEN 1 ELSE 0 END) AS in_stock,
                    SUM(CASE WHEN status = 'Low Stock' THEN 1 ELSE 0 END) AS low_stock,
                    SUM(CASE WHEN status = 'Out of Stock' THEN 1 ELSE 0 END) AS out_of_stock,
                    SUM(CASE WHEN status = 'Expired' THEN 1 ELSE 0 END) AS expired
                FROM medicines";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        return $stmt->get_result();

    }

    
    // TABLE
    public function getAllMedicine($limit, $offset, $categoryId = '', $search = '')
    {
        $sql = "SELECT
                m.medicine_name,
                c.category_name AS category,
                m.status,
                m.stock_units,
                m.expiration_date
            FROM medicines m
            INNER JOIN medicine_categories c
                ON m.category_id = c.category_id
            WHERE 1=1";

        if ($categoryId != '') {
            $sql .= " AND m.category_id = ?";
        }

        if ($search != '') {
            $sql .= " AND m.medicine_name LIKE ?";
        }

        $sql .= " ORDER BY m.medicine_name
              LIMIT ? OFFSET ?";

        $stmt = $this->connection->prepare($sql);

        if ($categoryId != '' && $search != '') {

            $searchValue = "%" . $search . "%";

            $stmt->bind_param(
                "isii",
                $categoryId,
                $searchValue,
                $limit,
                $offset
            );

        } elseif ($categoryId != '') {

            $stmt->bind_param(
                "iii",
                $categoryId,
                $limit,
                $offset
            );

        } elseif ($search != '') {

            $searchValue = "%" . $search . "%";

            $stmt->bind_param(
                "sii",
                $searchValue,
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

    //COUNTS

    public function Total_Medicines()
    {
        $sql = "SELECT COUNT(*) AS total_medicines FROM medicines";

        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['total_medicines'];


    }

    public function Total_Stock()
    {

        $sql = "SELECT SUM(stock_units) AS total_stock FROM medicines";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row["total_stock"];
    }

    public function Low_Stock()
    {

        $sql = "SELECT COUNT(*) AS low_stock FROM medicines where status = 'Low Stock'";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['low_stock'];
    }

    public function Expired()
    {
        $sql = "SELECT COUNT(*) AS expiring FROM medicines where status = 'Expired'";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['expiring'];
    }

    // recent stock counts

    public function Recent_Counts()
    {

        $sql = "SELECT count_date, counted_by, status, notes FROM stock_counts";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        return $stmt->get_result();

    }


}

// category filter
$categoryId = $_GET['category'] ?? '';

$medicalInformation = new Medical_Information($connection);

// page setup
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 10;
$set = ($page - 1) * $limit;

// get medicines
$result = $medicalInformation->getAllMedicine($limit, $set, $categoryId);

// total medicines
$total_sql = "SELECT COUNT(*) AS total FROM medicines";
$total_result = $connection->query($total_sql);
$total_row = $total_result->fetch_assoc();
$total_medicine = $total_row['total'];

$page_limit = ceil($total_medicine / $limit);
?>