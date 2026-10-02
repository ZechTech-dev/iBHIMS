<?php
// Expiration date debugged
// A month-year expiration remains valid through the last day of that month.
function medicineExpirationDate($value)
{
    $value = trim((string)$value);
    $format = preg_match('/^\d{4}-\d{2}$/', $value) ? 'Y-m' : 'Y-m-d';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    if (!$date || $date->format($format) !== $value) {
        return null;
    }
    return $date->format('Y-m-t');
}

function medicineToday()
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
}

function medicineStatus($expiration, $stock, $reorder, $status, $today = null)
{
    // Inactive is a manual archive state, including removed expired records.
    if ($status === 'Inactive') return 'Inactive';
    $expiration = medicineExpirationDate($expiration);
    if ($expiration !== null && $expiration < ($today ?? medicineToday())) return 'Expired';
    if ((int)$stock <= 0) return 'Out of Stock';
    return (int)$stock <= (int)$reorder ? 'Low Stock' : 'In Stock';
}

function medicineExpiredSql()
{
    $today = medicineToday();
    return "LAST_DAY(expiration_date) < '$today' AND status <> 'Inactive'";
}

function medicineExpiringSql()
{
    $today = medicineToday();
    return "SELECT medicine_id, medicine_name, LAST_DAY(expiration_date) AS expiration_date,
        DATEDIFF(LAST_DAY(expiration_date), '$today') AS days_left FROM medicines
        WHERE status <> 'Inactive' AND LAST_DAY(expiration_date)
        BETWEEN '$today' AND DATE_ADD('$today', INTERVAL 30 DAY)
        ORDER BY LAST_DAY(expiration_date), medicine_name, medicine_id";
}

function syncMedicineStatuses($connection)
{
    $expired = medicineExpiredSql();
    $status = "CASE WHEN status = 'Inactive' THEN 'Inactive'
        WHEN $expired THEN 'Expired'
        WHEN stock_units <= 0 THEN 'Out of Stock'
        WHEN stock_units <= reorder_level THEN 'Low Stock' ELSE 'In Stock' END";
    if (!$connection->query("UPDATE medicines SET status = $status WHERE status <> ($status)")) {
        throw new RuntimeException('Unable to synchronize medicine status.');
    }
}
