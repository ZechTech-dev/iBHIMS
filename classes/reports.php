<?php
// Manage reports.

include '../config/db.php';

$db = new Database();

$connection = $db->getConnection();

class Reports
{
    private $connection;

    // Construct.
    public function __construct($connection)
    {
        $this->connection = $connection;
    }

    // Reports

    // total consultations
    public function TotalConsultations($where, $start_date, $end_date)
    {
        $query = "SELECT COUNT(*) AS total_consultations
                FROM consultations
                $where";

        $stmt = $this->connection->prepare($query);

        if (!$stmt) {

            die("SQL Error: " . $this->connection->error);
        }

        if (!empty($start_date) && !empty($end_date)) {

            $stmt->bind_param(
                "ss",
                $start_date,
                $end_date
            );
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $data_row = $result->fetch_assoc();
        return $data_row['total_consultations'];
    }


    // total patients
    public function TotalPatients($where, $start_date, $end_date)
    {
        

        if (empty($start_date) && empty($end_date)) {

            $query = "SELECT COUNT(*) AS total_patients
                    FROM patients";

        } else {

            $query = "SELECT COUNT(DISTINCT patient_id) AS total_patients
                    FROM consultations
                    $where";
        }

        $stmt = $this->connection->prepare($query);

        if (!$stmt) {

            die("SQL Error: " . $this->connection->error);
        }

        if (!empty($start_date) && !empty($end_date)) {

            $stmt->bind_param(
                "ss",
                $start_date,
                $end_date
            );
        }

        $stmt->execute();

        $result = $stmt->get_result();

        $data_row = $result->fetch_assoc();

        return $data_row['total_patients'];
    }


    // low  stock
    public function Low_Stock()
    {
        $query = "SELECT COUNT(*) AS low_stock
                FROM medicines
                WHERE status = 'Low Stock'";

        $stmt = $this->connection->prepare($query);

        $stmt->execute();

        $result = $stmt->get_result();

        $data_row = $result->fetch_assoc();

        return $data_row['low_stock'];
    }


    // pending
    public function Pending()
    {
        $query = "SELECT COUNT(*) AS pending
                FROM document_requests
                WHERE status = 'Pending'";

        $stmt = $this->connection->prepare($query);

        $stmt->execute();

        $result = $stmt->get_result();

        $data_row = $result->fetch_assoc();

        return $data_row['pending'];
    }

    // Get consultations

    // retrieve consultations
    public function RetrieveConsultations($start_date, $end_date)
    {
        if (empty($start_date) || empty($end_date)) {
            $query = "SELECT
                        DATE(consultation_date) AS consultation_period,
                        COUNT(*) AS total
                      FROM consultations
                      GROUP BY DATE(consultation_date)
                      ORDER BY DATE(consultation_date) ASC";

            $stmt = $this->connection->prepare($query);
        } else {
            $query = "SELECT
                        DATE(consultation_date) AS consultation_period,
                        COUNT(*) AS total
                      FROM consultations
                      WHERE consultation_date >= ?
                      AND consultation_date < ?
                      GROUP BY DATE(consultation_date)
                      ORDER BY DATE(consultation_date) ASC";

            $stmt = $this->connection->prepare($query);

            if ($stmt) {
                $stmt->bind_param("ss", $start_date, $end_date);
            }
        }

        if (!$stmt) {
            return [];
        }

        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();
        $records = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $records;
    }
}

// Report filter

$where = "";

$start_date = "";

$end_date = "";

$filter = $_GET['filter'] ?? 'Week';

if ($filter == 'Week') {

    $start_date = date(
        "Y-m-d",
        strtotime("monday this week")
    );

    $end_date = date(
        "Y-m-d",
        strtotime("monday next week")
    );
}

if ($filter == 'Month') {

    $start_date = date("Y-m-01");

    $end_date = date(
        "Y-m-01",
        strtotime("first day of next month")
    );
}

if ($filter == 'Year') {

    $start_date = date("Y-01-01");

    $end_date = date(
        "Y-01-01",
        strtotime("first day of next year")
    );
}

if ($filter == 'All Time') {

    $start_date = '';
    $end_date = '';
}

if ($filter == 'Custom') {

    $start_date = $_GET['start_date'] ?? '';

    $end_date = $_GET['end_date'] ?? '';

    if (!empty($start_date) && !empty($end_date)) {

        $end_date = date(
            "Y-m-d",
            strtotime($end_date . " +1 day")
        );
    }
}

if (!empty($start_date) && !empty($end_date)) {

    $where = "WHERE consultation_date >= ?
              AND consultation_date < ?";
}

?>
