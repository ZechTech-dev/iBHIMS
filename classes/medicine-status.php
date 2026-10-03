<?php
require_once __DIR__ . '/../process/medicine-status.php';

function medicineStatus($expiration, $stock, $reorder, $status, $today = null)
{
    if ($today !== null && $status !== 'Inactive' && medicineExpirationMonth($expiration) !== null && medicineExpirationMonth($expiration) <= substr($today, 0, 7)) return 'Expired';
    return medicineStockStatus((int) $stock, (int) $reorder, $expiration, $status);
}

function medicineExpiredSql()
{
    $month = medicineCurrentMonth();
    return "LEFT(CAST(expiration_date AS CHAR), 7) <= '$month' AND status <> 'Inactive'";
}

function medicineExpiringSql()
{
    return medicineExpiringSoonSql();
}
