<?php

// Expiration date debugged
// Read the selected month from either YYYY-MM or a legacy YYYY-MM-DD value.
function medicineExpirationMonth(?string $expiration): ?string
{
    if (!$expiration || !preg_match('/^([1-9][0-9]{3}-(0[1-9]|1[0-2]))(?:-[0-9]{2})?$/', $expiration, $match)) {
        return null;
    }
    return $match[1];
}

function medicineCurrentMonth(): string
{
    return (new DateTimeImmutable("now", new DateTimeZone("Asia/Manila")))->format("Y-m");
}

// The current expiration month remains valid until the next month starts.
function medicineIsExpired(?string $expiration): bool
{
    $month = medicineExpirationMonth($expiration);
    return $month !== null && $month < medicineCurrentMonth();
}

// Inventory, notifications, and the older inventory class use the same month window.
function medicineExpiringSoonSql(?string $currentMonth = null): string
{
    $currentMonth = $currentMonth ?? medicineCurrentMonth();
    if (medicineExpirationMonth($currentMonth) !== $currentMonth) {
        throw new InvalidArgumentException("Invalid current month.");
    }
    $nextMonth = (new DateTimeImmutable($currentMonth . "-01"))->modify("+1 month")->format("Y-m");
    $month = "LEFT(CAST(expiration_date AS CHAR), 7)";
    return "SELECT medicine_id, medicine_name, {$month} AS expiration_date,
        CASE WHEN {$month} = '{$currentMonth}' THEN 0 ELSE 1 END AS months_left
        FROM medicines WHERE status <> 'Inactive'
        AND {$month} IN ('{$currentMonth}', '{$nextMonth}')
        ORDER BY {$month}, medicine_name, medicine_id";
}

// Calculate status from stock and expiry for quantity-driven updates.
function medicineStockStatus(
    int $stock,
    int $reorderLevel,
    ?string $expiration,
    string $storedStatus = "",
): string {
    if ($storedStatus === "Inactive") {
        return "Inactive";
    }

    // Expiration date debugged
    if (medicineIsExpired($expiration)) {
        return "Expired";
    }

    if ($stock <= 0) {
        return "Out of Stock";
    }

    return $stock <= $reorderLevel ? "Low Stock" : "In Stock";
}

// Adjust stock quantity when an authorized user manually selects a status.
function medicineStockForManualStatus(string $status, int $currentStock, int $reorderLevel): int
{
    switch ($status) {
        case "Out of Stock":
            return 0;

        case "In Stock":
            return $reorderLevel + 1;

        case "Low Stock":
            return $reorderLevel;

        // Expired and Inactive keep the current stock quantity unchanged.
        default:
            return $currentStock;
    }
}

// Repair stored statuses using the same month and stock rules as medicineStockStatus.
function syncMedicineStatuses(mysqli $connection): void
{
    $connection->query("SET time_zone = '+08:00'");
    $status = "CASE WHEN status = 'Inactive' THEN 'Inactive'
        WHEN expiration_date IS NOT NULL AND LEFT(CAST(expiration_date AS CHAR), 7) < DATE_FORMAT(CURDATE(), '%Y-%m') THEN 'Expired'
        WHEN stock_units <= 0 THEN 'Out of Stock'
        WHEN stock_units <= reorder_level THEN 'Low Stock' ELSE 'In Stock' END";
    $connection->query("UPDATE medicines SET status = {$status} WHERE status <> ({$status})");
}
