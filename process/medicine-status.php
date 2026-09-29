<?php

// Check whether a medicine expiration date has already passed.
function medicineIsExpired(?string $expiration): bool
{
    if (!$expiration) {
        return false;
    }

    $zone = new DateTimeZone("Asia/Manila");
    $expiry = DateTimeImmutable::createFromFormat("!Y-m-d", $expiration, $zone);

    if (!$expiry) {
        return false;
    }

    return $expiry->modify("last day of this month") < new DateTimeImmutable("today", $zone);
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

    // An explicitly expired medicine stays expired even when units remain.
    if ($storedStatus === "Expired" || medicineIsExpired($expiration)) {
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
