<?php

// Calculate status from stock and expiry instead of trusting the old status label.
function medicineStockStatus(int $stock, int $reorderLevel, ?string $expiration, string $storedStatus = ''): string
{
    if ($storedStatus === 'Inactive') {
        return 'Inactive';
    }
    $zone = new DateTimeZone('Asia/Manila');
    $expiry = $expiration ? DateTimeImmutable::createFromFormat('!Y-m-d', $expiration, $zone) : false;
    if ($expiry && $expiry->modify('last day of this month') < new DateTimeImmutable('today', $zone)) {
        return 'Expired';
    }
    if ($stock <= 0) {
        return 'Out of Stock';
    }
    return $stock <= $reorderLevel ? 'Low Stock' : 'In Stock';
}
