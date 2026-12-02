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

// A medicine is expired as soon as its selected expiration month begins.
function medicineIsExpired(?string $expiration): bool
{
    $month = medicineExpirationMonth($expiration);
    return $month !== null && $month <= medicineCurrentMonth();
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
        1 AS months_left
        FROM medicines WHERE status <> 'Inactive' AND manual_expired = 0
        AND {$month} = '{$nextMonth}'
        ORDER BY {$month}, medicine_name, medicine_id";
}

// Calculate status from stock and expiry for quantity-driven updates.
function medicineStockStatus(
    int $stock,
    int $reorderLevel,
    ?string $expiration,
    string $storedStatus = "",
    bool $manualExpired = false,
): string {
    if ($storedStatus === "Inactive") {
        return "Inactive";
    }

    // Expiration date debugged
    if ($manualExpired || medicineIsExpired($expiration)) {
        return "Expired";
    }

    if ($stock <= 0) {
        return "Out of Stock";
    }

    return $stock <= $reorderLevel ? "Low Stock" : "In Stock";
}

// Adjust stock quantity when an authorized user manually selects a status.
function medicineStockForManualStatus(string $status, int $currentStock, int $reorderLevel, bool $stockChanged = false): int
{
    switch ($status) {
        case "Out of Stock":
            return 0;

        case "In Stock":
            // Only supply the minimum in-stock quantity when the user left stock unchanged.
            return !$stockChanged && $currentStock <= $reorderLevel
                ? $reorderLevel + 1
                : $currentStock;

        case "Low Stock":
            return $reorderLevel;

        // Expired and Inactive keep the current stock quantity unchanged.
        default:
            return $currentStock;
    }
}

// Shared SQL expression for cards, lists, editing, reports and synchronization.
function medicineStatusSql(string $alias = '', ?string $currentMonth = null): string
{
    if ($alias !== '' && !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $alias)) {
        throw new InvalidArgumentException('Invalid medicine alias.');
    }
    $prefix = $alias === '' ? '' : $alias . '.';
    $month = $currentMonth ?? medicineCurrentMonth();
    if (medicineExpirationMonth($month) !== $month) throw new InvalidArgumentException('Invalid month.');
    return "CASE WHEN {$prefix}status = 'Inactive' THEN 'Inactive'
        WHEN {$prefix}manual_expired = 1 THEN 'Expired'
        WHEN LEFT(CAST({$prefix}expiration_date AS CHAR), 7) <= '$month' THEN 'Expired'
        WHEN {$prefix}stock_units <= 0 THEN 'Out of Stock'
        WHEN {$prefix}stock_units <= {$prefix}reorder_level THEN 'Low Stock' ELSE 'In Stock' END";
}

// Repair stored statuses using the same rules as medicineStockStatus.
function syncMedicineStatuses(mysqli $connection): void
{
    $connection->query("SET time_zone = '+08:00'");
    $status = medicineStatusSql();
    $connection->query("UPDATE medicines SET status = {$status} WHERE status <> ({$status})");
}
